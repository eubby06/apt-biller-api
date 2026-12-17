<?php

namespace Tests\Feature;

use App\Models\User;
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
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        DB::table('tenants')->update(['move_in_date' => '2027-02-01']);

        foreach ([
            'one month ago' => '2026-12-01',
            'turning one month tomorrow' => '2026-12-02',
            'turning one month in two days' => '2026-12-03',
            'outside the window' => '2026-12-04',
        ] as $name => $moveInDate) {
            $this->createTenant($name, $moveInDate);
        }
        $invoicedEarly = $this->createTenant('already invoiced upcoming', '2026-12-02');
        $this->createInvoice($invoicedEarly, 'INV-EARLY', '2027-01');

        $this->getJson('/api/tenants?status=due_soon')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['name' => 'one month ago'])
            ->assertJsonFragment(['name' => 'turning one month tomorrow'])
            ->assertJsonFragment(['name' => 'turning one month in two days'])
            ->assertJsonMissing(['name' => 'outside the window'])
            ->assertJsonMissing(['name' => 'already invoiced upcoming']);
    }

    public function test_it_lists_missed_periods_even_if_later_invoices_exist(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16));
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        DB::table('tenants')->update(['move_in_date' => '2027-02-01']);

        $missed = $this->createTenant('missed November', '2026-10-15');
        $invoiced = $this->createTenant('fully invoiced', '2026-11-15');
        $wrongYear = $this->createTenant('wrong year', '2026-10-15');
        $this->createInvoice($missed, 'INV-MISSED', '2026-12');
        $this->createInvoice($invoiced, 'INV-COMPLETE', '2026-12');
        $this->createInvoice($wrongYear, 'INV-CURRENT', '2026-12');
        $this->createInvoice($wrongYear, 'INV-OLD', '2025-11');

        $this->getJson('/api/tenants?status=due_soon')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'missed November'])
            ->assertJsonFragment(['name' => 'wrong year'])
            ->assertJsonMissing(['name' => 'fully invoiced'])
            ->assertJsonPath('data.1.is_invoice_created', true)
            ->assertJsonMissingPath('data.0.invoices');
    }

    public function test_it_clamps_month_end_anniversaries_to_the_last_day(): void
    {
        $this->travelTo(now()->setDate(2027, 2, 26));
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        DB::table('tenants')->update(['move_in_date' => '2027-03-01']);
        $this->createTenant('January 31', '2027-01-31');

        $this->getJson('/api/tenants?status=due_soon')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'January 31');
    }

    public function test_it_reports_legacy_billing_months_that_need_manual_correction(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16));
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        DB::table('tenants')->update(['move_in_date' => '2027-02-01']);
        $tenantId = $this->createTenant('legacy invoice', '2026-10-15');
        $this->createInvoice($tenantId, 'INV-LEGACY', 'November');
        $this->createInvoice($tenantId, 'INV-MISSING', null);

        $this->getJson('/api/tenants?status=due_soon')
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('invoice_numbers.0', 'INV-LEGACY')
            ->assertJsonPath('invoice_numbers.1', 'INV-MISSING');
    }

    public function test_it_returns_not_found_for_a_missing_tenant(): void
    {
        $this->getJson('/api/tenants/999')
            ->assertNotFound();
    }

    private function createTenant(string $name, string $moveInDate): int
    {
        return DB::table('tenants')->insertGetId([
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

    private function createInvoice(int $tenantId, string $invoiceNumber, ?string $billingMonth): void
    {
        DB::table('invoices')->insert([
            'invoice_number' => $invoiceNumber,
            'tenant_id' => $tenantId,
            'billing_month' => $billingMonth,
            'prev_date' => '2026-10-01',
            'prev_reading' => 100,
            'curr_date' => '2026-11-01',
            'curr_reading' => 110,
            'total_heads' => 1,
            'water_price' => 100,
            'water_amount' => 100,
            'rent_amount' => 1000,
            'internet_amount' => 100,
            'parking_amount' => 0,
            'total' => 1200,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
