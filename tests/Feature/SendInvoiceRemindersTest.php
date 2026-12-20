<?php

namespace Tests\Feature;

use App\Mail\InvoiceDueReminderMail;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendInvoiceRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_the_administrator_a_summary_of_tenants_with_missing_invoices(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16));
        config(['mail.invoice_reminder_address' => 'manager@example.com']);
        DB::table('tenants')->where('id', 1)->update(['name' => 'Overdue tenant', 'move_in_date' => '2026-10-15']);
        DB::table('tenants')->where('id', 2)->update(['name' => 'Invoiced tenant', 'move_in_date' => '2026-11-15']);
        $this->createInvoice(1, 'INV-LATER', '2026-12');
        $this->createInvoice(2, 'INV-COMPLETE', '2026-12');
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertSent(InvoiceDueReminderMail::class, function (InvoiceDueReminderMail $mail): bool {
            return $mail->hasTo('manager@example.com')
                && $mail->tenants->pluck('name')->all() === ['Overdue tenant'];
        });
        Mail::assertSentCount(1);
    }

    public function test_it_sends_nothing_when_no_invoices_need_creating(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16));
        config(['mail.invoice_reminder_address' => 'manager@example.com']);
        DB::table('tenants')->update(['move_in_date' => '2026-12-01']);
        Mail::fake();

        $this->artisan('invoices:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_it_fails_when_the_administrator_address_is_missing(): void
    {
        config(['mail.invoice_reminder_address' => null]);
        Mail::fake();

        $this->artisan('invoices:send-reminders')
            ->expectsOutput('Set INVOICE_REMINDER_ADDRESS to a valid administrator email address.')
            ->assertFailed();

        Mail::assertNothingSent();
    }

    public function test_it_fails_without_sending_when_legacy_billing_months_need_correction(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16));
        config(['mail.invoice_reminder_address' => 'manager@example.com']);
        DB::table('tenants')->update(['move_in_date' => '2026-10-15']);
        $this->createInvoice(1, 'INV-LEGACY', 'November');
        Mail::fake();

        $this->artisan('invoices:send-reminders')
            ->expectsOutput('Invoices: INV-LEGACY')
            ->assertFailed();

        Mail::assertNothingSent();
    }

    public function test_reminder_email_renders_tenants(): void
    {
        $tenants = Tenant::query()->where('id', 1)->get();

        (new InvoiceDueReminderMail($tenants))
            ->assertSeeInHtml('Trixie')
            ->assertSeeInHtml('unit 4');
    }

    private function createInvoice(int $tenantId, string $invoiceNumber, string $billingMonth): void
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
        ]);
    }
}
