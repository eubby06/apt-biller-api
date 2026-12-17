<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->has('status') && $request->get('status') == 'due_soon') {
            $reminderEnd = now()->startOfDay()->addDays(2);
            $tenants = Tenant::whereDate('move_in_date', '<=', $reminderEnd)
                ->with(['invoices:id,tenant_id,invoice_number,billing_month', 'lastInvoice'])
                ->get()
                ->filter(fn (Tenant $tenant) => $tenant->move_in_date->copy()->addMonthNoOverflow()->startOfDay()->lte($reminderEnd));

            $invalidInvoices = $tenants->flatMap(fn (Tenant $tenant) => $tenant->invoices)
                ->filter(fn ($invoice) => ! is_string($invoice->billing_month)
                    || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $invoice->billing_month))
                ->pluck('invoice_number')
                ->values();

            if ($invalidInvoices->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Correct the billing month of these invoices to YYYY-MM before listing due tenants.',
                    'invoice_numbers' => $invalidInvoices,
                ], 422);
            }

            $tenants = $tenants->filter(function (Tenant $tenant) use ($reminderEnd) {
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
        } else {
            $tenants = Tenant::all();
        }

        // Return the array directly (Laravel handles JSON conversion)
        return response()->json([
            'success' => true,
            'data' => $tenants,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'unique:tenants,name'],
           'unit' => ['required', 'integer'],
            'total_heads' => ['required', 'integer'],
            'rent_amount' => ['required', 'integer'],
            'internet_plan' => ['required'],
            'move_in_date' => ['required', 'date'],
            'has_car' => ['required', 'boolean']
        ]);

        $tenant = Tenant::create($validated);

        return response()->json($tenant, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Tenant $tenant)
    {
        return response()->json([
            'success' => true,
            'data' => $tenant,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', Rule::unique('tenants', 'name')->ignore($tenant->id)],
           'unit' => ['required', 'integer'],
            'total_heads' => ['required', 'integer'],
            'rent_amount' => ['required', 'integer'],
            'internet_plan' => ['required'],
            'move_in_date' => ['required', 'date'],
            'has_car' => ['required', 'boolean']
        ]);

        $tenant->update($validated);

        return response()->json($tenant, 201);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Tenant $tenant)
    {
        $id = $tenant->id;

        $tenant->delete();

        return response()->json([
            'success' => true,
            'data' => ['id' => $id]
        ]);
    }
}
