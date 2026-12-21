<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_no',
        'customer_id',
        'sale_date',
        'subtotal',
        'item_discount_total',
        'bill_discount_amount',
        'tax_amount',
        'grand_total',
        'paid_amount',
        'due_amount',
        'change_amount',
        'payment_method',
        'payment_status',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'datetime',
            'subtotal' => 'decimal:2',
            'item_discount_total' => 'decimal:2',
            'bill_discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function returns()
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'payable_id')->where('payable_type', 'sale');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTotalCostAttribute(): float
    {
        return (float) $this->items()->sum('total_cost');
    }

    public static function generateInvoiceNo(): string
    {
        $prefix = Setting::getValue('invoice_prefix', 'PS');
        $fullPrefix = $prefix . '-' . date('Ymd') . '-';
        $last = static::withTrashed()
            ->where('invoice_no', 'like', $fullPrefix . '%')
            ->orderBy('id', 'desc')
            ->value('invoice_no');

        $next = 1;
        if ($last) {
            $next = ((int) substr($last, strlen($fullPrefix))) + 1;
        }
        return $fullPrefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
