<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'unit',
    'total_heads',
    'rent_amount',
    'internet_plan',
    'move_in_date',
    'has_car'
])]
class Tenant extends Model
{
    protected $casts = [
        'move_in_date' => 'date',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    // Automatically include this boolean in your JSON response (optional)
    protected $appends = ['is_invoice_created'];

    public function lastInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    protected function isInvoiceCreated(): Attribute
    {
        return Attribute::get(function (): bool {
            $billingMonth = now('Asia/Manila')->format('Y-m');

            if ($this->relationLoaded('invoices')) {
                return $this->invoices->contains('billing_month', $billingMonth);
            }

            return $this->invoices()->where('billing_month', $billingMonth)->exists();
        });
    }

    protected static function booted(): void
    {
        static::deleting(function (Tenant $tenant): void {
            $tenant->invoices()->delete();
        });
    }
}
