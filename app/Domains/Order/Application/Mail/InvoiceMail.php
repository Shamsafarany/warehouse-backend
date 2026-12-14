<?php

namespace App\Domains\Order\Application\Mail;

use App\Domains\Order\Infrastructure\Models\Invoice;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvoiceMail extends Mailable
{
    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "فاتورة طلبك {$this->invoice->number}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invoice-issued');
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => view('invoices.invoice', ['invoice' => $this->invoice])->render(),
                "{$this->invoice->number}.html"
            )->withMime('text/html'),
        ];
    }
}
