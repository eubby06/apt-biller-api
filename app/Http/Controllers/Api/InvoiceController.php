<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $date = Carbon::today();
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 15);

        if ($request->has('tenant_id')) {
            $invoices = Invoice::where('tenant_id', $request->get('tenant_id'))->with('tenant');
        } else {
            $invoices = Invoice::with('tenant');
        }

        $invoices = $invoices->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('tenant_name'), function ($query) use ($request) {
                $search = $request->string('tenant_name');
                $query->whereHas('tenant', function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('min_amount'), function ($query) use ($request) {
                $query->where('total_amount', '>=', $request->float('min_amount'));
            })
            ->when($request->filled('due_before'), function ($query) use ($request) {
                $query->whereDate('due_date', '<=', $request->string('due_before'));
            })
            ->when($request->filled('due_after'), function ($query) use ($request) {
                $query->whereDate('due_date', '>=', $request->string('due_after'));
            })
                        ->when($request->filled('billing_month'), function ($query) use ($request) {
                $query->where('billing_month', $request->string('billing_month'));
            })
            ->orderBy('id')
            ->paginate($perPage)
            ->appends($request->except('page'));

        // Return the array directly (Laravel handles JSON conversion)
        return response()->json([
            'success' => true,
            'data' => $invoices->items(),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
                'last_page' => $invoices->lastPage(),
            ],
            'links' => [
                'first' => $invoices->url(1),
                'last' => $invoices->url($invoices->lastPage()),
                'prev' => $invoices->previousPageUrl(),
                'next' => $invoices->nextPageUrl(),
            ],
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $tenant = Tenant::find($request->get('tenant_id'));

        if (! $tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant could not be found',
            ], 304);
        }

        // we need this for our previous reading
        $invoice = Invoice::where('tenant_id', $tenant->id)->orderBy('id', 'desc')->first();

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer'],
            'billing_month' => ['required', 'date_format:Y-m'],
            'prev_date' => ['required', 'date'],
            'prev_reading' => ['required', 'integer', 'min:0'],
            'curr_date' => ['required', 'date', 'after_or_equal:prev_date'],
            'curr_reading' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string'],
        ]);

        $validated['prev_date'] = $invoice ? $invoice->curr_date : $validated['prev_date'];
        $invoice = Invoice::create(array_merge($validated, $this->calculateAmounts($tenant, $validated), [
            'tenant_id' => $tenant->id,
        ]));

        return response()->json([
            'success' => true,
            'data' => $invoice,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        return response()->json([
            'success' => true,
            'data' => $invoice,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'prev_date' => ['required', 'date'],
            'prev_reading' => ['required', 'integer', 'min:0'],
            'curr_date' => ['required', 'date', 'after_or_equal:prev_date'],
            'curr_reading' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string'],
        ]);

        $tenant = $invoice->tenant;
        if (! $tenant) {
            return response()->json([
                'success' => false,
                'message' => 'The invoice tenant could not be found.',
            ], 422);
        }

        $invoice->update(array_merge($validated, $this->calculateAmounts($tenant, $validated)));

        return response()->json([
            'success' => true,
            'data' => $invoice,
        ], 201);
    }

    /**
     * @param  array{prev_reading: int|string, curr_reading: int|string}  $data
     * @return array<string, int|float|string>
     */
    private function calculateAmounts(Tenant $tenant, array $data): array
    {
        $settings = Setting::where('tenant_id', 0)->first();
        $waterRate = $settings?->water_rate ?? config('rates.water');
        $electricityRate = $settings?->electricity_rate ?? config('rates.electricity');
        $internetLowspeedRate = $settings?->internet_lowspeed_rate ?? config('rates.internet_lowspeed');
        $internetHighspeedRate = $settings?->internet_highspeed_rate ?? config('rates.internet_highspeed');

        $parkingAmount = 0;

        if ($tenant->has_car) {
            $parkingAmount = $settings?->parking_rate ? $settings->parking_rate : config('rates.parking');
        }

        $electricityAmount = ((int) $data['curr_reading'] - (int) $data['prev_reading']) * (int) $electricityRate;
        $waterAmount = (int) $tenant->total_heads * (int) $waterRate;
        $internetAmount = match ($tenant->internet_plan) {
            'no_plan' => 0,
            'low_speed' => (int) $internetLowspeedRate,
            'high_speed' => (int) $internetHighspeedRate,
            default => throw new \InvalidArgumentException('Invalid internet plan.'),
        };

        return [
            'electricity_rate' => $electricityRate,
            'electricity_amount' => $electricityAmount,
            'total_heads' => $tenant->total_heads,
            'water_price' => $waterRate,
            'water_amount' => $waterAmount,
            'rent_amount' => $tenant->rent_amount,
            'internet_amount' => $internetAmount,
            'parking_amount' => $parkingAmount,
            'total' => ((int) round((float) $tenant->rent_amount * 100) + ($electricityAmount + $waterAmount + $internetAmount + $parkingAmount) * 100) / 100,
        ];
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Invoice $invoice)
    {
        $id = $invoice->id;

        $invoice->delete();

        return response()->json([
            'success' => true,
            'data' => ['id' => $id],
        ], 201);
    }
}
