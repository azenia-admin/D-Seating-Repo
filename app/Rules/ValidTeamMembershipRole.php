<?php

namespace App\Rules;

use App\Models\Event;
use App\Models\EventRole;
use App\Models\EventTeamMember;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Accepts legacy {@see EventTeamMember::ROLES} or an {@see EventRole} id for the event.
 */
final class ValidTeamMembershipRole implements ValidationRule
{
    public function __construct(
        private readonly ?string $eventId,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail(__('Choose a valid role.'));

            return;
        }

        if (in_array($value, EventTeamMember::ROLES, true)) {
            return;
        }

        if ($this->eventId === null || ! Str::isUuid($value)) {
            $fail(__('Choose a valid role.'));

            return;
        }

        if (! EventRole::query()->where('event_id', $this->eventId)->whereKey($value)->exists()) {
            $fail(__('Choose a valid role.'));
        }
    }

    public static function forRouteEvent(mixed $event): self
    {
        $id = $event instanceof Event ? (string) $event->id : null;

        return new self($id);
    }
}
