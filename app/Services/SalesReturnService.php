<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesReturnService
{
    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function createReturn(Sale $sale, array $data): SalesReturn
    {
        $itemsInput = array_filter($data['items'] ?? [], fn ($i) => (int) ($i['quantity'] ?? 0) > 0);
        if (empty($itemsInput)) {
            throw new RuntimeException('Please select at least one item and quantity to return.');
        }

        return DB::transaction(function () use ($sale, $data, $itemsInput) {
            $lockedSale = Sale::with('items')->where('id', $sale->id)->lockForUpdate()->firstOrFail();

            $salesReturn = SalesReturn::create([
                'return_no' => SalesReturn::generateReturnNo(),
                'sale_id' => $lockedSale->id,
                'customer_id' => $lockedSale->customer_id,
                'return_date' => now(),
                'return_type' => $data['return_type'] ?? 'refund',
                'total_refund_amount' => 0,
                'refund_method' => $data['refund_method'] ?? 'cash',
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $totalRefund = 0.0;

            foreach ($itemsInput as $row) {
                $saleItemId = (int) $row['sale_item_id'];
                $returnQty = (int) $row['quantity'];
                $condition = in_array($row['condition'] ?? 'sellable', ['sellable', 'damaged'], true)
                    ? $row['condition']
                    : 'sellable';

                $saleItem = SaleItem::where('id', $saleItemId)
                    ->where('sale_id', $lockedSale->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $maxReturnable = (int) $saleItem->quantity - (int) $saleItem->returned_qty;
                if ($returnQty > $maxReturnable) {
                    throw new RuntimeException(
                        "Cannot return {$returnQty} of {$saleItem->product_name} ({$saleItem->size}/{$saleItem->color}). Maximum returnable quantity is {$maxReturnable}."
                    );
                }

                // Pro-rate bill discount onto refund price if the original sale had a bill-level discount
                $unitNet = $saleItem->quantity > 0
                    ? ((float) $saleItem->line_total / (int) $saleItem->quantity)
                    : 0.0;
                $saleBaseAfterItemDisc = max(0, (float) $lockedSale->subtotal - (float) $lockedSale->item_discount_total);
                if ($saleBaseAfterItemDisc > 0 && (float) $lockedSale->bill_discount_amount > 0) {
                    $ratio = (float) $lockedSale->bill_discount_amount / $saleBaseAfterItemDisc;
                    $unitNet = max(0, $unitNet * (1 - $ratio));
                }

                $unitRefund = round($unitNet, 2);
                $lineRefund = round($unitRefund * $returnQty, 2);
                $totalRefund += $lineRefund;

                $restored = $this->inventoryService->handleSaleReturnItem(
                    saleItem: $saleItem,
                    quantity: $returnQty,
                    condition: $condition,
                    returnId: $salesReturn->id,
                    notes: trim("Return {$salesReturn->return_no} ({$condition}) - " . ($row['reason'] ?? $data['reason'] ?? '')),
                    userId: Auth::id()
                );

                SalesReturnItem::create([
                    'sales_return_id' => $salesReturn->id,
                    'sale_item_id' => $saleItem->id,
                    'product_variant_id' => $saleItem->product_variant_id,
                    'quantity' => $returnQty,
                    'condition' => $condition,
                    'unit_refund_price' => $unitRefund,
                    'line_refund_amount' => $lineRefund,
                    'restored_cost' => $restored['restored_cost'],
                    'restored_batch_id' => $restored['restored_batch_id'],
                    'reason' => $row['reason'] ?? $data['reason'] ?? null,
                ]);

                $saleItem->returned_qty = (int) $saleItem->returned_qty + $returnQty;
                $saleItem->save();
            }

            $salesReturn->total_refund_amount = round($totalRefund, 2);
            $salesReturn->save();

            // Update sale status
            $allItems = $lockedSale->items()->get();
            $totalSold = (int) $allItems->sum('quantity');
            $totalReturned = (int) $allItems->sum('returned_qty');
            if ($totalReturned >= $totalSold && $totalSold > 0) {
                $lockedSale->status = 'returned';
            } elseif ($totalReturned > 0) {
                $lockedSale->status = 'partial_return';
            }
            $lockedSale->save();

            return $salesReturn->load(['sale', 'customer', 'items.variant.product', 'items.restoredBatch']);
        });
    }
}
