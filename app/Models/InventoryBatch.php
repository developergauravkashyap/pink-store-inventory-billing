<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'purchase_item_id',
        'batch_no',
        'purchase_rate',
        'original_qty',
        'available_qty',
        'purchase_date',
        'source',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_rate' => 'decimal:2',
            'original_qty' => 'integer',
            'available_qty' => 'integer',
            'purchase_date' => 'date',
        ];
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function purchaseItem()
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id');
    }

    public function movements()
    {
        return $this->hasMany(InventoryMovement::class, 'batch_id');
    }

    public function saleItemCosts()
    {
        return $this->hasMany(SaleItemCost::class, 'inventory_batch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateBatchNo(): string
    {
        $prefix = 'BAT-' . date('Ymd') . '-';
        $last = static::where('batch_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('batch_no');

        $next = 1;
        if ($last) {
            $next = ((int) substr($last, strlen($prefix))) + 1;
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
