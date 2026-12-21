<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'size',
        'color',
        'mrp',
        'selling_price',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function batches()
    {
        return $this->hasMany(InventoryBatch::class, 'product_variant_id');
    }

    public function availableBatches()
    {
        return $this->hasMany(InventoryBatch::class, 'product_variant_id')
            ->where('available_qty', '>', 0)
            ->orderBy('purchase_date', 'asc')
            ->orderBy('id', 'asc');
    }

    public function latestBatch()
    {
        return $this->hasOne(InventoryBatch::class, 'product_variant_id')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id');
    }

    public function movements()
    {
        return $this->hasMany(InventoryMovement::class, 'product_variant_id');
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class, 'product_variant_id');
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class, 'product_variant_id');
    }

    public function getCurrentStockAttribute(): int
    {
        if (array_key_exists('available_stock', $this->attributes)) {
            return (int) ($this->attributes['available_stock'] ?? 0);
        }
        return (int) $this->batches()->sum('available_qty');
    }

    public function getStockValueAttribute(): float
    {
        return (float) $this->batches()
            ->where('available_qty', '>', 0)
            ->selectRaw('COALESCE(SUM(available_qty * purchase_rate), 0) as total')
            ->value('total');
    }

    public function getDisplayNameAttribute(): string
    {
        $productName = $this->product ? $this->product->name : 'Product';
        return "{$productName} ({$this->size} / {$this->color})";
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function generateUniqueBarcode(): string
    {
        do {
            // EAN-like numeric Code 128 barcode prefixed with 890 (India retail feel) + 9 digits
            $candidate = '890' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('barcode', $candidate)->exists());

        return $candidate;
    }

    public static function generateUniqueSku(string $productName, string $size, string $color): string
    {
        $pCode = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $productName), 0, 4) ?: 'PRD');
        $sCode = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $size), 0, 4) ?: 'SZ');
        $cCode = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $color), 0, 3) ?: 'CLR');
        $base = "PS-{$pCode}-{$sCode}-{$cCode}";
        $sku = $base;
        $counter = 1;
        while (static::withTrashed()->where('sku', $sku)->exists()) {
            $sku = "{$base}-{$counter}";
            $counter++;
        }
        return $sku;
    }
}
