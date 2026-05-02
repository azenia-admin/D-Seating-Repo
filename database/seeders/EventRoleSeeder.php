<?php

namespace Database\Seeders;

use App\Enums\OrganizerPermission;
use App\Models\Event;
use App\Models\EventRole;
use Illuminate\Database\Seeder;

/**
 * EventRoleSeeder
 *
 * Creates three default role templates for every event that doesn't already
 * have any custom roles:
 *
 *  1. Check-in Staff        – check-in + view orders/attendees only
 *  2. Registration Manager  – tickets, orders, attendees, discount/access codes
 *  3. Full Admin            – everything except owner-only settings
 *
 * Safe to run multiple times (idempotent): skips events that already have
 * at least one custom role.
 *
 * Usage:
 *   php artisan db:seed --class=EventRoleSeeder
 */
class EventRoleSeeder extends Seeder
{
    /**
     * Default role templates.
     * Each entry: [ name, description, permissions[] ]
     *
     * @var array<int, array{name: string, description: string, permissions: list<string>}>
     */
    private array $templates = [];

    public function __construct()
    {
        $this->templates = [
            [
                'name' => 'Check-in Staff',
                'description' => 'Can view orders and check in attendees. No access to tickets, payments, or settings.',
                'permissions' => [
                    OrganizerPermission::DASHBOARD_VIEW,
                    OrganizerPermission::ORDERS_VIEW,
                    OrganizerPermission::ATTENDEES_VIEW,
                    OrganizerPermission::ATTENDEES_EDIT,
                    OrganizerPermission::ATTENDEES_CHECKIN,
                ],
            ],
            [
                'name' => 'Registration Manager',
                'description' => 'Manages tickets, discount codes, orders, and attendees. Cannot edit event design or settings.',
                'permissions' => [
                    OrganizerPermission::DASHBOARD_VIEW,
                    OrganizerPermission::ANALYTICS_VIEW,
                    OrganizerPermission::TICKETS_VIEW,
                    OrganizerPermission::TICKETS_MANAGE,
                    OrganizerPermission::DISCOUNT_CODES_VIEW,
                    OrganizerPermission::DISCOUNT_CODES_MANAGE,
                    OrganizerPermission::ACCESS_CODES_VIEW,
                    OrganizerPermission::ACCESS_CODES_MANAGE,
                    OrganizerPermission::DISPLAY_LINKS_VIEW,
                    OrganizerPermission::DISPLAY_LINKS_MANAGE,
                    OrganizerPermission::EMAIL_TEMPLATES_VIEW,
                    OrganizerPermission::EMAIL_TEMPLATES_MANAGE,
                    OrganizerPermission::ORDERS_VIEW,
                    OrganizerPermission::ORDERS_MARK_PAID,
                    OrganizerPermission::ORDERS_REFUND,
                    OrganizerPermission::ORDERS_CANCEL,
                    OrganizerPermission::ORDERS_EXPORT,
                    OrganizerPermission::ATTENDEES_VIEW,
                    OrganizerPermission::ATTENDEES_ADD,
                    OrganizerPermission::ATTENDEES_EDIT,
                    OrganizerPermission::ATTENDEES_CHECKIN,
                    OrganizerPermission::ATTENDEES_CHANGE_TICKET,
                    OrganizerPermission::ATTENDEES_REASSIGN_SEAT,
                    OrganizerPermission::ATTENDEES_SEND_PAYMENT_LINK,
                    OrganizerPermission::ATTENDEES_EXTEND_HOLD,
                ],
            ],
            [
                'name' => 'Full Admin',
                'description' => 'Full access to all event features except owner-only settings and team management.',
                'permissions' => OrganizerPermission::adminPermissions(),
            ],
        ];
    }

    public function run(): void
    {
        $events = Event::query()->get(['id', 'name']);

        $created = 0;
        $skipped = 0;

        foreach ($events as $event) {
            // Skip if this event already has custom roles
            $hasRoles = EventRole::query()
                ->where('event_id', $event->id)
                ->exists();

            if ($hasRoles) {
                $skipped++;

                continue;
            }

            foreach ($this->templates as $template) {
                EventRole::create([
                    'event_id' => $event->id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'permissions' => $template['permissions'],
                ]);
            }

            $created++;
        }

        $this->command->info(
            sprintf(
                'EventRoleSeeder: seeded %d event(s) with %d roles each. Skipped %d event(s) (already had roles).',
                $created,
                count($this->templates),
                $skipped,
            )
        );
    }
}
