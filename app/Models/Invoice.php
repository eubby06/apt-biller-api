<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'invoice_number',
    'billing_month',
    'tenant_id',
    'prev_date',
    'prev_reading',
    'curr_date',
    'curr_reading',
    'electricity_rate',
    'electricity_amount',
    'price',
    'amount',
    'total_heads',
    'water_price',
    'water_amount',
    'rent_amount',
    'internet_amount',
    'parking_amount',
    'total',
    'status',
])]
class Invoice extends Model {
    /**
     *Get the tenants for the invoice.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = self::generateInvoiceNumber();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'invoice_number';
    }

    public static function generateInvoiceNumber(): string
    {
        return DB::transaction(function () {
            $prefix = 'INV-' . now()->format('Ym') . '-';

            $latest = self::where('invoice_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $nextNumber = $latest
                ? ((int) substr($latest->invoice_number, -3)) + 1
                : 1;

            return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        });
    }
}
