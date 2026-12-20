<p>Hi {{ $invoice->tenant->first_name }},</p>

<p>This is a friendly reminder that invoice <strong>{{ $invoice->invoice_number }}</strong> for <strong>₱{{ number_format($invoice->total_amount, 2) }}</strong> is due today ({{ $invoice->due_date->format('M d, Y') }}).</p>

<p>Please settle your balance at your earliest convenience. Thank you!</p>
