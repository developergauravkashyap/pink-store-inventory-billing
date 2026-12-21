<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'batch_id',
        'movement_type',
        'qty_change',
        'qty_before',
        'qty_after',
        'unit_cost',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'qty_change' => 'integer',
            'qty_before' => 'integer',
            'qty_after' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function batch()
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->movement_type) {
            'purchase_in' => 'Purchase In',
            'opening_in' => 'Opening Stock',
            'sale_out' => 'Sale Out',
            'return_in' => 'Return (Sellable)',
            'damaged_return' => 'Return (Damaged)',
            'damage_out' => 'Damaged Stock',
            'adjustment_in' => 'Adjustment (+)',
            'adjustment_out' => 'Adjustment (-)',
            default => ucwords(str_replace('_', ' ', $this->movement_type)),
        };
    }
}
