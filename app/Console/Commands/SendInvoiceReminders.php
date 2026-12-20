<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Mail\InvoiceDueReminderMail;
use App\Models\Invoice;

#[Signature('invoices:send-reminders')]
#[Description('Send email reminders for due and overdue invoices')]
class SendInvoiceReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now('Asia/Manila')->toDateString();

        // Fetch pending invoices due today (adjust column names to match your schema)
        $invoices = Invoice::with('tenant')
            ->where('status', 'pending')
            ->whereDate('due_date', $today)
            ->get();

        if ($invoices->isEmpty()) {
            $this->info('No due invoices found for today.');
            return self::SUCCESS;
        }

        foreach ($invoices as $invoice) {
            if (! $invoice->tenant?->email) {
                continue;
            }

            Mail::to($invoice->tenant->email)->send(new InvoiceDueReminderMail($invoice));
            $this->info("Reminder sent for {$invoice->invoice_number} to {$invoice->tenant->email}");
        }

        return self::SUCCESS;
    }
}
