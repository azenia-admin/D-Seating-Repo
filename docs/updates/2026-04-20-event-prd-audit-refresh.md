# Event Module PRD Audit (Refresh) — `Azenia_PRD_Detailed_Final.md`

**Audit date:** 2026-04-20  
**Scope:** Event module only (organizer event lifecycle + public attendee purchase + orders/check-in + seating).  
**Source of truth:** `Azenia_PRD_Detailed_Final.md`

---

## Executive conclusion

- **Does the Event module “work properly” end-to-end for the core MVP flow?** **YES** (create event → configure tickets + seating → publish → public purchase → pay → confirmation QR → organizer orders + check-in).
- **Is *everything* in the PRD fully done with no gaps?** **NO**. There are still **PARTIAL / FLOW ISSUE** items that need addressing (listed below with file evidence).

---

## Status legend
- **DONE**: Implemented and verified in code paths.
- **PARTIAL**: Implemented in some form but not fully per PRD acceptance criteria / UX.
- **MISSING**: Not found in current codebase for Event module scope.
- **FLOW ISSUE**: Present but flow differs materially from PRD intent or has a production-breaking behavior.

---

## 1) Organizer entry + event listing dashboard (PRD §4)

- **Organizer sees an events listing after login**: **DONE**
  - `app/Http/Controllers/Organizer/EventManagementController.php@index`
  - `resources/views/organizer/events/index.blade.php`
- **Defaults to active/upcoming events, chronological**: **DONE**
- **Past events accessible via tab**: **DONE**
- **Empty state with “Create Event Now”**: **DONE**

---

## 2) Event creation wizard (PRD §5)

- **Multi-step wizard (Step 1 modules → Step 2 fundraising tools → Step 3 details)**: **DONE**
  - `app/Http/Controllers/EventWizardController.php`
- **Conditional fundraising tool screen**: **DONE**
- **URL reserved at creation**: **DONE (core)** (slug reserved at create step)

- **FLOW ISSUE — Wizard failure uses `dd()` (production break)**: **FLOW ISSUE**
  - `app/Http/Controllers/EventWizardController.php` — `storeStep3()` catches `\Throwable` then `dd($e->getMessage())`.
  - This halts the request and breaks the flow rather than returning a normal validation/error state.

- **PARTIAL — “subdomain is the attendee entry point” is optional**: **PARTIAL**
  - Subdomain routing depends on `EVENT_PUBLIC_BASE_DOMAIN`; path routes still exist and are commonly used.
  - `routes/web.php` (public routes `/events/{slug}`, `/preview/{slug}` etc.)

---

## 3) Event overview dashboard + module gating + left navigation (PRD §6–7)

- **Event dashboard exists**: **DONE**
  - `resources/views/events/dashboard.blade.php`, related controller routes.
- **Module enablement hides disabled nav items**: **DONE (UI)**
  - `resources/views/layouts/organizer.blade.php` filters sidebar items by `$event->modules`.

- **PARTIAL — Module gating is inconsistent server-side**: **PARTIAL**
  - Strongly enforced for registration/attendees via middleware:
    - `routes/web.php` → `->middleware('event.module:registration')` for registration/attendees blocks.
  - Many other modules are explicitly “UI-only pages” without enforcement:
    - `routes/web.php` comments: Auction/Fund/Donations/Meetings/Engage/Settings sub-tabs.

---

## 4) Event Details + Design / Website builder (PRD §8–10)

- **Event details editable (core metadata)**: **DONE (core)** / **PARTIAL (screenshot parity flags)**
  - `app/Http/Controllers/Organizer/EventManagementController.php@edit/update`
- **Visible website tabs config**: **DONE**
  - `EventWebsite.visible_tabs` persisted via `saveVisibleTabs`
- **Public page shows price range**: **DONE**
  - `resources/views/public/event.blade.php`

- **PARTIAL — Website “module-driven tab visibility” not proven end-to-end**: **PARTIAL**
  - Tabs exist; automatic module → tabs mapping is not clearly enforced in public render.
  - Public render: `app/Http/Controllers/EventController.php@publicShow` → `resources/views/public/event.blade.php`

- **PARTIAL / NEEDS QA — Seat planner parity with referenced external tool**: **PARTIAL**
  - Draft/save/publish exists and seats sync to DB:
    - `app/Http/Controllers/EventSeatPlannerController.php`
    - `app/Services/SeatPlannerLayoutService.php`
  - PRD calls out parity with `seatingplansoftware.pages.dev`; this requires UX feature-by-feature QA to confirm.

- **FLOW ISSUE (possible PRD mismatch) — Published layouts become permanently locked**: **FLOW ISSUE / DISCUSS**
  - `SeatPlannerLayoutService::publishDraft()` sets `VenueLayout.is_locked = true`.
  - If organizers must iterate after publishing (common), this may contradict expected behavior.

---

## 5) Ticket types + discounts + invite-only (PRD §11–12)

- **Ticket types (price, qty, min/max, fees, visibility, sales window)**: **DONE**
- **Discount codes**: **DONE**
- **Invite-only unlock**: **DONE**
  - `app/Http/Controllers/PublicAccessCodeController.php`
  - Enforced during hold: `app/Http/Controllers/CheckoutController.php@hold`
  - Seat map payload filtering: `app/Services/SeatPlannerLayoutService.php@publishedPayloadForBuyers`

---

## 6) Attendee purchase flow (PRD §13–18)

- **3-step flow labels**: **DONE**
  - Step 1 review: `/checkout/{order}?step=1` (`CheckoutController@show`)
  - Step 2 routed: `/checkout/{order}/attendees` (`CheckoutController@attendees`)
  - Step 3 payment: `/checkout/{order}?step=3` (checkout view internal stepper)

- **Seat locking (10 min) + server-side enforcement**: **DONE**
  - `CheckoutController@hold`, `SeatHoldReleaseService`
- **Hold expiration behavior (seats removed; GA persists)**: **DONE**
  - `SeatHoldReleaseService`
- **Offline cash/check holds**: **DONE (core)**
  - `CheckoutController@complete` sets `pending_payment` + offline holds; offline expiry command exists.

- **PARTIAL — PRD “send-to-me vs send-to-guests” choice not implemented**: **PARTIAL**
  - `resources/views/public/attendee-details.blade.php` hardcodes `send_to_guests=1` and always collects per-attendee details.

- **PARTIAL — Per-event offline payment enablement not clearly enforced**: **PARTIAL**
  - Public offline availability appears globally gated in `config/seating.php` (`PUBLIC_OFFLINE_PAYMENTS_ENABLED`).
  - PRD intent suggests per-event payment configuration (organizer payment settings exist; public checkout enforcement needs QA).

---

## 7) Organizer orders + manual add + check-in (PRD §19–23)

- **Orders table + actions (core)**: **DONE**
  - `resources/views/organizer/events/attendees/orders.blade.php`
  - `app/Http/Controllers/Organizer/EventAttendeeController.php`
- **Manual add with seat assignment**: **DONE**
- **QR check-in, partial quantities, unpaid gating**: **DONE**
  - `app/Services/EventCheckInService.php`

- **PARTIAL — Phone-normalized search across buyer + attendee**: **PARTIAL**
  - Order search uses `like` on order_number/qr/name/email; phone normalization behavior needs implementation/verification:
    - `app/Http/Controllers/Organizer/EventAttendeeController.php@orders()`

---

## 8) Refunds / cancellations (PRD §23)

- **Refunds are line-item based with checked-in guardrails**: **DONE (core)**
  - `EventAttendeeController@refundOrder`

- **FLOW ISSUE — No admin override path for checked-in refund rule**: **FLOW ISSUE / PARTIAL**
  - `refundOrder()` blocks refund if any targeted line has `checked_in_at`, but there is no override mechanism exposed.

- **FLOW ISSUE — Refund inventory release not gated by “event has not started”**: **FLOW ISSUE / DISCUSS**
  - `refundOrder()` releases seats back to available even if event start time has passed (PRD mentions constraints).

---

## 9) Platform admin oversight (PRD §2.1.1, §24)

- **Admin can list users and event counts + drill into user events**: **DONE**
  - `routes/admin.php`, `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users/*`
- **Admin can see “everything organizer can do”**: **PARTIAL**
  - Achieved primarily via impersonation:
    - `Admin\UserController@impersonate`, `ImpersonationController@leave`
  - Direct admin-namespace operational drill-down beyond primitives is limited (support flow is “impersonate and use organizer UI”).

---

## Final answer: is everything in PRD done?

- **Core Event commerce + seating + operations loop:** **DONE**
- **Full PRD parity (strict):** **NOT fully** (see items marked **PARTIAL / FLOW ISSUE** above)

