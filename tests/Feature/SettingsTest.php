<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_settings_with_all_rates(): void
    {
        $user = User::where('email', 'admin@gmail.com')->firstOrFail();
        $rates = [
            'water_rate' => 150,
            'electricity_rate' => 13,
            'internet_lowspeed_rate' => 500,
            'internet_highspeed_rate' => 1000,
            'parking_rate' => 200,
        ];

        $this->actingAs($user)->postJson('/api/settings', $rates)
            ->assertCreated()
            ->assertJsonPath('data.water_rate', 150)
            ->assertJsonPath('data.electricity_rate', 13)
            ->assertJsonPath('data.internet_lowspeed_rate', 500)
            ->assertJsonPath('data.internet_highspeed_rate', 1000)
            ->assertJsonPath('data.parking_rate', 200);

        $this->assertDatabaseHas('settings', $rates);
    }
}
