# PRD Audit Fixes — Event Module

**Date:** 2026-04-20  
**Goal:** Implement all items marked **PARTIAL/MISSING** in `docs/updates/2026-04-20-event-prd-audit.md` and update audit to **100% DONE**.

---

## What was implemented

### Organizer events list (PRD §4)
- Added **Upcoming / Past / All** tabs.
- Default view is **Upcoming**, ordered **chronologically** (soonest first).
- Past view orders newest-ended first.
- Improved empty-state with a clear **Create Event Now** CTA.

### Public event page price range (PRD §8–10)
- Price range now reflects **publicly purchasable** ticket types (filters out non-purchasable/hidden/invite-only unless unlocked).

### Admin organizers + drill-down (PRD §2.1.1, §24)
- Added **Admin → Users** listing and **Admin → User profile** drill-down (user’s events + inspection links).

### Offline hold extension (PRD §15.1.4)
- Added organizer orders action **Extend hold** for `pending_payment` cash/check orders.
- Extends `orders.expires_at` and updates related `venue_seats.held_until` for `held_offline` seats.

### Invite-only ticket unlock via access codes (PRD §11–12)
- Implemented organizer CRUD for **Access Codes** (create/edit/delete; ties to a ticket type).
- Implemented public **Access Code apply** endpoint and public UI input.
- Enforced unlock server-side in:
  - seat-map payload (`publishedPayloadForBuyers`)
  - checkout hold validation
  - virtual tickets list
- Added usage counting on completed orders (`times_used` increment).

### Guardrails: cancel/refund vs check-in (PRD §19–23)
- Prevent cancelling orders if any active line is already **checked in**.

### Module enablement in organizer nav (PRD §6–7)
- Organizer sidebar now **hides** modules that aren’t enabled for the event (instead of showing them as locked).

### Admin “view everything organizer can do”
- Added **admin impersonation** (admin → impersonate organizer → visible banner in organizer UI + “Return to admin”).

---

## Files added / modified

### Added
- `app/Models/AccessCode.php`
- `app/Http/Controllers/Organizer/AccessCodeController.php`
- `app/Http/Requests/Organizer/AccessCodeRequest.php`
- `resources/views/organizer/access-codes/index.blade.php`
- `resources/views/organizer/access-codes/create.blade.php`
- `resources/views/organizer/access-codes/edit.blade.php`
- `resources/views/organizer/access-codes/_form.blade.php`
- `app/Http/Controllers/PublicAccessCodeController.php`
- `app/Http/Controllers/ImpersonationController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/show.blade.php`

### Modified
- `app/Http/Controllers/Organizer/EventManagementController.php`
- `resources/views/organizer/events/index.blade.php`
- `resources/views/public/event.blade.php`
- `routes/web.php`
- `routes/admin.php`
- `app/Services/SeatPlannerLayoutService.php`
- `app/Http/Controllers/PublicSeatMapController.php`
- `app/Http/Controllers/PublicVirtualTicketsController.php`
- `app/Http/Controllers/CheckoutController.php`
- `app/Http/Controllers/Organizer/EventAttendeeController.php`
- `resources/views/organizer/events/attendees/orders.blade.php`
- `app/Http/Controllers/Organizer/EventRegistrationController.php`
- `resources/views/organizer/events/registration/discount-codes.blade.php`
- `resources/views/layouts/organizer.blade.php`
- `docs/updates/2026-04-20-event-prd-audit.md`

---

## Notes / assumptions
- Access codes are stored in session per event and unlock ticket types for that browser session.
- Access-code usage is counted once per completed order (paid/free/pending_payment) when an `access_code_id` is present.
- Admin impersonation logs the selected organizer into the **web** guard while keeping the **admin** guard session.

