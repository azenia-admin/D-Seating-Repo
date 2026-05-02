<?php

namespace App\Support;

use App\Models\Event;
use App\Models\User;

/**
 * Per-request permission helper for organizer Blade views (event-scoped routes).
 */
final class OrganizerPermissionBag
{
    /** @var list<string> */
    private array $keys;

    public function __construct(
        private readonly Event $event,
        private readonly ?User $user,
        private readonly bool $isOwner,
    ) {
        $this->keys = OrganizerEventPermissionEvaluator::grantedPermissions($event, $user);
    }

    public function isOwner(): bool
    {
        return $this->isOwner;
    }

    public function allows(string $permission): bool
    {
        if ($this->isOwner) {
            return true;
        }

        return in_array($permission, $this->keys, true);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function allowsAny(array $permissions): bool
    {
        if ($this->isOwner) {
            return true;
        }

        foreach ($permissions as $p) {
            if ($this->allows($p)) {
                return true;
            }
        }

        return false;
    }

    public function event(): Event
    {
        return $this->event;
    }
}
