<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'contact_person',
        'mobile',
        'email',
        'address',
        'gst_number',
        'opening_balance',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function getTotalPurchasedAttribute(): float
    {
        return (float) $this->purchases()->sum('total_amount');
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->purchases()->sum('paid_amount');
    }

    public function getOutstandingBalanceAttribute(): float
    {
        return round((float) $this->opening_balance + $this->total_purchased - $this->total_paid, 2);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
