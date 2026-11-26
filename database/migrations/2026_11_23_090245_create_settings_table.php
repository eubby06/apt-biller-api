<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('tenant_id')->default(0);
            $table->unsignedInteger('water_rate');
            $table->unsignedInteger('electricity_rate');
            $table->unsignedInteger('internet_lowspeed_rate');
            $table->unsignedInteger('internet_highspeed_rate');
            $table->unsignedInteger('parking_rate');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
