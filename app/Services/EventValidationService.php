<?php

namespace App\Services;

use App\Models\Event;
use App\Models\TicketType;

class EventValidationService
{
    public function __construct(
        private readonly EventPublishReadinessService $publishReadiness,
    ) {}

    /**
     * @return array<int, string> list of validation error messages
     */
    public function validateBeforePublish(Event $event): array
    {
        $errors = [];

        if (! trim((string) $event->name)) {
            $errors[] = 'Event name is required.';
        }
        if (! $event->starts_at) {
            $errors[] = 'Event start date/time is required.';
        }
        if (! $event->ends_at) {
            $errors[] = 'Event end date/time is required.';
        }
        if ($event->starts_at && $event->ends_at && $event->ends_at->lessThanOrEqualTo($event->starts_at)) {
            $errors[] = 'Event end date/time must be after the start date/time.';
        }
        if (! trim((string) $event->timezone)) {
            $errors[] = 'Timezone is required.';
        }

        $modules = is_array($event->modules) ? $event->modules : [];
        $hasRegistration = in_array('registration', $modules, true);
        $hasAnyTicket = TicketType::query()->forEvent((string) $event->id)->exists();

        if ($hasRegistration || $hasAnyTicket) {
            if (! $hasAnyTicket) {
                $errors[] = 'At least one ticket type is required before publishing.';
            }
        }

        $readiness = $this->publishReadiness->evaluate($event);
        foreach ($readiness['blocking_reasons'] as $reason) {
            $errors[] = $reason;
        }

        return $errors;
    }
}
