<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesReturnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_return_id',
        'sale_item_id',
        'product_variant_id',
        'quantity',
        'condition',
        'unit_refund_price',
        'line_refund_amount',
        'restored_cost',
        'restored_batch_id',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_refund_price' => 'decimal:2',
            'line_refund_amount' => 'decimal:2',
            'restored_cost' => 'decimal:2',
        ];
    }

    public function salesReturn()
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function restoredBatch()
    {
        return $this->belongsTo(InventoryBatch::class, 'restored_batch_id');
    }
}
