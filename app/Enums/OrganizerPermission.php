<?php

namespace App\Enums;

use App\Models\EventRole;
use App\Policies\EventPolicy;

class OrganizerPermission
{
    // ── Dashboard ─────────────────────────────────────────────────────────────
    const DASHBOARD_VIEW = 'dashboard.view';

    const ANALYTICS_VIEW = 'analytics.view';

    // ── Event Management ──────────────────────────────────────────────────────
    const EVENT_EDIT = 'event.edit';

    const EVENT_DESIGN = 'event.design';

    const EVENT_WEBSITE = 'event.website';

    const EVENT_GALLERY = 'event.gallery';

    const EVENT_DELETE = 'event.delete';

    // ── Tickets & Registration ────────────────────────────────────────────────
    const TICKETS_VIEW = 'tickets.view';

    const TICKETS_MANAGE = 'tickets.manage';

    const DISCOUNT_CODES_VIEW = 'discount_codes.view';

    const DISCOUNT_CODES_MANAGE = 'discount_codes.manage';

    const ACCESS_CODES_VIEW = 'access_codes.view';

    const ACCESS_CODES_MANAGE = 'access_codes.manage';

    const DISPLAY_LINKS_VIEW = 'display_links.view';

    const DISPLAY_LINKS_MANAGE = 'display_links.manage';

    const EMAIL_TEMPLATES_VIEW = 'email_templates.view';

    const EMAIL_TEMPLATES_MANAGE = 'email_templates.manage';

    // ── Orders ────────────────────────────────────────────────────────────────
    const ORDERS_VIEW = 'orders.view';

    const ORDERS_MARK_PAID = 'orders.mark_paid';

    const ORDERS_REFUND = 'orders.refund';

    /** Full refund when any attendee is already checked in (PRD 23.1.1). */
    const ORDERS_REFUND_OVERRIDE_CHECKIN = 'orders.refund_override_checkin';

    const ORDERS_CANCEL = 'orders.cancel';

    const ORDERS_EXPORT = 'orders.export';

    // ── Attendees ─────────────────────────────────────────────────────────────
    const ATTENDEES_VIEW = 'attendees.view';

    const ATTENDEES_ADD = 'attendees.add';

    const ATTENDEES_EDIT = 'attendees.edit';

    const ATTENDEES_CHECKIN = 'attendees.checkin';

    const ATTENDEES_CHANGE_TICKET = 'attendees.change_ticket';

    const ATTENDEES_REASSIGN_SEAT = 'attendees.reassign_seat';

    const ATTENDEES_SEND_PAYMENT_LINK = 'attendees.send_payment_link';

    const ATTENDEES_EXTEND_HOLD = 'attendees.extend_hold';

    // ── Speakers & Sessions ───────────────────────────────────────────────────
    const SPEAKERS_VIEW = 'speakers.view';

    const SPEAKERS_MANAGE = 'speakers.manage';

    const SESSIONS_VIEW = 'sessions.view';

    const SESSIONS_MANAGE = 'sessions.manage';

    // ── Settings ──────────────────────────────────────────────────────────────
    const SETTINGS_PAYMENT = 'settings.payment';

    const TEAM_VIEW = 'team.view';

    const TEAM_MANAGE = 'team.manage';

    // ─────────────────────────────────────────────────────────────────────────
    //  Grouped permission list for UI (key => human label)
    // ─────────────────────────────────────────────────────────────────────────

    /** @return array<string, array<string, string>> */
    public static function grouped(): array
    {
        return [
            'Dashboard' => [
                self::DASHBOARD_VIEW => 'View dashboard',
                self::ANALYTICS_VIEW => 'View analytics',
            ],
            'Event Management' => [
                self::EVENT_EDIT => 'Edit event details',
                self::EVENT_DESIGN => 'Edit design & branding',
                self::EVENT_WEBSITE => 'Edit event website',
                self::EVENT_GALLERY => 'Manage gallery & carousel',
                self::EVENT_DELETE => 'Delete event',
            ],
            'Tickets & Registration' => [
                self::TICKETS_VIEW => 'View ticket types',
                self::TICKETS_MANAGE => 'Create / edit / delete tickets',
                self::DISCOUNT_CODES_VIEW => 'View discount codes',
                self::DISCOUNT_CODES_MANAGE => 'Create / edit / delete discount codes',
                self::ACCESS_CODES_VIEW => 'View access codes',
                self::ACCESS_CODES_MANAGE => 'Create / edit / delete access codes',
                self::DISPLAY_LINKS_VIEW => 'View display links',
                self::DISPLAY_LINKS_MANAGE => 'Create / edit / delete display links',
                self::EMAIL_TEMPLATES_VIEW => 'View email templates',
                self::EMAIL_TEMPLATES_MANAGE => 'Edit email templates',
            ],
            'Orders' => [
                self::ORDERS_VIEW => 'View orders',
                self::ORDERS_MARK_PAID => 'Mark orders as paid',
                self::ORDERS_REFUND => 'Refund orders',
                self::ORDERS_REFUND_OVERRIDE_CHECKIN => 'Override: full refund with checked-in tickets',
                self::ORDERS_CANCEL => 'Cancel orders',
                self::ORDERS_EXPORT => 'Export orders (CSV)',
            ],
            'Attendees' => [
                self::ATTENDEES_VIEW => 'View attendees',
                self::ATTENDEES_ADD => 'Manually add attendees',
                self::ATTENDEES_EDIT => 'Edit attendee details',
                self::ATTENDEES_CHECKIN => 'Check-in attendees',
                self::ATTENDEES_CHANGE_TICKET => 'Change ticket type',
                self::ATTENDEES_REASSIGN_SEAT => 'Reassign seats',
                self::ATTENDEES_SEND_PAYMENT_LINK => 'Send payment links',
                self::ATTENDEES_EXTEND_HOLD => 'Extend payment holds',
            ],
            'Speakers & Sessions' => [
                self::SPEAKERS_VIEW => 'View speakers',
                self::SPEAKERS_MANAGE => 'Manage speakers',
                self::SESSIONS_VIEW => 'View sessions',
                self::SESSIONS_MANAGE => 'Manage sessions',
            ],
            'Settings' => [
                self::SETTINGS_PAYMENT => 'Payment settings',
                self::TEAM_VIEW => 'View team members',
                self::TEAM_MANAGE => 'Manage team members',
            ],
        ];
    }

    /** All permission keys as a flat array. */
    public static function all(): array
    {
        return array_merge(...array_values(array_map('array_keys', self::grouped())));
    }

    /**
     * Writer capability => implied reader/view key for custom {@see EventRole} rows.
     *
     * Custom roles often store only “manage” keys; we still treat those users as able to open the
     * corresponding read-only surfaces (lists, tabs, previews) without requiring a separate *_VIEW row.
     *
     * @return array<string, string>
     */
    public static function implicitReaderGrantedByWriter(): array
    {
        return [
            self::TICKETS_MANAGE => self::TICKETS_VIEW,
            self::DISCOUNT_CODES_MANAGE => self::DISCOUNT_CODES_VIEW,
            self::ACCESS_CODES_MANAGE => self::ACCESS_CODES_VIEW,
            self::DISPLAY_LINKS_MANAGE => self::DISPLAY_LINKS_VIEW,
            self::EMAIL_TEMPLATES_MANAGE => self::EMAIL_TEMPLATES_VIEW,
            self::SPEAKERS_MANAGE => self::SPEAKERS_VIEW,
            self::SESSIONS_MANAGE => self::SESSIONS_VIEW,
            self::TEAM_MANAGE => self::TEAM_VIEW,
        ];
    }

    /**
     * Permissions for seeded “full admin” custom roles — kept identical to {@see self::all()}
     * so built-in event_admin, templates, and docs never drift from owner-level capability keys.
     */
    public static function adminPermissions(): array
    {
        return self::all();
    }

    /** Permissions granted to the legacy staff role: read-only / viewer on operational surfaces. */
    public static function staffPermissions(): array
    {
        return [
            self::DASHBOARD_VIEW,
            self::ANALYTICS_VIEW,
            self::TICKETS_VIEW,
            self::ORDERS_VIEW,
            self::ATTENDEES_VIEW,
            self::DISCOUNT_CODES_VIEW,
            self::ACCESS_CODES_VIEW,
            self::DISPLAY_LINKS_VIEW,
            self::EMAIL_TEMPLATES_VIEW,
        ];
    }

    /** Permissions that qualify a custom-role member for the broad `configure` gate. */
    public static function configurePermissions(): array
    {
        return [
            self::EVENT_EDIT, self::EVENT_DESIGN, self::EVENT_WEBSITE,
            self::EVENT_GALLERY, self::EVENT_DELETE,
            self::TICKETS_VIEW, self::TICKETS_MANAGE,
            self::DISCOUNT_CODES_VIEW, self::DISCOUNT_CODES_MANAGE,
            self::ACCESS_CODES_VIEW, self::ACCESS_CODES_MANAGE,
            self::DISPLAY_LINKS_VIEW, self::DISPLAY_LINKS_MANAGE,
            self::EMAIL_TEMPLATES_VIEW, self::EMAIL_TEMPLATES_MANAGE,
            self::SPEAKERS_VIEW, self::SPEAKERS_MANAGE,
            self::SESSIONS_VIEW, self::SESSIONS_MANAGE,
            self::SETTINGS_PAYMENT,
            self::TEAM_VIEW, self::TEAM_MANAGE,
        ];
    }

    /**
     * Permissions that pass the {@see EventPolicy::configure()} gate.
     * Excludes *_VIEW-only keys so catalog viewers are not treated as full editors.
     *
     * @return list<string>
     */
    public static function configureGateQualifiers(): array
    {
        return [
            self::EVENT_EDIT,
            self::EVENT_DESIGN,
            self::EVENT_WEBSITE,
            self::EVENT_GALLERY,
            self::EVENT_DELETE,
            self::TICKETS_MANAGE,
            self::DISCOUNT_CODES_MANAGE,
            self::ACCESS_CODES_MANAGE,
            self::DISPLAY_LINKS_MANAGE,
            self::EMAIL_TEMPLATES_MANAGE,
            self::SPEAKERS_MANAGE,
            self::SESSIONS_MANAGE,
        ];
    }

    /**
     * Permissions that let a custom role open “core” organizer setup (details, design links, seat
     * builder entry) — excludes tickets, promo hub, email templates, speakers, and sessions so
     * those surfaces stay gated by their own keys.
     *
     * @return list<string>
     */
    public static function browseEventCoreSetupPeekPermissions(): array
    {
        return [
            self::EVENT_EDIT,
            self::EVENT_DESIGN,
            self::EVENT_WEBSITE,
            self::EVENT_GALLERY,
            self::EVENT_DELETE,
        ];
    }

    /**
     * @return list<string>
     */
    public static function browseTicketCatalogPermissions(): array
    {
        return [
            self::TICKETS_VIEW,
            self::TICKETS_MANAGE,
        ];
    }

    /**
     * @return list<string>
     */
    public static function browseRegistrationPromoHubPermissions(): array
    {
        return [
            self::DISCOUNT_CODES_VIEW,
            self::DISCOUNT_CODES_MANAGE,
            self::ACCESS_CODES_VIEW,
            self::ACCESS_CODES_MANAGE,
            self::DISPLAY_LINKS_VIEW,
            self::DISPLAY_LINKS_MANAGE,
        ];
    }

    /**
     * @return list<string>
     */
    public static function browseEmailTemplatesPermissions(): array
    {
        return [
            self::EMAIL_TEMPLATES_VIEW,
            self::EMAIL_TEMPLATES_MANAGE,
        ];
    }

    /** Permissions that qualify a custom-role member for the broad `operate` gate. */
    public static function operatePermissions(): array
    {
        return [
            self::ORDERS_VIEW, self::ORDERS_MARK_PAID, self::ORDERS_REFUND,
            self::ORDERS_CANCEL, self::ORDERS_EXPORT,
            self::ATTENDEES_VIEW, self::ATTENDEES_ADD, self::ATTENDEES_EDIT,
            self::ATTENDEES_CHECKIN, self::ATTENDEES_CHANGE_TICKET,
            self::ATTENDEES_REASSIGN_SEAT, self::ATTENDEES_SEND_PAYMENT_LINK,
            self::ATTENDEES_EXTEND_HOLD,
        ];
    }
}
