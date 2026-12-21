<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseService
{
    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function createPurchase(array $data): Purchase
    {
        if (empty($data['items'])) {
            throw new RuntimeException('At least one purchase item is required.');
        }

        return DB::transaction(function () use ($data) {
            $subtotal = 0.0;
            $taxTotal = 0.0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $qty = (int) ($row['quantity'] ?? 0);
                $unitCost = round((float) ($row['unit_cost'] ?? 0), 2);
                $taxRate = round((float) ($row['tax_rate'] ?? 0), 2);

                if ($qty <= 0) {
                    throw new RuntimeException('Each purchase item must have quantity greater than 0.');
                }
                if ($unitCost < 0) {
                    throw new RuntimeException('Unit cost cannot be negative.');
                }

                $lineSub = round($qty * $unitCost, 2);
                $lineTax = round($lineSub * ($taxRate / 100), 2);
                $lineTotal = round($lineSub + $lineTax, 2);

                $subtotal += $lineSub;
                $taxTotal += $lineTax;

                $preparedItems[] = [
                    'product_variant_id' => (int) $row['product_variant_id'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'total_cost' => $lineTotal,
                ];
            }

            $discount = round(max(0, (float) ($data['discount_amount'] ?? 0)), 2);
            $totalAmount = round(max(0, $subtotal + $taxTotal - $discount), 2);
            $paidAmount = round(min($totalAmount, max(0, (float) ($data['paid_amount'] ?? 0))), 2);

            $paymentStatus = 'unpaid';
            if ($paidAmount >= $totalAmount && $totalAmount > 0) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            $purchase = Purchase::create([
                'purchase_no' => Purchase::generatePurchaseNo(),
                'supplier_id' => (int) $data['supplier_id'],
                'purchase_date' => $data['purchase_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discount,
                'tax_amount' => round($taxTotal, 2),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($preparedItems as $itemData) {
                $item = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_variant_id' => $itemData['product_variant_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'tax_rate' => $itemData['tax_rate'],
                    'tax_amount' => $itemData['tax_amount'],
                    'total_cost' => $itemData['total_cost'],
                ]);

                // Separate inventory batch per purchase item (never overwrite previous purchase rates!)
                $this->inventoryService->addBatch(
                    variantId: $itemData['product_variant_id'],
                    quantity: $itemData['quantity'],
                    purchaseRate: $itemData['unit_cost'],
                    purchaseDate: $data['purchase_date'],
                    source: 'purchase',
                    movementType: 'purchase_in',
                    purchaseItemId: $item->id,
                    referenceType: 'purchase',
                    referenceId: $purchase->id,
                    notes: "Purchase {$purchase->purchase_no}" . ($data['reference_no'] ? " (Ref: {$data['reference_no']})" : ''),
                    userId: Auth::id()
                );
            }

            if ($paidAmount > 0) {
                Payment::create([
                    'payable_type' => 'purchase',
                    'payable_id' => $purchase->id,
                    'payment_date' => $data['purchase_date'] . ' ' . now()->format('H:i:s'),
                    'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                    'amount' => $paidAmount,
                    'reference_no' => $data['reference_no'] ?? null,
                    'notes' => "Initial payment for {$purchase->purchase_no}",
                    'created_by' => Auth::id(),
                ]);
            }

            return $purchase->load(['supplier', 'items.variant.product', 'items.batch', 'payments']);
        });
    }

    public function recordPayment(Purchase $purchase, array $data): Payment
    {
        return DB::transaction(function () use ($purchase, $data) {
            $locked = Purchase::where('id', $purchase->id)->lockForUpdate()->firstOrFail();
            $due = round(max(0, (float) $locked->total_amount - (float) $locked->paid_amount), 2);
            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }
            if ($amount > $due) {
                throw new RuntimeException("Payment amount cannot exceed due balance of ₹{$due}.");
            }

            $payment = Payment::create([
                'payable_type' => 'purchase',
                'payable_id' => $locked->id,
                'payment_date' => $data['payment_date'] ?? now(),
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $locked->paid_amount = round((float) $locked->paid_amount + $amount, 2);
            $locked->payment_status = $locked->paid_amount >= $locked->total_amount ? 'paid' : 'partial';
            $locked->save();

            return $payment;
        });
    }
}
