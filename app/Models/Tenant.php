<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'unit',
    'total_heads',
    'rent_amount',
    'internet_plan',
    'move_in_date',
    'has_car',
    'avatar'
])]
class Tenant extends Model
{
    protected $casts = [
        'move_in_date' => 'date',
    ];

    protected $appends = ['avatar_url', 'is_invoice_created'];

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->avatar) {
                return null;
            }

            // If already a full URL (e.g., R2/S3 public URL), return as-is
            if (str_starts_with($this->avatar, 'http')) {
                return $this->avatar;
            }

           return url(Storage::url($this->avatar));
        });
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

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
