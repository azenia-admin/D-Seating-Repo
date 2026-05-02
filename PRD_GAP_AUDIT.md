Azenia MVP PRD Gap Audit (against `Azenia_PRD_Detailed_Final.md`)

This file audits the current codebase against the MVP requirements in `Azenia_PRD_Detailed_Final.md` and lists **functionalities/modules that are missing or only partially implemented**.

## How this audit was performed

- **PRD source**: `Azenia_PRD_Detailed_Final.md`
- **Primary implementation surfaces reviewed**:
  - Routes: `routes/web.php`, `routes/admin.php`, `routes/console.php`
  - Core flows/services: `app/Http/Controllers/CheckoutController.php`, `app/Services/*` (seat hold, Stripe, publish readiness, check-in, audit logging)
  - Operations/actions: `app/Http/Controllers/Organizer/EventAttendeeController.php`
  - Console jobs: `app/Console/Commands/*`
  - Public event rendering: `app/Http/Controllers/EventController.php`, `resources/views/public/*`

## Summary: biggest PRD mismatches (highest risk)

- **Seat locking is not PRD-compliant (major)**: PRD requires server-enforced 10-minute holds; current implementation uses draft orders with `expires_at` but **does not mark seats as held during checkout**, allowing overlapping checkouts until payment completion and violating “real-time reserved seating engine” constraints.
- **PRD attendee checkout steps/required fields are not implemented as specified**: PRD requires a 3-step attendee flow and *requires phone/address fields*; current flow is mostly single-page checkout and **does not require buyer phone/address (and only conditionally requires attendee phone/address)**.
- **Stripe refunds are not implemented**: refund logic exists, but it’s **internal-only** and does not call Stripe to return funds.
- **Platform Admin oversight in PRD is not implemented**: admin area exists but is focused on templates/objects, not “view all users and drill into events”.

---

## 1) User Roles and Access Model (PRD Section 2)

### 1.1 Platform Admin oversight (PRD 2.1.1 + Section 24)

- **Status**: **Missing / Not implemented per PRD**
- **PRD requires**:
  - Admin can view all users, event counts per user, drill into a user’s events, and view the same operational data an organizer can (tickets, layouts, discount codes, orders).
- **What exists**:
  - Separate admin guard + dashboard and CRUD for catalog-like data: `routes/admin.php` + `app/Http/Controllers/Admin/*`.
  - Admin resources: ticket types / seat categories / venue objects / seat category templates.
- **Gap**:
  - No “admin users list”, “admin user profile”, “admin view organizer events”, or “admin view event operational data (orders/check-in/refunds)”.
- **Where to implement**:
  - Add Admin controllers/pages for `Users`, `Events`, and operational drill-down:
    - `app/Http/Controllers/Admin/UserController.php`, `Admin/EventController.php`
    - `resources/views/admin/users/*`, `resources/views/admin/events/*`
    - Routes in `routes/admin.php`

### 1.2 Invited team members (PRD 2.1 + 2.1.2)

- **Status**: **Partial**
- **What exists**:
  - Invitation acceptance flow: `EventTeamInvitationController`, related routes in `routes/web.php`.
  - Team member management routes in organizer area.
- **Gap**:
  - PRD expects invited team members to be permitted for orders/lookup/check-in; the permission model needs verification (policy/middleware) to ensure team members can access *only* operational pages and not owner-only actions like publish/billing/refunds (PRD notes future restrictions).
- **Where to verify/complete**:
  - `app/Policies/EventPolicy.php`, `app/Http/Controllers/Concerns/AuthorizesOrganizerEvent.php`, `app/Http/Middleware/RoleMiddleware.php`

---

## 2) Authentication and Entry Points (PRD Section 3)

- **Status**: **Mostly implemented**
- **What exists**:
  - Organizer auth routes via `routes/auth.php` (included from `routes/web.php`).
  - Admin auth via `routes/admin.php` (`Admin\Auth\LoginController`).
- **Potential gap**:
  - PRD requires forgot-password/reset-password; verify full reset flow in `routes/auth.php` and mail configuration (not fully audited here).

---

## 3) Organizer Event Dashboard Landing (PRD Section 4)

- **Status**: **Implemented**
- **What exists**:
  - Event listing with upcoming/past: `EventController@index` (paginates upcoming/past).

---

## 4) Event Creation Wizard (PRD Section 5)

### 4.1 Module selection must drive downstream behavior (PRD 5.1.1)

- **Status**: **Partial**
- **What exists**:
  - Wizard step 1 stores selected modules in session and persists `modules` on event creation: `EventWizardController`.
  - Fundraising tool step conditional skip is implemented.
- **Gap**:
  - PRD states module selections are “not decorative” and must drive dashboard modules and public tabs.
  - The repo contains many organizer sub-pages explicitly labeled **“UI-only pages”** in routes, indicating placeholders rather than module enablement logic.
- **Where to implement**:
  - Navigation rendering should be gated by `event.modules` (and `fundraising_tools`) in organizer layout/nav view(s).
  - Controllers should enforce module access (not just hide UI).

### 4.2 Subdomain URL reservation (PRD 5.1.3 + 5.1.4 + 1.4)

- **Status**: **Partial**
- **What exists**:
  - Optional subdomain routing is present: `routes/web.php` uses `EVENT_PUBLIC_BASE_DOMAIN` and `Route::domain('{slug}.{base}')`.
  - Slug uniqueness is enforced at event creation.
- **Gap**:
  - PRD requires subdomain “reserved immediately” and treated as primary attendee entry point.
  - Current implementation still uses path routes (`/events/{slug}`) as primary and does not include any domain/DNS provisioning story (not necessarily required in code, but PRD frames subdomain as the norm).
- **Where to implement**:
  - Decide canonical URL strategy; if subdomains are required, enforce/advertise them in UI and emails and ensure env/domain setup is documented.

---

## 5) Event Overview Dashboard (PRD Section 6)

- **Status**: **Partial**
- **What exists**:
  - Event dashboard shows summary metrics and publish readiness: `EventController@dashboard` + `EventPublishReadinessService`.
  - Preview routes exist: `/preview/{slug}`.
- **Gaps vs PRD**:
  - PRD expects quick actions like “Add Speakers / Add Sessions / Add Team Members” and feature status panel tied to module config; some may be placeholders, but full parity isn’t confirmed from controllers/services.

---

## 6) Event Dashboard Navigation Structure (PRD Section 7)

- **Status**: **Partial / Many placeholders**
- **What exists**:
  - Many organizer routes exist, but multiple are explicitly labeled “UI-only pages” in `routes/web.php`:
    - Auction, Fund, Donations, Engage, Meetings, Settings sub-tabs, etc.
- **Gap**:
  - PRD requires functional modules, not just navigation shells.
- **Recommendation**:
  - Treat these as “out of MVP scope” *or* implement minimal data models + CRUD per module if they are in-scope for MVP (PRD implies modules exist but MVP core focuses on registration/seating/orders/check-in).

---

## 7) Event Details Module (PRD Section 8)

- **Status**: **Partial**
- **What exists**:
  - `EventController@details` + `updateDetails` supports: name, starts/ends, timezone, location, private toggle.
- **Gaps vs PRD required fields**:
  - PRD calls for organizer field, event format/type, event logo upload, pre-event access start timing, “allow event hub after event ends” (if applicable).
  - Some of these may exist elsewhere (e.g., wizard captures format), but not clearly implemented in this module.

---

## 8) Event Design + Public Website Builder (PRD Section 9)

- **Status**: **Partial**
- **What exists**:
  - Organizer design pages and publish readiness includes “cover or carousel required”: `EventPublishReadinessService`.
  - Rich text tooling appears available (CKEditor view partials exist).
- **Gaps vs PRD**:
  - PRD expects: theme/template selection, configurable visible tabs (About/Agenda/Sponsors/Speakers/Exhibitors/Donate/Venue Map), and strong data sync from other modules.
  - Current code suggests some tabs/content exist, but full sync to sessions/sponsors/speakers/exhibitors is not demonstrated in reviewed controllers.

---

## 9) Venue Designer / Seat Planner (PRD Section 10)

- **Status**: **Partial (parity not proven)**
- **What exists**:
  - Seat design routes and publish: `EventSeatPlannerController` and `events/seat-design.blade.php`.
  - Seat category to ticket type mapping: `Organizer\SeatCategoryController` and `EventPublishReadinessService` enforces mapping readiness before publish.
- **Key PRD gaps to verify/complete**:
  - “Functional parity” with referenced external seat designer (drag-drop, zoom/pan, alignment tools, tables/group objects, destructive-change warnings, sold-seat preservation).
  - The data model supports `VenueSeat`, `VenueLayout`, and statuses, but parity behaviors are not fully validated in this audit.

---

## 10) Registration: Ticket Types (PRD Section 11)

- **Status**: **Mostly implemented**
- **What exists**:
  - CRUD: `Organizer\TicketTypeController`, routes under `event/{event}/ticket-types`.
  - Seat-enabled toggle is present in logic (`seat_enabled`).
  - Fees: `fee_percent` + `fee_type` (“absorb” vs “pass_through”) are used in checkout totals.
- **Gap to confirm**:
  - PRD insists reserved-seat ticket types cannot go live unless mapped to active seat inventory; publish readiness enforces category mapping, but ticket type publishability rules should be confirmed in ticket type UI and validation.

---

## 11) Registration: Discount Codes (PRD Section 12)

- **Status**: **Mostly implemented**
- **What exists**:
  - Organizer CRUD routes: `Organizer\DiscountCodeController`.
  - Public apply endpoint: `CheckoutController@applyDiscount`.
  - Ticket-specific vs order-wide scope implemented (`scope` + `applicable_ticket_type_ids`).
  - Usage limits tracked (`times_used` incremented upon paid/free transition).

---

## 12) Attendee-Facing Purchase Flow (PRD Sections 13–17)

### 12.1 Required 3-step attendee flow labels (PRD 13)

- **Status**: **Missing / Not implemented as specified**
- **PRD requires attendee-visible steps**:
  - “Tickets & Seats” → “Attendee Details” → “Checkout”
- **What exists**:
  - Seat selection happens on public seat map routes.
  - Checkout appears as a single page (`public.checkout`) that collects buyer info, optional attendee info, and payment.
- **Gap**:
  - No distinct multi-step UI/flow matching PRD labels; QA acceptance criteria for step labels and progression cannot be validated.

### 12.2 Required buyer/attendee fields (PRD 16.1.2–16.1.4)

- **Status**: **Missing / Not PRD-compliant**
- **PRD requires**:
  - Buyer: first/last/email **required**, plus **phone required**, **address required**.
  - Attendee: phone/address required; attendee email required when “send-to-guests”.
- **What exists**:
  - `CompleteCheckoutRequest` makes `phone` and address fields **nullable** for buyer.
  - Attendee phone/address/email are required only when `send_to_guests` is true.
- **Impact**:
  - Data completeness for operational check-in/search (PRD requires phone normalization search) is weakened.

### 12.3 Offline payments in attendee checkout (PRD 17.1.4)

- **Status**: **Partial**
- **What exists**:
  - Checkout supports `cash` and `check` when `seating.public_offline_payments_enabled` is true.
  - Offline orders become `pending_payment` with 48-hour expiry (`expires_at`) and seats set to `held_offline`.
- **Gap**:
  - PRD implies offline payment methods are configured by organizer “at event level”. There is an organizer payment settings page, but enforcement of per-event allowed methods needs verification.

---

## 13) Real-Time Seat Locking & Inventory Control (PRD Section 15)

### 13.1 Online seat locking must be server-side, 10 minutes, concurrency-safe (PRD 15.1.1–15.1.2)

- **Status**: **Missing / Major mismatch**
- **PRD requires**:
  - Seats held for **10 minutes**, enforced server-side.
  - Refresh must not reset/abuse timer.
  - Seats must show as unavailable while held.
- **What exists**:
  - `CheckoutController@hold` creates a `draft` order with `expires_at` and order lines.
  - **Seats are not updated to `held_online`** during this online hold (the code checks availability but does not “claim/hold” them).
  - `SeatHoldReleaseService` still contains legacy release logic for `held_online`, and docs note online holds are no longer used.
  - Hold duration defaults to **15 minutes** via `config('seating.online_hold_minutes', 15)`, not 10 minutes per PRD.
- **Impact**:
  - Multiple users can select the same seats in parallel until payment completion → violates PRD concurrency and “real-time reserved seating” requirements.
- **Where to implement**:
  - In `CheckoutController@hold`, after locking seat rows, set:
    - `venue_seats.status = held_online`
    - `venue_seats.held_until = now() + 10 minutes`
  - Ensure release logic reliably frees seats and expires draft orders.
  - Update `seating.online_hold_minutes` default to 10 to match PRD (or document intentional deviation).

### 13.2 Offline holds (48 hours) and expiration automation (PRD 15.1.3)

- **Status**: **Mostly implemented**
- **What exists**:
  - Offline pending orders set `expires_at` to 48 hours and seats to `held_offline`.
  - Scheduler exists: `routes/console.php` schedules:
    - `seats:release-expired-holds` (every minute)
    - `orders:expire-offline-holds` (every 10 minutes)
- **Gap**:
  - PRD also wants organizer/admin ability to “extend the hold by X hours/days”; this appears **missing** as a first-class action.

---

## 14) Orders Module (PRD Section 19)

- **Status**: **Partial**
- **What exists**:
  - Organizer orders pages and event orders pages.
  - Many operational actions exist in `EventAttendeeController`:
    - Update buyer/attendees
    - Change ticket type
    - Reassign seats
    - Mark/adjust payment
    - Cancel
    - Refund (internal)
- **Gaps vs PRD**:
  - “Send payment link” action is not clearly implemented.
  - “Extend hold” for pending offline orders is not clearly implemented.
  - “Due payment” column and balance due semantics exist partially (amount paid vs total), but UI parity to PRD screenshot table is not confirmed in this audit.

---

## 15) Manual Order Entry (PRD Section 20)

- **Status**: **Likely implemented**
- **What exists**:
  - Manual attendee/order entry routes (`attendees/add`) and store handler (`storeManual`) exist.
- **Gaps to verify**:
  - PRD requires seat selection during manual entry for reserved tickets; ensure UI and server validation enforce it.
  - PRD requires offline unpaid orders expire after 48 hours unless marked paid; scheduler/command supports this, but confirm manual orders follow the same status/expiry model.

---

## 16) Check-In Module (PRD Section 21)

- **Status**: **Mostly implemented**
- **What exists**:
  - Shared QR per order (`Order.qr_code`), and check-in by QR supports partial quantity:
    - `EventCheckInService@checkInByQrOrder` checks in (N) remaining lines and logs.
  - Fully-used QR message exists: “All attendees for this order are already checked in.”
  - Payment gate enforced: disallows check-in when payment due (unless event setting allows unpaid check-in).
- **Gap vs PRD**:
  - PRD states unpaid orders must not be allowed without admin override; current code supports an “allow unpaid check-in” event setting, which is a product decision mismatch unless PRD is updated.
  - Search-based check-in requirements (partial match + normalized phone + search across buyer/attendee) need verification in check-in controller/view logic (not fully audited here).

---

## 17) Order/Payment/Registration Status Models (PRD Section 22)

- **Status**: **Partial**
- **What exists**:
  - Order statuses used: `draft`, `pending_payment`, `paid`, `free`, `expired`, `cancelled`, `refunded`, `partially_refunded`.
  - Attendee registration statuses used: `registered`, `checked_in`, `pending_link`, `cancelled`, `refunded`.
- **Gap**:
  - PRD calls for explicit models and consistent visibility across screens; confirm UI surfaces these statuses everywhere (orders table, expanded details, check-in screen).

---

## 18) Refunds, Cancellations, Payment Adjustments (PRD Section 23)

### 18.1 Stripe refunds (PRD 23.1.1)

- **Status**: **Missing**
- **What exists**:
  - Internal refund record + line-item status updates + seat release + inventory decrement in `EventAttendeeController@refundOrder`.
- **Gap**:
  - No Stripe API call to issue the refund back to the original card payment.
  - No clear linkage from `Order` to Stripe payment identifiers sufficient for refunds (verify what is stored).
- **Where to implement**:
  - Persist Stripe payment identifiers on `orders` (payment_intent, charge id).
  - Add Stripe refund call (full/partial) and handle reconciliation (webhooks or synchronous confirmation for MVP).

### 18.2 Admin override for checked-in refunds (PRD 23.1.1)

- **Status**: **Missing**
- **What exists**:
  - Refund is blocked if any target line has `checked_in_at`.
- **Gap**:
  - PRD allows override by admin; no override flow exists.

---

## 19) Search + Audit Logs + Operational Traceability (PRD Section 25)

### 19.1 Audit logs

- **Status**: **Partial**
- **What exists**:
  - `AuditLogService` and `AuditLog` model exist.
  - Key order operations in `EventAttendeeController` write audit entries (buyer updates, attendee updates, seat reassignment, payment adjustments, ticket changes, refunds).
- **Gaps vs PRD**:
  - PRD expects audit coverage for order changes, seat changes, payment changes, and check-in actions.
  - Check-in actions are logged in `CheckinLog` (good), but audit coverage should be confirmed for:
    - Seat planner publish changes
    - Event publish/unpublish
    - Discount code edits/usage

### 19.2 Search requirements

- **Status**: **Partial / Unverified**
- **PRD requires**:
  - Partial matches, normalized phone, spans buyer + attendee.
- **Gap**:
  - Actual search implementation and phone normalization logic is not confirmed in this audit (requires reviewing check-in/search endpoints and query builders).

---

## 20) Publish validation + event URL rules (PRD Section 26)

- **Status**: **Partial**
- **What exists**:
  - Publish action exists (`EventController@publish`) with validation services.
  - Publish readiness checks exist: `EventPublishReadinessService` ensures hero configured, seat builder published/locked, capacity matches seats, categories mapped, mapped ticket types active.
- **Gaps vs PRD**:
  - PRD publish rules include “reserved-seat ticket types cannot go live unless mapped to active seat inventory.” Current readiness checks enforce category mapping; ensure seat-enabled ticket types are blocked unless there is published seat inventory mapped to that ticket type.

---

## Appendix: quick checklist of PRD items NOT done / partial

### Missing

- Online seat locking with server-side holds (10 minutes) that actually blocks other buyers.
- PRD-defined 3-step attendee flow with required step labels.
- Buyer phone + address required in attendee flow (and attendee phone/address required even when send-to-me).
- Stripe refunds (full/partial) + admin override for checked-in refunds.
- Platform Admin oversight (view all users/events, drill-down operational data).
- Organizer “extend offline hold” action and “send payment link” (if still in MVP scope).

### Partial

- Module selection driving downstream enablement (many modules appear as UI-only shells).
- Event details module parity (logo upload, organizer field, extra flags).
- Website builder parity (themes/templates + full tab sync).
- Search + phone normalization behavior for check-in/lookup (needs verification).

# Azenia MVP PRD Gap Audit (against `Azenia_PRD_Detailed_Final.md`)

This file audits the current codebase against the MVP requirements in `Azenia_PRD_Detailed_Final.md` and lists **functionalities/modules that are missing or only partially implemented**.

## How this audit was performed

- **PRD source**: `Azenia_PRD_Detailed_Final.md`
- **Primary implementation surfaces reviewed**:
  - Routes: `routes/web.php`, `routes/admin.php`, `routes/console.php`
  - Core flows/services: `app/Http/Controllers/CheckoutController.php`, `app/Services/*` (seat hold, Stripe, publish readiness, check-in, audit logging)
  - Operations/actions: `app/Http/Controllers/Organizer/EventAttendeeController.php`
  - Console jobs: `app/Console/Commands/*`
  - Public event rendering: `app/Http/Controllers/EventController.php`, `resources/views/public/*`

## Summary: biggest PRD mismatches (highest risk)

- **Seat locking is not PRD-compliant (major)**: PRD requires server-enforced 10-minute holds; current implementation uses draft orders with `expires_at` but **does not mark seats as held during checkout**, allowing overlapping checkouts until payment completion and violating “real-time reserved seating engine” constraints.
- **PRD attendee checkout steps/required fields are not implemented as specified**: PRD requires a 3-step attendee flow and *requires phone/address fields*; current flow is mostly single-page checkout and **does not require buyer phone/address (and only conditionally requires attendee phone/address)**.
- **Stripe refunds are not implemented**: refund logic exists, but it’s **internal-only** and does not call Stripe to return funds.
- **Platform Admin oversight in PRD is not implemented**: admin area exists but is focused on templates/objects, not “view all users and drill into events”.

---

## 1) User Roles and Access Model (PRD Section 2)

### 1.1 Platform Admin oversight (PRD 2.1.1 + Section 24)

- **Status**: **Missing / Not implemented per PRD**
- **PRD requires**:
  - Admin can view all users, event counts per user, drill into a user’s events, and view the same operational data an organizer can (tickets, layouts, discount codes, orders).
- **What exists**:
  - Separate admin guard + dashboard and CRUD for catalog-like data: `routes/admin.php` + `app/Http/Controllers/Admin/*`.
  - Admin resources: ticket types / seat categories / venue objects / seat category templates.
- **Gap**:
  - No “admin users list”, “admin user profile”, “admin view organizer events”, or “admin view event operational data (orders/check-in/refunds)”.
- **Where to implement**:
  - Add Admin controllers/pages for `Users`, `Events`, and operational drill-down:
    - `app/Http/Controllers/Admin/UserController.php`, `Admin/EventController.php`
    - `resources/views/admin/users/*`, `resources/views/admin/events/*`
    - Routes in `routes/admin.php`

### 1.2 Invited team members (PRD 2.1 + 2.1.2)

- **Status**: **Partial**
- **What exists**:
  - Invitation acceptance flow: `EventTeamInvitationController`, related routes in `routes/web.php`.
  - Team member management routes in organizer area.
- **Gap**:
  - PRD expects invited team members to be permitted for orders/lookup/check-in; the permission model needs verification (policy/middleware) to ensure team members can access *only* operational pages and not owner-only actions like publish/billing/refunds (PRD notes future restrictions).
- **Where to verify/complete**:
  - `app/Policies/EventPolicy.php`, `app/Http/Controllers/Concerns/AuthorizesOrganizerEvent.php`, `app/Http/Middleware/RoleMiddleware.php`

---

## 2) Authentication and Entry Points (PRD Section 3)

- **Status**: **Mostly implemented**
- **What exists**:
  - Organizer auth routes via `routes/auth.php` (included from `routes/web.php`).
  - Admin auth via `routes/admin.php` (`Admin\Auth\LoginController`).
- **Potential gap**:
  - PRD requires forgot-password/reset-password; verify full reset flow in `routes/auth.php` and mail configuration (not fully audited here).

---

## 3) Organizer Event Dashboard Landing (PRD Section 4)

- **Status**: **Implemented**
- **What exists**:
  - Event listing with upcoming/past: `EventController@index` (paginates upcoming/past).

---

## 4) Event Creation Wizard (PRD Section 5)

### 4.1 Module selection must drive downstream behavior (PRD 5.1.1)

- **Status**: **Partial**
- **What exists**:
  - Wizard step 1 stores selected modules in session and persists `modules` on event creation: `EventWizardController`.
  - Fundraising tool step conditional skip is implemented.
- **Gap**:
  - PRD states module selections are “not decorative” and must drive dashboard modules and public tabs.
  - The repo contains many organizer sub-pages explicitly labeled **“UI-only pages”** in routes, indicating placeholders rather than module enablement logic.
- **Where to implement**:
  - Navigation rendering should be gated by `event.modules` (and `fundraising_tools`) in organizer layout/nav view(s).
  - Controllers should enforce module access (not just hide UI).

### 4.2 Subdomain URL reservation (PRD 5.1.3 + 5.1.4 + 1.4)

- **Status**: **Partial**
- **What exists**:
  - Optional subdomain routing is present: `routes/web.php` uses `EVENT_PUBLIC_BASE_DOMAIN` and `Route::domain('{slug}.{base}')`.
  - Slug uniqueness is enforced at event creation.
- **Gap**:
  - PRD requires subdomain “reserved immediately” and treated as primary attendee entry point.
  - Current implementation still uses path routes (`/events/{slug}`) as primary and does not include any domain/DNS provisioning story (not necessarily required in code, but PRD frames subdomain as the norm).
- **Where to implement**:
  - Decide canonical URL strategy; if subdomains are required, enforce/advertise them in UI and emails and ensure env/domain setup is documented.

---

## 5) Event Overview Dashboard (PRD Section 6)

- **Status**: **Partial**
- **What exists**:
  - Event dashboard shows summary metrics and publish readiness: `EventController@dashboard` + `EventPublishReadinessService`.
  - Preview routes exist: `/preview/{slug}`.
- **Gaps vs PRD**:
  - PRD expects quick actions like “Add Speakers / Add Sessions / Add Team Members” and feature status panel tied to module config; some may be placeholders, but full parity isn’t confirmed from controllers/services.

---

## 6) Event Dashboard Navigation Structure (PRD Section 7)

- **Status**: **Partial / Many placeholders**
- **What exists**:
  - Many organizer routes exist, but multiple are explicitly labeled “UI-only pages” in `routes/web.php`:
    - Auction, Fund, Donations, Engage, Meetings, Settings sub-tabs, etc.
- **Gap**:
  - PRD requires functional modules, not just navigation shells.
- **Recommendation**:
  - Treat these as “out of MVP scope” *or* implement minimal data models + CRUD per module if they are in-scope for MVP (PRD implies modules exist but MVP core focuses on registration/seating/orders/check-in).

---

## 7) Event Details Module (PRD Section 8)

- **Status**: **Partial**
- **What exists**:
  - `EventController@details` + `updateDetails` supports: name, starts/ends, timezone, location, private toggle.
- **Gaps vs PRD required fields**:
  - PRD calls for organizer field, event format/type, event logo upload, pre-event access start timing, “allow event hub after event ends” (if applicable).
  - Some of these may exist elsewhere (e.g., wizard captures format), but not clearly implemented in this module.

---

## 8) Event Design + Public Website Builder (PRD Section 9)

- **Status**: **Partial**
- **What exists**:
  - Organizer design pages and publish readiness includes “cover or carousel required”: `EventPublishReadinessService`.
  - Rich text tooling appears available (CKEditor view partials exist).
- **Gaps vs PRD**:
  - PRD expects: theme/template selection, configurable visible tabs (About/Agenda/Sponsors/Speakers/Exhibitors/Donate/Venue Map), and strong data sync from other modules.
  - Current code suggests some tabs/content exist, but full sync to sessions/sponsors/speakers/exhibitors is not demonstrated in reviewed controllers.

---

## 9) Venue Designer / Seat Planner (PRD Section 10)

- **Status**: **Partial (parity not proven)**
- **What exists**:
  - Seat design routes and publish: `EventSeatPlannerController` and `events/seat-design.blade.php`.
  - Seat category to ticket type mapping: `Organizer\SeatCategoryController` and `EventPublishReadinessService` enforces mapping readiness before publish.
- **Key PRD gaps to verify/complete**:
  - “Functional parity” with referenced external seat designer (drag-drop, zoom/pan, alignment tools, tables/group objects, destructive-change warnings, sold-seat preservation).
  - The data model supports `VenueSeat`, `VenueLayout`, and statuses, but parity behaviors are not fully validated in this audit.

---

## 10) Registration: Ticket Types (PRD Section 11)

- **Status**: **Mostly implemented**
- **What exists**:
  - CRUD: `Organizer\TicketTypeController`, routes under `event/{event}/ticket-types`.
  - Seat-enabled toggle is present in logic (`seat_enabled`).
  - Fees: `fee_percent` + `fee_type` (“absorb” vs “pass_through”) are used in checkout totals.
- **Gap to confirm**:
  - PRD insists reserved-seat ticket types cannot go live unless mapped to active seat inventory; publish readiness enforces category mapping, but ticket type publishability rules should be confirmed in ticket type UI and validation.

---

## 11) Registration: Discount Codes (PRD Section 12)

- **Status**: **Mostly implemented**
- **What exists**:
  - Organizer CRUD routes: `Organizer\DiscountCodeController`.
  - Public apply endpoint: `CheckoutController@applyDiscount`.
  - Ticket-specific vs order-wide scope implemented (`scope` + `applicable_ticket_type_ids`).
  - Usage limits tracked (`times_used` incremented upon paid/free transition).

---

## 12) Attendee-Facing Purchase Flow (PRD Sections 13–17)

### 12.1 Required 3-step attendee flow labels (PRD 13)

- **Status**: **Missing / Not implemented as specified**
- **PRD requires attendee-visible steps**:
  - “Tickets & Seats” → “Attendee Details” → “Checkout”
- **What exists**:
  - Seat selection happens on public seat map routes.
  - Checkout appears as a single page (`public.checkout`) that collects buyer info, optional attendee info, and payment.
- **Gap**:
  - No distinct multi-step UI/flow matching PRD labels; QA acceptance criteria for step labels and progression cannot be validated.

### 12.2 Required buyer/attendee fields (PRD 16.1.2–16.1.4)

- **Status**: **Missing / Not PRD-compliant**
- **PRD requires**:
  - Buyer: first/last/email **required**, plus **phone required**, **address required**.
  - Attendee: phone/address required; attendee email required when “send-to-guests”.
- **What exists**:
  - `CompleteCheckoutRequest` makes `phone` and address fields **nullable** for buyer.
  - Attendee phone/address/email are required only when `send_to_guests` is true.
- **Impact**:
  - Data completeness for operational check-in/search (PRD requires phone normalization search) is weakened.

### 12.3 Offline payments in attendee checkout (PRD 17.1.4)

- **Status**: **Partial**
- **What exists**:
  - Checkout supports `cash` and `check` when `seating.public_offline_payments_enabled` is true.
  - Offline orders become `pending_payment` with 48-hour expiry (`expires_at`) and seats set to `held_offline`.
- **Gap**:
  - PRD implies offline payment methods are configured by organizer “at event level”. There is an organizer payment settings page, but enforcement of per-event allowed methods needs verification.

---

## 13) Real-Time Seat Locking & Inventory Control (PRD Section 15)

### 13.1 Online seat locking must be server-side, 10 minutes, concurrency-safe (PRD 15.1.1–15.1.2)

- **Status**: **Missing / Major mismatch**
- **PRD requires**:
  - Seats held for **10 minutes**, enforced server-side.
  - Refresh must not reset/abuse timer.
  - Seats must show as unavailable while held.
- **What exists**:
  - `CheckoutController@hold` creates a `draft` order with `expires_at` and order lines.
  - **Seats are not updated to `held_online`** during this online hold (the code checks availability but does not “claim/hold” them).
  - `SeatHoldReleaseService` still contains legacy release logic for `held_online`, and docs note online holds are no longer used.
  - Hold duration defaults to **15 minutes** via `config('seating.online_hold_minutes', 15)`, not 10 minutes per PRD.
- **Impact**:
  - Multiple users can select the same seats in parallel until payment completion → violates PRD concurrency and “real-time reserved seating” requirements.
- **Where to implement**:
  - In `CheckoutController@hold`, after locking seat rows, set:
    - `venue_seats.status = held_online`
    - `venue_seats.held_until = now() + 10 minutes`
  - Ensure release logic reliably frees seats and expires draft orders.
  - Update `seating.online_hold_minutes` default to 10 to match PRD (or document intentional deviation).

### 13.2 Offline holds (48 hours) and expiration automation (PRD 15.1.3)

- **Status**: **Mostly implemented**
- **What exists**:
  - Offline pending orders set `expires_at` to 48 hours and seats to `held_offline`.
  - Scheduler exists: `routes/console.php` schedules:
    - `seats:release-expired-holds` (every minute)
    - `orders:expire-offline-holds` (every 10 minutes)
- **Gap**:
  - PRD also wants organizer/admin ability to “extend the hold by X hours/days”; this appears **missing** as a first-class action.

---

## 14) Orders Module (PRD Section 19)

- **Status**: **Partial**
- **What exists**:
  - Organizer orders pages and event orders pages.
  - Many operational actions exist in `EventAttendeeController`:
    - Update buyer/attendees
    - Change ticket type
    - Reassign seats
    - Mark/adjust payment
    - Cancel
    - Refund (internal)
- **Gaps vs PRD**:
  - “Send payment link” action is not clearly implemented.
  - “Extend hold” for pending offline orders is not clearly implemented.
  - “Due payment” column and balance due semantics exist partially (amount paid vs total), but UI parity to PRD screenshot table is not confirmed in this audit.

---

## 15) Manual Order Entry (PRD Section 20)

- **Status**: **Likely implemented**
- **What exists**:
  - Manual attendee/order entry routes (`attendees/add`) and store handler (`storeManual`) exist.
- **Gaps to verify**:
  - PRD requires seat selection during manual entry for reserved tickets; ensure UI and server validation enforce it.
  - PRD requires offline unpaid orders expire after 48 hours unless marked paid; scheduler/command supports this, but confirm manual orders follow the same status/expiry model.

---

## 16) Check-In Module (PRD Section 21)

- **Status**: **Mostly implemented**
- **What exists**:
  - Shared QR per order (`Order.qr_code`), and check-in by QR supports partial quantity:
    - `EventCheckInService@checkInByQrOrder` checks in \(N\) remaining lines and logs.
  - Fully-used QR message exists: “All attendees for this order are already checked in.”
  - Payment gate enforced: disallows check-in when payment due (unless event setting allows unpaid check-in).
- **Gap vs PRD**:
  - PRD states unpaid orders must not be allowed without admin override; current code supports an “allow unpaid check-in” event setting, which is a product decision mismatch unless PRD is updated.
  - Search-based check-in requirements (partial match + normalized phone + search across buyer/attendee) need verification in check-in controller/view logic (not fully audited here).

---

## 17) Order/Payment/Registration Status Models (PRD Section 22)

- **Status**: **Partial**
- **What exists**:
  - Order statuses used: `draft`, `pending_payment`, `paid`, `free`, `expired`, `cancelled`, `refunded`, `partially_refunded`.
  - Attendee registration statuses used: `registered`, `checked_in`, `pending_link`, `cancelled`, `refunded`.
- **Gap**:
  - PRD calls for explicit models and consistent visibility across screens; confirm UI surfaces these statuses everywhere (orders table, expanded details, check-in screen).

---

## 18) Refunds, Cancellations, Payment Adjustments (PRD Section 23)

### 18.1 Stripe refunds (PRD 23.1.1)

- **Status**: **Missing**
- **What exists**:
  - Internal refund record + line-item status updates + seat release + inventory decrement in `EventAttendeeController@refundOrder`.
- **Gap**:
  - No Stripe API call to issue the refund back to the original card payment.
  - No linkage from `Order` to Stripe charge/payment intent sufficient for refunds (verify what is stored).
- **Where to implement**:
  - Persist Stripe payment identifiers on `orders` (payment_intent, charge id).
  - Add Stripe refund call (full/partial) and handle webhook reconciliation (or synchronous confirmation for MVP).

### 18.2 Admin override for checked-in refunds (PRD 23.1.1)

- **Status**: **Missing**
- **What exists**:
  - Refund is blocked if any target line has `checked_in_at`.
- **Gap**:
  - PRD allows override by admin; no override flow exists.

---

## 19) Search + Audit Logs + Operational Traceability (PRD Section 25)

### 19.1 Audit logs

- **Status**: **Partial**
- **What exists**:
  - `AuditLogService` and `AuditLog` model exist.
  - Key order operations in `EventAttendeeController` write audit entries (buyer updates, attendee updates, seat reassignment, payment adjustments, ticket changes, refunds).
- **Gaps vs PRD**:
  - PRD expects audit coverage for *order changes, seat changes, payment changes, check-in actions*.
  - Check-in actions are logged in `CheckinLog` (good), but confirm audit coverage exists for:
    - Seat planner publish changes
    - Event publish/unpublish
    - Discount code edits/usage (usage is tracked, but audit log coverage is unclear)

### 19.2 Search requirements

- **Status**: **Partial / Unverified**
- **PRD requires**:
  - Partial matches, normalized phone, spans buyer + attendee.
- **What exists**:
  - Data model includes buyer/attendee phone fields; check-in uses orders/lines.
- **Gap**:
  - Actual search implementation and phone normalization logic is not confirmed in this audit (requires reviewing check-in/search endpoints and query builders).

---

## 20) Publish validation + event URL rules (PRD Section 26)

- **Status**: **Partial**
- **What exists**:
  - Publish action exists (`EventController@publish`) with validation services.
  - Publish readiness checks exist: `EventPublishReadinessService` ensures hero configured, seat builder published/locked, capacity matches seats, categories mapped, mapped ticket types active.
- **Gaps vs PRD**:
  - PRD publish rules include “reserved-seat ticket types cannot go live unless mapped to active seat inventory.” The current readiness checks enforce category mapping; ensure ticket type seat-enabled mapping is enforced robustly (especially for GA-only events vs seat-map events).

---

## Appendix: quick checklist of PRD items NOT done / partial

- **Missing**
  - Online seat locking with server-side holds (10 minutes) that actually blocks other buyers.
  - PRD-defined 3-step attendee flow with required step labels.
  - Buyer phone + address required in attendee flow (and attendee phone/address required even when send-to-me).
  - Stripe refunds (full/partial) + admin override for checked-in refunds.
  - Platform Admin oversight (view all users/events, drill-down operational data).
  - Organizer “extend offline hold” action and “send payment link” (if still in MVP scope).

- **Partial**
  - Module selection driving downstream enablement (many modules appear as UI-only shells).
  - Event details module parity (logo upload, organizer field, extra flags).
  - Website builder parity (themes/templates + full tab sync).
  - Search + phone normalization behavior for check-in/lookup (needs verification).

