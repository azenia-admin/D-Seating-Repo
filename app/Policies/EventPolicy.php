<?php

namespace App\Policies;

use App\Enums\OrganizerPermission;
use App\Models\Event;
use App\Models\EventTeamMember;
use App\Models\User;
use App\Support\OrganizerEventPermissionEvaluator;

class EventPolicy
{
    /**
     * Owner or active (non-revoked) team member with linked user.
     */
    public function view(User $user, Event $event): bool
    {
        return $event->userHasOrganizerAccess($user);
    }

    public function manageAsOwner(User $user, Event $event): bool
    {
        return (string) $event->organizer_id === (string) $user->id;
    }

    /**
     * Event configuration: mutating setup (tickets, seat save, registration tools, etc.).
     * Legacy event admins always pass; custom roles need at least one “manage”-level permission.
     */
    public function configure(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if (! $member) {
            return false;
        }

        if ($member->event_role_id && $member->eventRole) {
            return OrganizerEventPermissionEvaluator::allowsAny(
                $event,
                $user,
                OrganizerPermission::configureGateQualifiers(),
            );
        }

        return $member->role === EventTeamMember::ROLE_EVENT_ADMIN;
    }

    public function manageSettings(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::SETTINGS_PAYMENT,
        );
    }

    /**
     * Read-only “support” access to core event setup (details, branding entry points, seat map).
     * Does not imply ticket catalog or promo hub — use {@see browseTicketCatalog()} and
     * {@see browseRegistrationPromoHub()} for those. Legacy staff and event admins keep broad access.
     */
    public function browseEventSetup(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        // Legacy staff (no custom EventRole): broad read-only setup access. Staff + custom role uses
        // permissions from the linked role only (see evaluator).
        if ($member
            && $member->role === EventTeamMember::ROLE_STAFF
            && ! $member->event_role_id) {
            return true;
        }

        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        if ($member && $member->event_role_id && $member->eventRole) {
            return OrganizerEventPermissionEvaluator::allowsAny(
                $event,
                $user,
                OrganizerPermission::browseEventCoreSetupPeekPermissions(),
            );
        }

        return OrganizerEventPermissionEvaluator::allowsAny(
            $event,
            $user,
            OrganizerPermission::browseEventCoreSetupPeekPermissions(),
        );
    }

    /**
     * Ticket type catalog (organizer registration “Set up tickets” and legacy ticket-type index).
     */
    public function browseTicketCatalog(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        if ($this->configure($user, $event)) {
            return OrganizerEventPermissionEvaluator::allowsAny(
                $event,
                $user,
                OrganizerPermission::browseTicketCatalogPermissions(),
            );
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        if ($member && $member->role === EventTeamMember::ROLE_STAFF) {
            return OrganizerEventPermissionEvaluator::allowsAny(
                $event,
                $user,
                OrganizerPermission::browseTicketCatalogPermissions(),
            );
        }

        return OrganizerEventPermissionEvaluator::allowsAny(
            $event,
            $user,
            OrganizerPermission::browseTicketCatalogPermissions(),
        );
    }

    /**
     * Seat map editor: anyone who may edit core setup or work with the ticket catalog.
     */
    public function browseSeatPlanner(User $user, Event $event): bool
    {
        return $this->browseEventSetup($user, $event)
            || $this->browseTicketCatalog($user, $event);
    }

    /**
     * Discount / access / display-link hub (listings and read-only tabs).
     */
    public function browseRegistrationPromoHub(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny(
            $event,
            $user,
            OrganizerPermission::browseRegistrationPromoHubPermissions(),
        );
    }

    /**
     * Confirmation & reminder email templates (view).
     */
    public function browseEmailTemplates(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny(
            $event,
            $user,
            OrganizerPermission::browseEmailTemplatesPermissions(),
        );
    }

    /**
     * Edit transactional email templates for the event.
     */
    public function manageEmailTemplates(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::EMAIL_TEMPLATES_MANAGE,
        );
    }

    public function designEvent(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->event_role_id && $member->eventRole) {
            return OrganizerEventPermissionEvaluator::allowsAny($event, $user, [
                OrganizerPermission::EVENT_DESIGN,
                OrganizerPermission::EVENT_GALLERY,
            ]);
        }

        return $member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN;
    }

    public function websiteEvent(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->event_role_id && $member->eventRole) {
            return OrganizerEventPermissionEvaluator::allows(
                $event,
                $user,
                OrganizerPermission::EVENT_WEBSITE,
            );
        }

        return $member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN;
    }

    public function browseSpeakers(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny($event, $user, [
            OrganizerPermission::SPEAKERS_VIEW,
            OrganizerPermission::SPEAKERS_MANAGE,
        ]);
    }

    public function manageSpeakers(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::SPEAKERS_MANAGE,
        );
    }

    public function browseSessions(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if ($member && $member->role === EventTeamMember::ROLE_EVENT_ADMIN) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny($event, $user, [
            OrganizerPermission::SESSIONS_VIEW,
            OrganizerPermission::SESSIONS_MANAGE,
        ]);
    }

    public function manageSessions(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::SESSIONS_MANAGE,
        );
    }

    public function manageDiscountCodes(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::DISCOUNT_CODES_MANAGE,
        );
    }

    public function manageAccessCodes(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ACCESS_CODES_MANAGE,
        );
    }

    public function manageDisplayLinks(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::DISPLAY_LINKS_MANAGE,
        );
    }

    /**
     * Orders, attendees, check-in — owner, event admin, staff, or custom operate permissions.
     */
    public function operate(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        $member = $event->activeTeamMemberForUser($user);
        if (! $member) {
            return false;
        }

        if ($member->event_role_id && $member->eventRole) {
            return OrganizerEventPermissionEvaluator::allowsAny(
                $event,
                $user,
                OrganizerPermission::operatePermissions(),
            );
        }

        return in_array($member->role, [
            EventTeamMember::ROLE_EVENT_ADMIN,
            EventTeamMember::ROLE_STAFF,
        ], true);
    }

    /**
     * View orders for an event (list pages, resend confirmation from orders UI).
     */
    public function viewOrders(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ORDERS_VIEW,
        );
    }

    public function markOrderPaid(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ORDERS_MARK_PAID,
        );
    }

    public function refundOrder(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ORDERS_REFUND,
        );
    }

    /**
     * Full refund when at least one ticket line is already checked in (PRD 23.1.1 admin override).
     */
    public function refundOrderWithCheckInOverride(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ORDERS_REFUND_OVERRIDE_CHECKIN,
        );
    }

    public function cancelOrder(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ORDERS_CANCEL,
        );
    }

    public function exportOrders(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ORDERS_EXPORT,
        );
    }

    public function resendOrderConfirmation(User $user, Event $event): bool
    {
        return $this->viewOrders($user, $event);
    }

    public function applyOrderPaymentAdjustment(User $user, Event $event): bool
    {
        return $this->markOrderPaid($user, $event);
    }

    /**
     * Seat catalog JSON used from orders / attendee management flows.
     */
    public function browseOrderAvailableSeats(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny($event, $user, [
            OrganizerPermission::ORDERS_VIEW,
            OrganizerPermission::ATTENDEES_ADD,
            OrganizerPermission::ATTENDEES_CHANGE_TICKET,
            OrganizerPermission::ATTENDEES_REASSIGN_SEAT,
        ]);
    }

    public function addManualAttendees(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ATTENDEES_ADD,
        );
    }

    public function browseAttendeeManagement(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny($event, $user, [
            OrganizerPermission::ATTENDEES_VIEW,
            OrganizerPermission::ATTENDEES_EDIT,
        ]);
    }

    public function checkInAttendees(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ATTENDEES_CHECKIN,
        );
    }

    public function sendOrderPaymentLink(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ATTENDEES_SEND_PAYMENT_LINK,
        );
    }

    public function extendOfflineOrderHold(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ATTENDEES_EXTEND_HOLD,
        );
    }

    public function changeOrderTicket(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allowsAny($event, $user, [
            OrganizerPermission::ATTENDEES_CHANGE_TICKET,
            OrganizerPermission::ATTENDEES_REASSIGN_SEAT,
        ]);
    }

    public function reassignOrderSeat(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ATTENDEES_REASSIGN_SEAT,
        );
    }

    public function editOrderAttendees(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ATTENDEES_EDIT,
        );
    }

    public function accessAuctionModule(User $user, Event $event): bool
    {
        return false;
    }

    public function accessFundModule(User $user, Event $event): bool
    {
        return false;
    }

    public function accessDonationsModule(User $user, Event $event): bool
    {
        return false;
    }

    public function accessMeetingsModule(User $user, Event $event): bool
    {
        return false;
    }

    public function accessEngageModule(User $user, Event $event): bool
    {
        return false;
    }

    /**
     * Analytics tab for the current event context (organizer sidebar).
     */
    public function viewEventAnalytics(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event) || $this->configure($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::ANALYTICS_VIEW,
        );
    }

    /**
     * Organizer home dashboard aggregate (any accessible event may grant access).
     */
    public function viewOrganizerDashboard(User $user, Event $event): bool
    {
        if ($this->manageAsOwner($user, $event)) {
            return true;
        }

        return OrganizerEventPermissionEvaluator::allows(
            $event,
            $user,
            OrganizerPermission::DASHBOARD_VIEW,
        );
    }
}
