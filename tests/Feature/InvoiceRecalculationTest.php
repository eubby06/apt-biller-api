<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceRecalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_update_calculate_amounts_with_current_rates_and_tenant_details(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        DB::table('settings')->insert([
            'tenant_id' => 0,
            'water_rate' => 10,
            'electricity_rate' => 2,
            'internet_lowspeed_rate' => 100,
            'internet_highspeed_rate' => 200,
            'parking_rate' => 0,
        ]);
        $input = [
            'tenant_id' => 1,
            'prev_date' => '2026-01-01',
            'prev_reading' => 100,
            'curr_date' => '2026-02-01',
            'curr_reading' => 110,
            'status' => 'pending',
        ];

        $response = $this->postJson('/api/invoices', $input)
            ->assertCreated()
            ->assertJsonPath('data.electricity_amount', 20)
            ->assertJsonPath('data.water_amount', 20)
            ->assertJsonPath('data.internet_amount', 100)
            ->assertJsonPath('data.total', 6140);

        $id = $response->json('data.id');
        DB::table('settings')->where('tenant_id', 0)->update([
            'water_rate' => 30,
            'electricity_rate' => 5,
            'internet_highspeed_rate' => 300,
        ]);
        DB::table('tenants')->where('id', 1)->update([
            'total_heads' => 3,
            'rent_amount' => 7000.50,
            'internet_plan' => 'high_speed',
        ]);
        $input['curr_reading'] = 120;
        $input['status'] = 'paid';

        $this->putJson("/api/invoices/{$id}", $input)
            ->assertCreated()
            ->assertJsonPath('data.status', 'paid');

        $this->assertDatabaseHas('invoices', [
            'id' => $id,
            'tenant_id' => 1,
            'prev_date' => '2026-01-01',
            'curr_date' => '2026-02-01',
            'prev_reading' => 100,
            'curr_reading' => 120,
            'electricity_rate' => 5,
            'electricity_amount' => 100,
            'total_heads' => 3,
            'water_price' => 30,
            'water_amount' => 90,
            'rent_amount' => 7000.50,
            'internet_amount' => 300,
            'total' => 7490.50,
            'status' => 'paid',
        ]);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_it_uses_configured_default_rates_when_no_settings_exist(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        config([
            'rates.electricity' => 3,
            'rates.water' => 20,
            'rates.internet_lowspeed' => 120,
        ]);

        $input = [
            'tenant_id' => 1,
            'prev_date' => '2026-01-01',
            'prev_reading' => 100,
            'curr_date' => '2026-02-01',
            'curr_reading' => 110,
            'status' => 'pending',
        ];

        $response = $this->postJson('/api/invoices', $input)->assertCreated()
            ->assertJsonPath('data.electricity_amount', 30)
            ->assertJsonPath('data.water_amount', 40)
            ->assertJsonPath('data.internet_amount', 120)
            ->assertJsonPath('data.total', 6190);

        config(['rates.electricity' => 4]);
        $id = $response->json('data.id');

        $this->putJson("/api/invoices/{$id}", $input)->assertCreated()
            ->assertJsonPath('data.electricity_amount', 40)
            ->assertJsonPath('data.total', 6200);
    }

    public function test_creation_uses_the_previous_invoice_current_date(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $input = [
            'tenant_id' => 1,
            'prev_date' => '2026-01-01',
            'prev_reading' => 100,
            'curr_date' => '2026-02-01',
            'curr_reading' => 110,
            'status' => 'pending',
        ];
        $this->postJson('/api/invoices', $input)->assertCreated();
        $input['curr_date'] = '2026-03-01';

        $this->postJson('/api/invoices', $input)
            ->assertCreated()
            ->assertJsonPath('data.prev_date', '2026-02-01');
    }

    public function test_it_rejects_an_invalid_update_without_changing_the_invoice(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $invoice = [
            'tenant_id' => 1,
            'prev_date' => '2026-01-01',
            'prev_reading' => 100,
            'curr_date' => '2026-02-01',
            'curr_reading' => 110,
            'status' => 'pending',
        ];
        $id = $this->postJson('/api/invoices', $invoice)->assertCreated()->json('data.id');
        $invoice['curr_reading'] = -1;

        $this->putJson("/api/invoices/{$id}", $invoice)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['curr_reading']);

        $this->assertDatabaseHas('invoices', ['id' => $id, 'curr_reading' => 110]);
    }

    public function test_it_cannot_recalculate_an_invoice_whose_tenant_was_deleted(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $invoice = [
            'tenant_id' => 1,
            'prev_date' => '2026-01-01',
            'prev_reading' => 100,
            'curr_date' => '2026-02-01',
            'curr_reading' => 110,
            'status' => 'pending',
        ];
        $id = $this->postJson('/api/invoices', $invoice)->assertCreated()->json('data.id');
        DB::table('tenants')->where('id', 1)->delete();
        $invoice['curr_reading'] = 120;

        $this->putJson("/api/invoices/{$id}", $invoice)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The invoice tenant could not be found.');

        $this->assertDatabaseHas('invoices', ['id' => $id, 'curr_reading' => 110, 'tenant_id' => null]);
    }
}
