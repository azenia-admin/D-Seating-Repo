<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\Event;
use Illuminate\Support\Facades\View;

class EventEmailTemplateProvisioner
{
    /**
     * Ensure each event has editable template rows (inactive by default until the organizer turns them on).
     */
    public function ensureProvisioned(Event $event): void
    {
        foreach (EmailTemplate::TYPES as $type) {
            EmailTemplate::query()->firstOrCreate(
                [
                    'event_id' => $event->id,
                    'type' => $type,
                ],
                [
                    'subject' => $this->defaultSubject($type, $event),
                    'body_html' => $this->defaultBodyHtml($type),
                    'is_active' => false,
                ]
            );
        }
    }

    private function defaultSubject(string $type, Event $event): string
    {
        $name = (string) ($event->name ?? 'Event');

        return match ($type) {
            EmailTemplate::TYPE_ORDER_CONFIRMATION => "Booking update — {$name}",
            EmailTemplate::TYPE_ATTENDEE_TICKET => "Your ticket — {$name}",
            EmailTemplate::TYPE_PAYMENT_REMINDER => "Payment reminder — {$name}",
            default => $name,
        };
    }

    private function defaultBodyHtml(string $type): string
    {
        return match ($type) {
            EmailTemplate::TYPE_ORDER_CONFIRMATION => View::make('emails.defaults.order-confirmation-inner')->render(),
            EmailTemplate::TYPE_ATTENDEE_TICKET => View::make('emails.defaults.attendee-ticket-inner')->render(),
            EmailTemplate::TYPE_PAYMENT_REMINDER => View::make('emails.defaults.payment-reminder-inner')->render(),
            default => '<p></p>',
        };
    }
}
