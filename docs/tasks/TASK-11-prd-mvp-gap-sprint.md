# TASK-11 — PRD MVP Gap Sprint (Prioritized)

Source of truth: `Azenia_PRD_Detailed_Final.md` (MVP Final).

This task file is a living checklist. Items are marked complete when shipped to the codebase.

---

## P0 — Must ship for PRD MVP

- [x] **PRD 16 — Attendee Details delivery mode**
  - Implement **Send to me** vs **Send to guests** selection on Attendee Details step.
  - Persist selection to `orders.send_to_guests` and `orders.draft_checkout_payload`.
  - **Key files**: `app/Http/Controllers/CheckoutController.php`, `app/Http/Requests/StoreCheckoutAttendeeDetailsRequest.php`, `resources/views/public/attendee-details.blade.php`, `app/Models/Order.php`

- [x] **PRD 18 — Email recipients & QR distribution**
  - Buyer always receives confirmation email with QR.
  - Attendees also receive email with the **same** order-level QR code **when attendee emails are provided**.
  - **Key files**: `app/Http/Controllers/CheckoutController.php`, `app/Mail/OrderConfirmed.php`, `resources/views/emails/order-confirmed.blade.php`

- [x] **PRD 9.1.2 — Public Speakers tab uses Speakers module data**
  - Populate public speakers section from `speakers` table for the event.
  - Respect visibility/tab settings in event website builder where applicable.
  - **Key files**: `resources/views/public/event.blade.php`, `app/Http/Controllers/PublicEventController.php` (or `EventController@publicShow`), `app/Models/Speaker.php`

- [x] **PRD 9.1.2 — Public Agenda tab uses Sessions module data**
  - Populate public agenda/sessions from `sessions` table (ordered by starts_at, sort_order).
  - **Key files**: `resources/views/public/event.blade.php`, controller that renders public event, `app/Models/Session.php`

---

## P1 — Core operations completeness

- [x] **PRD 5/8 — Module enablement drives UI**
  - Wizard module selections should enable/disable dashboard shortcuts, left nav modules, and public tabs.
  - **Key files**: `resources/views/events/wizard/*`, `resources/views/events/dashboard.blade.php`, `resources/views/layouts/organizer.blade.php`, `app/Models/EventSetting.php`

- [x] **PRD 19/23 — Orders action menu completeness**
  - Verify and complete: cancel unpaid orders, payment adjustments, ticket-type change recalculation, seat reassignment constraints, refund rules (block if checked-in).
  - **Key files**: `resources/views/organizer/events/attendees/orders.blade.php`, organizer attendee/order controllers, `app/Services/*`

- [x] **PRD 21 — Check-in UX + edge cases**
  - QR scan supports **partial check-in quantity selection** and shows “already checked in” when fully used.
  - Search supports partial matches + normalized phone across buyer and attendee.
  - **Key files**: `app/Services/EventCheckInService.php`, `app/Http/Controllers/Organizer/EventAttendeeController.php`, `resources/views/organizer/events/attendees/checkin.blade.php`

- [x] **PRD 25 — Audit logs for key operations**
  - Add audit log entries for: seat reassignment, ticket changes, payment adjustments, status changes, attendee edits, check-ins.
  - **Key files**: `app/Models/AuditLog.php`, relevant services/controllers

---

## P2 — Admin/support completeness and polish

- [x] **PRD 24 — Admin oversight expansion**
  - Ensure admin can inspect all core event setup and operational data.
  - **Key files**: `routes/admin.php`, `app/Http/Controllers/Admin/*`, `resources/views/admin/*`

- [x] **PRD 7 — UI-only modules handling**
  - Analytics/Meetings/Sponsors placeholders: either implement minimum viable behavior or hide them behind module flags until ready.
  - **Key files**: `resources/views/layouts/organizer.blade.php`, `app/Http/Controllers/Organizer/AnalyticsController.php`, `app/Http/Controllers/Organizer/EventMeetingController.php`, `app/Http/Controllers/Organizer/EventSponsorController.php`

