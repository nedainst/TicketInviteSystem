<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invitation $invitation,
        public string $reminderType = 'H-1'
    ) {
        $this->invitation->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Pengingat ({$this->reminderType}): ".$this->invitation->event->event_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-reminder',
            with: [
                'invitation' => $this->invitation,
                'event' => $this->invitation->event,
                'reminderType' => $this->reminderType,
                'ticketUrl' => route('ticket.show', ['code' => $this->invitation->invitation_code]),
            ],
        );
    }
}
