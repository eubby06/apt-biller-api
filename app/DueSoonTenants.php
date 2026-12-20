<?php

namespace App;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;

class DueSoonTenants
{
    /** @return Collection<int, Tenant> */
    public function get(): Collection
    {
        $reminderEnd = now()->startOfDay()->addDays(2);
        $tenants = Tenant::whereDate('move_in_date', '<=', $reminderEnd)
            ->with(['invoices:id,tenant_id,invoice_number,billing_month', 'lastInvoice'])
            ->get()
            ->filter(fn (Tenant $tenant) => $tenant->move_in_date->copy()->addMonthNoOverflow()->startOfDay()->lte($reminderEnd));

        $invalidInvoices = $tenants->flatMap(fn (Tenant $tenant) => $tenant->invoices)
            ->filter(fn ($invoice) => ! is_string($invoice->billing_month)
                || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $invoice->billing_month))
            ->pluck('invoice_number')
            ->values()
            ->all();

        if ($invalidInvoices !== []) {
            throw new InvalidBillingMonths($invalidInvoices);
        }

        return $tenants->filter(function (Tenant $tenant) use ($reminderEnd) {
            $billingMonth = $tenant->move_in_date->copy()->startOfMonth()->addMonth();
            $invoicedMonths = $tenant->invoices->pluck('billing_month')->flip();

            while ($billingMonth->lte($reminderEnd)) {
                $dueDate = $billingMonth->copy()->day(min($tenant->move_in_date->day, $billingMonth->daysInMonth));

                if ($dueDate->lte($reminderEnd) && ! $invoicedMonths->has($billingMonth->format('Y-m'))) {
                    return true;
                }

                $billingMonth->addMonth();
            }

            return false;
        })->each->makeHidden('invoices')->values();
    }
}
