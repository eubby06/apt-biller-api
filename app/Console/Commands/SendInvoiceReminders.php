<?php

namespace App\Console\Commands;

use App\DueSoonTenants;
use App\InvalidBillingMonths;
use App\Mail\InvoiceDueReminderMail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('invoices:send-reminders')]
#[Description('Remind the administrator to create due and overdue invoices')]
class SendInvoiceReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(DueSoonTenants $dueSoonTenants): int
    {
        $address = config('mail.invoice_reminder_address');
        if (! is_string($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            $this->error('Set INVOICE_REMINDER_ADDRESS to a valid administrator email address.');

            return self::FAILURE;
        }

        try {
            $tenants = $dueSoonTenants->get();
        } catch (InvalidBillingMonths $exception) {
            $this->error($exception->getMessage());
            $this->error('Invoices: '.implode(', ', $exception->invoiceNumbers));

            return self::FAILURE;
        }

        if ($tenants->isEmpty()) {
            $this->info('No tenants need invoices.');

            return self::SUCCESS;
        }

        Mail::to($address)->send(new InvoiceDueReminderMail($tenants));
        $this->info('Invoice reminder sent to the administrator.');

        return self::SUCCESS;
    }
}
