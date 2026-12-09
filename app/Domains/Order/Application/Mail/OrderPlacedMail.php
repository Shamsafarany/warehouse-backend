<?php

namespace App\Domains\Order\Application\Mail;

use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderPlacedMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'تم استلام طلبك بنجاح');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-placed');
    }
}
