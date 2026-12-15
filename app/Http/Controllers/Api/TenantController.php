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
            $oneMonthAgo = now()->subMonthNoOverflow();
            $dueDates = [
                $oneMonthAgo,
                $oneMonthAgo->copy()->addDay(),
                $oneMonthAgo->copy()->addDays(2),
            ];

            $tenants = Tenant::where(function ($query) use ($dueDates) {
                foreach ($dueDates as $dueDate) {
                    $query->orWhere(function ($query) use ($dueDate) {
                        $query
                            ->whereMonth('move_in_date', $dueDate->month)
                            ->whereDay('move_in_date', $dueDate->day);
                    });
                }
            })
            ->with('lastInvoice')
            ->get();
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
