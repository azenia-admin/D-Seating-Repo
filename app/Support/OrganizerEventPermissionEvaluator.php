<?php

namespace App\Support;

use App\Enums\OrganizerPermission;
use App\Models\Event;
use App\Models\EventTeamMember;
use App\Models\User;

final class OrganizerEventPermissionEvaluator
{
    /**
     * @return list<string>
     */
    public static function grantedPermissions(Event $event, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        if ((string) $event->organizer_id === (string) $user->id) {
            return OrganizerPermission::all();
        }

        $member = $event->teamMembers()
            ->activeForUser((string) $user->id)
            ->with('eventRole')
            ->first();

        if (! $member) {
            return [];
        }

        // Legacy “event admin” is always full capability for organizer surfaces, even if a custom
        // EventRole row is linked (e.g. template) — do not let that row narrow an event admin.
        if ($member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return OrganizerPermission::all();
        }

        if ($member->event_role_id) {
            $role = $member->eventRole;
            if ($role) {
                $allowed = OrganizerPermission::all();
                $fromRole = array_values(array_intersect($allowed, $role->permissions ?? []));

                return self::expandImplicitReadersForCustomRole($fromRole);
            }
        }

        return match ($member->role) {
            EventTeamMember::ROLE_STAFF => OrganizerPermission::staffPermissions(),
            default => [],
        };
    }

    public static function allows(Event $event, ?User $user, string $permission): bool
    {
        return in_array($permission, self::grantedPermissions($event, $user), true);
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function allowsAny(Event $event, ?User $user, array $permissions): bool
    {
        $granted = self::grantedPermissions($event, $user);
        foreach ($permissions as $p) {
            if (in_array($p, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $granted
     * @return list<string>
     */
    private static function expandImplicitReadersForCustomRole(array $granted): array
    {
        $map = OrganizerPermission::implicitReaderGrantedByWriter();
        $set = [];
        foreach ($granted as $key) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            $set[$key] = true;
            if (isset($map[$key])) {
                $set[$map[$key]] = true;
            }
        }

        return array_keys($set);
    }
}
