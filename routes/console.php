<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Console\Commands\SendInvoiceReminders;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Run an Artisan command (recommended)
Schedule::command(SendInvoiceReminders::class)
    ->daily()
    ->onOneServer();

// 2. Or run a quick inline closure directly
Schedule::call(function () {
    // Your task logic here (e.g., querying records and sending emails)
})->daily();
