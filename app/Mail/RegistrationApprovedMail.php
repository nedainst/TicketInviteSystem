<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Registration $registration
    ) {
        $this->registration->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pendaftaran Disetujui & Tiket QR: '.$this->registration->event->event_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-approved',
            with: [
                'registration' => $this->registration,
                'event' => $this->registration->event,
                'ticketUrl' => route('ticket.show', ['code' => $this->registration->qr_code]),
            ],
        );
    }
}
