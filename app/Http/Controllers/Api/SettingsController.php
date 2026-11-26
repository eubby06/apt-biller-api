<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;

class SettingsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->has('tenant_id')) {
            $settings = Setting::where('tenant_id', $request->get('tenant_id'))->firstOrFail();
        } else {
            $settings = Setting::all();
        }


        return response()->json([
            'success' => true,
            'data' => $settings,
        ], 201);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $payload = [
            'water_rate' => $request->get('water_rate'),
            'electricity_rate' => $request->get('electricity_rate'),
            'internet_lowspeed_rate' => $request->get('internet_lowspeed_rate'),
            'internet_highspeed_rate' => $request->get('internet_highspeed_rate'),
            'parking_rate' => $request->get('parking_rate')
        ];

        $setting = Setting::where('tenant_id', $request->get('tenant_id'))->first();

        if ($setting) {
            $setting->update($payload);
        } else {
            $setting = Setting::create($payload);
        }

        return response()->json([
            'success' => true,
            'data' => $setting,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Setting $setting)
    {
        return response()->json([
            'success' => true,
            'data' => $setting,
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
