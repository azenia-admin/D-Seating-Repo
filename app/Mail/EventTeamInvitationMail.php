<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventTeamMember;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventTeamInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Event $event,
        public EventTeamMember $eventTeamMember,
        public string $acceptUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('You are invited to join :event', ['event' => $this->event->name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-team-invitation',
            with: [
                'appName' => config('app.name', 'Seating'),
                'event' => $this->event,
                'eventTeamMember' => $this->eventTeamMember,
                'acceptUrl' => $this->acceptUrl,
            ],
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
