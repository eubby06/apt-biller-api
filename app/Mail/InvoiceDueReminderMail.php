<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceDueReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, Tenant>  $tenants */
    public function __construct(public Collection $tenants) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reminder: invoices need to be created',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice-reminder',
        );
    }
}
