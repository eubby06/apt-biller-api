<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_invoice(): void
    {
        $invoice = [
            'prev_date' => '2026-10-01',
            'prev_reading' => 2321,
            'curr_date' => '2026-11-01',
            'curr_reading' => 4556,
            'price' => 13,
            'amount' => 1287,
            'total_heads' => 2,
            'water_price' => 150,
            'water_amount' => 150,
            'rent_amount' => 6500,
            'internet_amount' => 1000,
            'total' => 7937,
        ];

        $response = $this->postJson('/api/invoices', $invoice);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.prev_reading', 2321)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('invoices', [
            'prev_date' => '2026-10-01',
            'curr_reading' => 4556,
            'total' => 7937,
            'status' => 'pending',
        ]);
    }

    public function test_it_rejects_an_invoice_with_invalid_data(): void
    {
        $response = $this->postJson('/api/invoices', [
            'prev_date' => '2026-11-01',
            'prev_reading' => -1,
            'curr_date' => '2026-10-01',
            'curr_reading' => 'not-a-reading',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'prev_reading',
                'curr_date',
                'curr_reading',
                'price',
                'total',
            ]);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_it_paginates_filtered_invoices(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());

        foreach ([
            ['INV-202612-001', 1, 'pending'],
            ['INV-202612-002', 1, 'pending'],
            ['INV-202612-003', 2, 'paid'],
        ] as [$invoiceNumber, $tenantId, $status]) {
            DB::table('invoices')->insert([
                'invoice_number' => $invoiceNumber,
                'tenant_id' => $tenantId,
                'prev_date' => '2026-01-01',
                'prev_reading' => 100,
                'curr_date' => '2026-02-01',
                'curr_reading' => 110,
                'total_heads' => 1,
                'water_price' => 100,
                'water_amount' => 100,
                'rent_amount' => 1000,
                'internet_amount' => 100,
                'parking_amount' => 0,
                'total' => 1200,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->getJson('/api/invoices?tenant_id=1&status=pending&per_page=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_number', 'INV-202612-002')
            ->assertJsonPath('data.0.tenant.id', 1)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('links.next', null);
    }

    public function test_it_requires_year_and_month_for_invoice_creation_and_updates(): void
    {
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $input = [
            'tenant_id' => 1,
            'billing_month' => 'November',
            'prev_date' => '2026-10-01',
            'prev_reading' => 100,
            'curr_date' => '2026-11-01',
            'curr_reading' => 110,
            'status' => 'pending',
        ];

        $this->postJson('/api/invoices', $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['billing_month']);

        $input['billing_month'] = '2026-11';
        $invoiceNumber = $this->postJson('/api/invoices', $input)
            ->assertCreated()
            ->assertJsonPath('data.billing_month', '2026-11')
            ->json('data.invoice_number');

        $input['billing_month'] = '2026-13';
        $this->putJson("/api/invoices/{$invoiceNumber}", $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['billing_month']);

        $input['billing_month'] = '2026-12';
        $this->putJson("/api/invoices/{$invoiceNumber}", $input)
            ->assertCreated()
            ->assertJsonPath('data.billing_month', '2026-12');

        $this->assertDatabaseHas('invoices', [
            'invoice_number' => $invoiceNumber,
            'billing_month' => '2026-12',
        ]);
    }
}
