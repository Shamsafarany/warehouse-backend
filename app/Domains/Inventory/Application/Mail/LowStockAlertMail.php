<?php

namespace App\Domains\Inventory\Application\Mail;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LowStockAlertMail extends Mailable
{
    public function __construct(public Inventory $inventory) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'تنبيه: مخزون منخفض');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.low-stock-alert');
    }
}
