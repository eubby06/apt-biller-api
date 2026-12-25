<?php

namespace App\Http\Controllers\Api;

use App\DueSoonTenants;
use App\Http\Controllers\Controller;
use App\InvalidBillingMonths;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class TenantController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, DueSoonTenants $dueSoonTenants)
    {
        if ($request->has('status') && $request->get('status') == 'due_soon') {
            try {
                $tenants = $dueSoonTenants->get();
            } catch (InvalidBillingMonths $exception) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                    'invoice_numbers' => $exception->invoiceNumbers,
                ], 422);
            }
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
            'has_car' => ['required', 'boolean'],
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
            'has_car' => ['required', 'boolean'],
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
            'data' => ['id' => $id],
        ]);
    }

    public function updateAvatar(Request $request, Tenant $tenant)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // max 2MB
        ]);

        $disk = config('filesystems.default');

        if ($tenant->avatar && Storage::disk($disk)->exists($tenant->avatar)) {
            Storage::disk($disk)->delete($tenant->avatar);
        }

        $path = $request->file('avatar')->store('avatars', $disk);

        $tenant->update(['avatar' => $path]);

        return response()->json([
            'message' => 'Avatar updated.',
            'avatar_url' => $tenant->avatar_url,
        ]);
    }
}
