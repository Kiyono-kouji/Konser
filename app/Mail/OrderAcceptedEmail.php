<?php

namespace App\Mail;

use App\Models\TicketRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderAcceptedEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $user_email;

    public string $user_name;

    public TicketRegistration $registration;

    public function __construct(TicketRegistration $registration)
    {
        $this->registration = $registration;
        $this->user_email = $registration->buyer_email;
        $this->user_name = $registration->buyer_name;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ticket Order Confirmed — LANY Live in Jakarta',
            from: config('mail.from.address'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail-template.order-accepted',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
