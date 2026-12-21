<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemCost;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SaleService
{
    public function __construct(protected InventoryService $inventoryService)
    {
    }

    /**
     * Create a complete POS sale with server-side price/stock validation,
     * row-locked FIFO deduction, exact batch costing, and payment records.
     */
    public function createSale(array $data): Sale
    {
        if (empty($data['items'])) {
            throw new RuntimeException('Cart is empty. Please add at least one product.');
        }

        return DB::transaction(function () use ($data) {
            // Merge duplicate variant rows safely so server stock check is always accurate
            $grouped = [];
            foreach ($data['items'] as $row) {
                $variantId = (int) ($row['product_variant_id'] ?? 0);
                $qty = (int) ($row['quantity'] ?? 0);
                $itemDiscount = round(max(0, (float) ($row['discount_amount'] ?? 0)), 2);

                if ($variantId <= 0 || $qty <= 0) {
                    throw new RuntimeException('Invalid product or quantity in cart.');
                }

                if (!isset($grouped[$variantId])) {
                    $grouped[$variantId] = [
                        'product_variant_id' => $variantId,
                        'quantity' => $qty,
                        'discount_amount' => $itemDiscount,
                    ];
                } else {
                    $grouped[$variantId]['quantity'] += $qty;
                    $grouped[$variantId]['discount_amount'] += $itemDiscount;
                }
            }

            $subtotal = 0.0;
            $itemDiscountTotal = 0.0;
            $taxTotal = 0.0;
            $preparedItems = [];

            foreach ($grouped as $row) {
                $variant = ProductVariant::with('product')
                    ->where('id', $row['product_variant_id'])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$variant || !$variant->product || !$variant->product->is_active) {
                    throw new RuntimeException('One or more products in the cart are no longer available.');
                }

                // Always fetch selling price and tax from DB (never trust client price)
                $unitPrice = round((float) $variant->selling_price, 2);
                $qty = (int) $row['quantity'];
                $lineGross = round($unitPrice * $qty, 2);
                $discount = min($lineGross, round((float) $row['discount_amount'], 2));
                $taxableAmount = round($lineGross - $discount, 2);
                $taxRate = round((float) ($variant->product->tax_rate ?? 0), 2);
                $taxAmount = round($taxableAmount * ($taxRate / 100), 2);
                $lineTotal = round($taxableAmount + $taxAmount, 2);

                $subtotal += $lineGross;
                $itemDiscountTotal += $discount;
                $taxTotal += $taxAmount;

                $preparedItems[] = [
                    'variant' => $variant,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'mrp' => round((float) $variant->mrp, 2),
                    'discount_amount' => $discount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                ];
            }

            $afterItemDiscount = max(0, $subtotal - $itemDiscountTotal);
            $billDiscount = round(min($afterItemDiscount, max(0, (float) ($data['bill_discount_amount'] ?? 0))), 2);
            $grandTotal = round(max(0, $afterItemDiscount - $billDiscount + $taxTotal), 2);

            // Process payment breakdown
            $paymentMethod = $data['payment_method'] ?? 'cash';
            $splitPayments = $data['payments'] ?? [];
            $paidEntries = [];
            $totalTendered = 0.0;

            if ($paymentMethod === 'split' && !empty($splitPayments)) {
                foreach ($splitPayments as $sp) {
                    $amt = round((float) ($sp['amount'] ?? 0), 2);
                    if ($amt > 0) {
                        $paidEntries[] = [
                            'payment_method' => $sp['method'] ?? 'cash',
                            'amount' => $amt,
                            'reference_no' => $sp['reference_no'] ?? null,
                        ];
                        $totalTendered += $amt;
                    }
                }
            } elseif ($paymentMethod !== 'unpaid') {
                $tendered = isset($data['paid_amount']) ? round(max(0, (float) $data['paid_amount']), 2) : $grandTotal;
                if ($tendered > 0) {
                    $paidEntries[] = [
                        'payment_method' => $paymentMethod,
                        'amount' => $tendered,
                        'reference_no' => $data['payment_reference'] ?? null,
                    ];
                    $totalTendered = $tendered;
                }
            }

            $totalTendered = round($totalTendered, 2);
            $paidAmount = min($grandTotal, $totalTendered);
            $dueAmount = round(max(0, $grandTotal - $paidAmount), 2);
            $changeAmount = round(max(0, $totalTendered - $grandTotal), 2);

            $paymentStatus = 'unpaid';
            if ($dueAmount <= 0 && ($grandTotal > 0 || $paidAmount >= 0)) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            if ($paymentMethod === 'unpaid') {
                $paymentMethod = 'cash';
            }

            $sale = Sale::create([
                'invoice_no' => Sale::generateInvoiceNo(),
                'customer_id' => !empty($data['customer_id']) ? (int) $data['customer_id'] : null,
                'sale_date' => now(),
                'subtotal' => round($subtotal, 2),
                'item_discount_total' => round($itemDiscountTotal, 2),
                'bill_discount_amount' => $billDiscount,
                'tax_amount' => round($taxTotal, 2),
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'change_amount' => $changeAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // Create sale items & deduct FIFO batches
            foreach ($preparedItems as $itemData) {
                /** @var ProductVariant $variant */
                $variant = $itemData['variant'];

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'sku' => $variant->sku,
                    'barcode' => $variant->barcode,
                    'quantity' => $itemData['quantity'],
                    'returned_qty' => 0,
                    'mrp' => $itemData['mrp'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_amount' => $itemData['discount_amount'],
                    'tax_rate' => $itemData['tax_rate'],
                    'tax_amount' => $itemData['tax_amount'],
                    'line_total' => $itemData['line_total'],
                    'total_cost' => 0,
                ]);

                // Strict FIFO deduction (throws RuntimeException & rolls back transaction if insufficient!)
                $allocations = $this->inventoryService->deductFIFO(
                    variantId: $variant->id,
                    quantity: $itemData['quantity'],
                    movementType: 'sale_out',
                    referenceType: 'sale',
                    referenceId: $sale->id,
                    notes: "POS Sale {$sale->invoice_no}",
                    userId: Auth::id()
                );

                $itemTotalCost = 0.0;
                foreach ($allocations as $alloc) {
                    SaleItemCost::create([
                        'sale_item_id' => $saleItem->id,
                        'inventory_batch_id' => $alloc['batch_id'],
                        'quantity' => $alloc['quantity'],
                        'returned_qty' => 0,
                        'unit_cost' => $alloc['unit_cost'],
                        'total_cost' => $alloc['total_cost'],
                    ]);
                    $itemTotalCost += $alloc['total_cost'];
                }

                $saleItem->total_cost = round($itemTotalCost, 2);
                $saleItem->save();
            }

            // Record actual net payment allocations (deduct change from cash entry)
            $remainingToRecord = $paidAmount;
            foreach ($paidEntries as $entry) {
                if ($remainingToRecord <= 0) {
                    break;
                }
                $amt = min($remainingToRecord, round((float) $entry['amount'], 2));
                if ($amt > 0) {
                    Payment::create([
                        'payable_type' => 'sale',
                        'payable_id' => $sale->id,
                        'payment_date' => $sale->sale_date,
                        'payment_method' => $entry['payment_method'],
                        'amount' => $amt,
                        'reference_no' => $entry['reference_no'] ?? null,
                        'notes' => "Payment for {$sale->invoice_no}",
                        'created_by' => Auth::id(),
                    ]);
                    $remainingToRecord = round($remainingToRecord - $amt, 2);
                }
            }

            return $sale->load(['customer', 'items.costs.batch', 'payments', 'creator']);
        });
    }

    public function recordPayment(Sale $sale, array $data): Payment
    {
        return DB::transaction(function () use ($sale, $data) {
            $locked = Sale::where('id', $sale->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }
            if ($amount > (float) $locked->due_amount) {
                throw new RuntimeException("Payment exceeds due amount of ₹{$locked->due_amount}.");
            }

            $payment = Payment::create([
                'payable_type' => 'sale',
                'payable_id' => $locked->id,
                'payment_date' => $data['payment_date'] ?? now(),
                'payment_method' => $data['payment_method'] ?? 'cash',
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? "Balance payment for {$locked->invoice_no}",
                'created_by' => Auth::id(),
            ]);

            $locked->paid_amount = round((float) $locked->paid_amount + $amount, 2);
            $locked->due_amount = round(max(0, (float) $locked->grand_total - (float) $locked->paid_amount), 2);
            $locked->payment_status = $locked->due_amount <= 0 ? 'paid' : 'partial';
            $locked->save();

            return $payment;
        });
    }
}
