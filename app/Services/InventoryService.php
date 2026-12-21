<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Models\SaleItemCost;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    public function getAvailableStock(int $variantId, bool $lock = false): int
    {
        $query = InventoryBatch::where('product_variant_id', $variantId)
            ->where('available_qty', '>', 0);

        if ($lock) {
            $query->lockForUpdate();
        }

        return (int) $query->sum('available_qty');
    }

    /**
     * Add stock as a new batch and record inventory movement.
     * Must be called inside DB::transaction() or it wraps itself in one.
     */
    public function addBatch(
        int $variantId,
        int $quantity,
        float $purchaseRate,
        string $purchaseDate,
        string $source = 'purchase',
        string $movementType = 'purchase_in',
        ?int $purchaseItemId = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $userId = null
    ): InventoryBatch {
        if ($quantity <= 0) {
            throw new RuntimeException('Stock quantity to add must be greater than zero.');
        }

        if ($purchaseRate < 0) {
            throw new RuntimeException('Purchase rate cannot be negative.');
        }

        return DB::transaction(function () use (
            $variantId,
            $quantity,
            $purchaseRate,
            $purchaseDate,
            $source,
            $movementType,
            $purchaseItemId,
            $referenceType,
            $referenceId,
            $notes,
            $userId
        ) {
            // Lock the variant row to serialize concurrent stock modifications
            $variant = ProductVariant::where('id', $variantId)->lockForUpdate()->firstOrFail();

            $qtyBefore = (int) InventoryBatch::where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->sum('available_qty');

            $batch = InventoryBatch::create([
                'product_variant_id' => $variant->id,
                'purchase_item_id' => $purchaseItemId,
                'batch_no' => InventoryBatch::generateBatchNo(),
                'purchase_rate' => round($purchaseRate, 2),
                'original_qty' => $quantity,
                'available_qty' => $quantity,
                'purchase_date' => $purchaseDate,
                'source' => $source,
                'created_by' => $userId ?? Auth::id(),
            ]);

            $qtyAfter = $qtyBefore + $quantity;

            InventoryMovement::create([
                'product_variant_id' => $variant->id,
                'batch_id' => $batch->id,
                'movement_type' => $movementType,
                'qty_change' => $quantity,
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'unit_cost' => round($purchaseRate, 2),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $userId ?? Auth::id(),
            ]);

            return $batch;
        });
    }

    /**
     * Deduct stock using strict FIFO (oldest purchase_date, then lowest batch id).
     * Never allows negative inventory. Returns exact batch cost allocations.
     *
     * @return array<int, array{batch_id: int, quantity: int, unit_cost: float, total_cost: float}>
     */
    public function deductFIFO(
        int $variantId,
        int $quantity,
        string $movementType = 'sale_out',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $userId = null
    ): array {
        if ($quantity <= 0) {
            throw new RuntimeException('Quantity to deduct must be greater than zero.');
        }

        return DB::transaction(function () use (
            $variantId,
            $quantity,
            $movementType,
            $referenceType,
            $referenceId,
            $notes,
            $userId
        ) {
            $variant = ProductVariant::with('product')->where('id', $variantId)->lockForUpdate()->firstOrFail();

            $batches = InventoryBatch::where('product_variant_id', $variant->id)
                ->where('available_qty', '>', 0)
                ->orderBy('purchase_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $totalAvailable = (int) $batches->sum('available_qty');
            if ($totalAvailable < $quantity) {
                $name = $variant->display_name;
                throw new RuntimeException("Insufficient stock for {$name}. Available: {$totalAvailable}, Requested: {$quantity}.");
            }

            $remaining = $quantity;
            $runningQty = $totalAvailable;
            $allocations = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, (int) $batch->available_qty);
                $batch->available_qty = (int) $batch->available_qty - $take;
                $batch->save();

                $unitCost = (float) $batch->purchase_rate;
                $totalCost = round($take * $unitCost, 2);

                $qtyBefore = $runningQty;
                $qtyAfter = $runningQty - $take;
                $runningQty = $qtyAfter;

                InventoryMovement::create([
                    'product_variant_id' => $variant->id,
                    'batch_id' => $batch->id,
                    'movement_type' => $movementType,
                    'qty_change' => -$take,
                    'qty_before' => $qtyBefore,
                    'qty_after' => $qtyAfter,
                    'unit_cost' => $unitCost,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'notes' => $notes,
                    'created_by' => $userId ?? Auth::id(),
                ]);

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'quantity' => $take,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                ];

                $remaining -= $take;
            }

            return $allocations;
        });
    }

    /**
     * Restore sellable returned items back to their original FIFO batch(es) in LIFO order.
     * Records damaged returned items without increasing sellable stock.
     *
     * @return array{restored_batch_id: ?int, restored_cost: float}
     */
    public function handleSaleReturnItem(
        SaleItem $saleItem,
        int $quantity,
        string $condition,
        int $returnId,
        ?string $notes = null,
        ?int $userId = null
    ): array {
        return DB::transaction(function () use ($saleItem, $quantity, $condition, $returnId, $notes, $userId) {
            $variant = ProductVariant::where('id', $saleItem->product_variant_id)->lockForUpdate()->firstOrFail();

            $qtyBefore = (int) InventoryBatch::where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->sum('available_qty');

            if ($condition === 'damaged') {
                // Damaged returned item is tracked separately; does NOT add back to sellable stock
                InventoryMovement::create([
                    'product_variant_id' => $variant->id,
                    'batch_id' => null,
                    'movement_type' => 'damaged_return',
                    'qty_change' => 0,
                    'qty_before' => $qtyBefore,
                    'qty_after' => $qtyBefore,
                    'unit_cost' => $saleItem->quantity > 0 ? round((float) $saleItem->total_cost / $saleItem->quantity, 2) : 0,
                    'reference_type' => 'sales_return',
                    'reference_id' => $returnId,
                    'notes' => trim("Damaged return qty: {$quantity}. " . ($notes ?? '')),
                    'created_by' => $userId ?? Auth::id(),
                ]);

                return [
                    'restored_batch_id' => null,
                    'restored_cost' => 0.0,
                ];
            }

            // Restore sellable stock against original sale_item_costs in reverse (LIFO) order
            $costRows = SaleItemCost::where('sale_item_id', $saleItem->id)
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->get();

            $remaining = $quantity;
            $runningQty = $qtyBefore;
            $totalRestoredCost = 0.0;
            $lastBatchId = null;

            foreach ($costRows as $costRow) {
                if ($remaining <= 0) {
                    break;
                }
                $unreturned = (int) $costRow->quantity - (int) $costRow->returned_qty;
                if ($unreturned <= 0) {
                    continue;
                }

                $restoreQty = min($remaining, $unreturned);
                $batch = InventoryBatch::where('id', $costRow->inventory_batch_id)->lockForUpdate()->first();
                if ($batch) {
                    $batch->available_qty = (int) $batch->available_qty + $restoreQty;
                    $batch->save();
                    $lastBatchId = $batch->id;
                } else {
                    $batch = InventoryBatch::create([
                        'product_variant_id' => $variant->id,
                        'purchase_item_id' => null,
                        'batch_no' => InventoryBatch::generateBatchNo(),
                        'purchase_rate' => $costRow->unit_cost,
                        'original_qty' => $restoreQty,
                        'available_qty' => $restoreQty,
                        'purchase_date' => now()->toDateString(),
                        'source' => 'return',
                        'created_by' => $userId ?? Auth::id(),
                    ]);
                    $lastBatchId = $batch->id;
                }

                $costRow->returned_qty = (int) $costRow->returned_qty + $restoreQty;
                $costRow->save();

                $unitCost = (float) $costRow->unit_cost;
                $totalRestoredCost += round($restoreQty * $unitCost, 2);

                InventoryMovement::create([
                    'product_variant_id' => $variant->id,
                    'batch_id' => $batch->id,
                    'movement_type' => 'return_in',
                    'qty_change' => $restoreQty,
                    'qty_before' => $runningQty,
                    'qty_after' => $runningQty + $restoreQty,
                    'unit_cost' => $unitCost,
                    'reference_type' => 'sales_return',
                    'reference_id' => $returnId,
                    'notes' => $notes ?? 'Sellable customer return restored to stock',
                    'created_by' => $userId ?? Auth::id(),
                ]);

                $runningQty += $restoreQty;
                $remaining -= $restoreQty;
            }

            // Fallback safety if cost rows were missing for any legacy item
            if ($remaining > 0) {
                $avgCost = $saleItem->quantity > 0 ? round((float) $saleItem->total_cost / $saleItem->quantity, 2) : 0;
                $batch = InventoryBatch::create([
                    'product_variant_id' => $variant->id,
                    'purchase_item_id' => null,
                    'batch_no' => InventoryBatch::generateBatchNo(),
                    'purchase_rate' => $avgCost,
                    'original_qty' => $remaining,
                    'available_qty' => $remaining,
                    'purchase_date' => now()->toDateString(),
                    'source' => 'return',
                    'created_by' => $userId ?? Auth::id(),
                ]);
                $lastBatchId = $batch->id;
                $totalRestoredCost += round($remaining * $avgCost, 2);

                InventoryMovement::create([
                    'product_variant_id' => $variant->id,
                    'batch_id' => $batch->id,
                    'movement_type' => 'return_in',
                    'qty_change' => $remaining,
                    'qty_before' => $runningQty,
                    'qty_after' => $runningQty + $remaining,
                    'unit_cost' => $avgCost,
                    'reference_type' => 'sales_return',
                    'reference_id' => $returnId,
                    'notes' => $notes ?? 'Sellable customer return restored',
                    'created_by' => $userId ?? Auth::id(),
                ]);
            }

            return [
                'restored_batch_id' => $lastBatchId,
                'restored_cost' => round($totalRestoredCost, 2),
            ];
        });
    }
}
