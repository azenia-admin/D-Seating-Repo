<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventDisplayLink;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DisplayLinkSharedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Event $event,
        public readonly EventDisplayLink $displayLink,
        public readonly string $publicUrl,
    ) {}

    public function build(): self
    {
        $eventName = (string) ($this->event->name ?? 'Event');
        $subject = __('Limited display link: :event', ['event' => $eventName]);

        return $this->subject($subject)->view('emails.display-link-shared');
    }
}
