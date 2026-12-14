<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_a_tenant_by_id(): void
    {
        DB::table('tenants')->where('id', 2)->update(['due_date' => '02-29']);

        $this->getJson('/api/tenants/2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 2)
            ->assertJsonPath('data.name', 'Vince')
            ->assertJsonPath('data.due_date', '02-29');
    }

    public function test_the_tenant_listing_returns_month_and_day_only(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 5));

        $this->getJson('/api/tenants')
            ->assertOk()
            ->assertJsonPath('data.0.due_date', '03-05')
            ->assertJsonPath('data.1.due_date', '03-05');
    }

    public function test_it_lists_tenants_due_soon_by_month_and_day(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 1));
        DB::table('tenants')->update(['move_in_date' => '2000-02-01']);

        foreach ([
            'one month ago' => '2020-12-01',
            'turning one month tomorrow' => '2004-12-02',
            'turning one month in two days' => '2025-12-03',
            'today' => '2024-01-01',
            'same day in another month' => '2025-10-02',
            'outside the window' => '2024-12-04',
            'too early' => '2025-11-30',
        ] as $name => $moveInDate) {
            DB::table('tenants')->insert([
                'name' => $name,
                'unit' => 1,
                'total_heads' => 1,
                'rent_amount' => 1000,
                'internet_plan' => 'low_speed',
                'move_in_date' => $moveInDate,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->getJson('/api/tenants?status=due_soon')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['name' => 'one month ago'])
            ->assertJsonFragment(['name' => 'turning one month tomorrow'])
            ->assertJsonFragment(['name' => 'turning one month in two days'])
            ->assertJsonMissing(['name' => 'today'])
            ->assertJsonMissing(['name' => 'same day in another month'])
            ->assertJsonMissing(['name' => 'outside the window'])
            ->assertJsonMissing(['name' => 'too early']);
    }

    public function test_it_returns_not_found_for_a_missing_tenant(): void
    {
        $this->getJson('/api/tenants/999')
            ->assertNotFound();
    }
}
