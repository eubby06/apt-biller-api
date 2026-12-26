<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\ApartmentsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'API is running',
    ]);
});

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/apartments', [ApartmentsController::class, 'index']);
    Route::get('/settings', [SettingsController::class, 'index']);
    Route::get('/settings/{id}', [SettingsController::class, 'show']);
    Route::post('/settings', [SettingsController::class, 'store']);
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update']);
    Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy']);
    Route::post('/invoices', [InvoiceController::class, 'store']);
    Route::get('/tenants', [TenantController::class, 'index']);
    Route::get('/tenants/{tenant}', [TenantController::class, 'show']);
    Route::put('/tenants/{tenant}', [TenantController::class, 'update']);
    Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy']);
    Route::post('/tenants', [TenantController::class, 'store']);

    Route::post('tenants/{tenant}/avatar', [TenantController::class, 'updateAvatar'])
        ->name('tenants.avatar');
});

Route::get('/cron', function (Request $request) {
    $secret = config('services.cron_secret');

    if (!$secret || $request->bearerToken() !== $secret) {
        abort(401, 'Unauthorized');
    }

    Artisan::call('schedule:run');
    //Artisan::call('invoices:send-reminders');

    return response()->json([
        'status' => 'ok',
        'output' => Artisan::output(),
    ]);
});
