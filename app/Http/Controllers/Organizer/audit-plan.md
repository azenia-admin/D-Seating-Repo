# Azenia Seating & Event Platform — Cursor Audit Plan

**Stack:** Laravel · Blade · jQuery · JavaScript  
**Source:** PRD MVP Final (Engineering & QA Build Specification)  
**Total Checks:** 163 across 6 modules + global cross-cutting  

---

## How to Use This File

- Work through each `[ ]` checkbox one by one
- Open every file listed in **Files to Check** before marking pass/fail
- `CRITICAL` = must pass before launch. Do not skip.
- `HIGH` = should pass for MVP quality
- Add inline notes after each checkbox using `<!-- note -->`

**Result markers:**
- `[x]` = PASS
- `[!]` = FAIL — needs fix
- `[~]` = PARTIAL — works but incomplete

---

## Global Cross-Cutting Checks

> These apply to ALL modules. Verify once globally before diving into modules.

| Priority | Check | How to Verify |
|----------|-------|---------------|
| CRITICAL | Auth middleware on all organizer routes | `routes/web.php` — every organizer route group must have `middleware(['auth'])`. Test: access URL while logged out → must redirect to login. |
| CRITICAL | Attendee cannot access any organizer dashboard route | Test: access `/events/{id}/dashboard` as guest or attendee session → expect 403 or redirect. |
| CRITICAL | Organizer can only access their own events (not other organizers' events) | `EventPolicy.php` — `view/update/delete` must check `$user->id === $event->organizer_id` or equivalent. |
| CRITICAL | All state-changing AJAX requests include CSRF token | Search all `.js` files for `$.ajax(` and `fetch(` — verify `X-CSRF-TOKEN` header is sent. Check `meta[name=csrf-token]` in `layouts/*.blade.php`. |
| CRITICAL | All FormRequests present for every POST/PUT endpoint | Every controller `store/update` method must type-hint a `FormRequest`. No naked `$request->validate()` inside controllers. |
| HIGH | Platform Admin can access all users and all events | `AdminController.php` — verify admin guard/role check applied. Admin can drill into any user's events. |
| HIGH | Frontend validation (jQuery) fires on `blur` and `submit` for all forms | Open DevTools → submit empty forms → inline errors must appear before AJAX fires. |
| HIGH | Frontend and backend validation rules are synchronized | Compare each `FormRequest::rules()` array against the corresponding `.js` validation config manually. Same required fields, same formats. |
| HIGH | All AJAX `.fail()` / `catch` handlers show user-facing error messages | Search all `.js` files — every `.ajax()` must have a `.fail()` handler. No silent failures. |
| HIGH | Session persists across page refresh | Login → refresh multiple times → must stay authenticated. |
| HIGH | Forgot password / reset password flow works end-to-end | Test full reset with valid token and expired/invalid token. |
| HIGH | Core attendee purchase flow responsive at 375px viewport | DevTools → iPhone SE → run through full checkout Steps 1–3. |

---

- [ ] **[CRITICAL]** Auth middleware on all organizer routes  
- [ ] **[CRITICAL]** Attendee cannot access organizer dashboard routes  
- [ ] **[CRITICAL]** Organizer policy — own events only  
- [ ] **[CRITICAL]** CSRF token on all AJAX calls  
- [ ] **[CRITICAL]** FormRequests present for all POST/PUT endpoints  
- [ ] **[HIGH]** Platform Admin access  
- [ ] **[HIGH]** Frontend validation fires on blur/submit  
- [ ] **[HIGH]** Frontend ↔ backend validation rules in sync  
- [ ] **[HIGH]** All AJAX error handlers present  
- [ ] **[HIGH]** Session persistence  
- [ ] **[HIGH]** Forgot/reset password flow  
- [ ] **[HIGH]** Mobile responsiveness at 375px  

---

---

## MODULE 1 — Events: Dashboard & Creation Wizard

> PRD §§4, 5  
> Covers: organizer event listing dashboard, event creation multi-step wizard, slug/subdomain reservation, module selection persistence.

---

### 1.1 Event Listing Dashboard

- [ ] **[CRITICAL]** Active/upcoming events displayed immediately on organizer login  
  **Files:** `EventController.php` (index method), `resources/views/events/index.blade.php`  
  **Check:** Query must filter `is_active = true` or `start_date >= now()`. Default sort is `start_date ASC`.

- [ ] **[HIGH]** Events sorted chronologically (ASC by `start_date`)  
  **Files:** `EventController.php` — `orderBy('start_date', 'asc')` must be present.

- [ ] **[HIGH]** Empty state shows "Create Event" CTA when organizer has no events  
  **Files:** `resources/views/events/index.blade.php` — `@if($events->isEmpty())` block with CTA button.

- [ ] **[HIGH]** Past events accessible via separate tab/filter  
  **Files:** `EventController.php` (past filter), `index.blade.php` (tab/filter UI), `events.js` (tab switch logic)

- [ ] **[HIGH]** Invited team members only see their assigned events  
  **Files:** `EventController.php` — check policy/scope applied for team member role, not just organizer.

---

### 1.2 Event Creation Wizard — Step 1: Module Selection

- [ ] **[CRITICAL]** Step 1 renders all module options: Registration, Fundraising, Expo, Sessions, Networking, Main Stage Sessions  
  **Files:** `EventWizardController.php`, `resources/views/events/wizard.blade.php`  
  **Check:** All 6 options visible as selectable elements.

- [ ] **[CRITICAL]** Selecting "Fundraising" triggers conditional Step 2 screen  
  **Files:** `wizard.js` — jQuery/JS conditional show/hide logic. `EventWizardController.php` — server-side step routing.  
  **Check:** Step 2 only appears when Fundraising is selected. Not visible otherwise.

- [ ] **[HIGH]** Fundraising step NOT shown when Fundraising was NOT selected  
  **Files:** `wizard.js`, backend step validation — confirm step 2 is skipped cleanly.

---

### 1.3 Event Creation Wizard — Step 2: Fundraising Tools (Conditional)

- [ ] **[HIGH]** Fundraising tool selection screen shows: Donation Page, Auction, Fund a Need, Raffle, Text to Give, Select All  
  **Files:** `wizard.blade.php` (conditional step 2 block)

- [ ] **[HIGH]** Fundraising tool selections persist to event configuration after wizard completion  
  **Files:** `EventWizardController.php` (store method), `event_fundraising_tools` column or related table

---

### 1.4 Event Creation Wizard — Step 3: Event Details

- [ ] **[CRITICAL]** Required fields present and validated: event name, URL slug, start datetime, end datetime, timezone, location  
  **Files:** `wizard.blade.php`, `wizard.js` (frontend validation), `EventWizardRequest.php` (backend rules)

- [ ] **[CRITICAL]** Event URL auto-generated from name in subdomain format (`event-name.azeniaseating.com`)  
  **Files:** `wizard.js` (slug generator on name input), `EventWizardController.php` (slug format enforcement)  
  **Check:** Spaces replaced with hyphens, lowercase only.

- [ ] **[CRITICAL]** Slug is globally unique — duplicate slug returns validation error  
  **Files:** `EventWizardRequest.php` — must have `Rule::unique('events', 'slug')`.

- [ ] **[HIGH]** Slug is lowercase and hyphen-separated, no spaces  
  **Files:** `wizard.js` (frontend sanitizer), `EventWizardRequest.php` (regex rule e.g. `regex:/^[a-z0-9\-]+$/`)

---

### 1.5 Wizard Completion & Post-Creation

- [ ] **[CRITICAL]** Event record created and subdomain reserved at Step 3 completion  
  **Files:** `EventWizardController.php` (store method) — event row inserted with slug.

- [ ] **[HIGH]** Selected modules persist in DB after wizard completion  
  **Files:** `event_modules` table or JSON column, `EventWizardController.php` (module sync on store)

- [ ] **[HIGH]** Organizer redirected to new event dashboard after creation  
  **Files:** `EventWizardController.php` — `return redirect()->route('events.dashboard', $event->id)`

- [ ] **[CRITICAL]** Wizard cannot submit if required fields empty — backend validation enforced  
  **Files:** `EventWizardRequest.php` — `rules()` method covers all required fields.

- [ ] **[HIGH]** Frontend and backend validation rules synchronized for wizard  
  **Files:** Compare `wizard.js` validation rules vs `EventWizardRequest.php::rules()` — same required fields.

---

---

## MODULE 2 — Overview Dashboard

> PRD §§6, 7, 26  
> Covers: event overview display, publish/preview actions, publish validation, persistent left navigation, module-based nav visibility.

---

### 2.1 Overview Dashboard UI

- [ ] **[HIGH]** Event name and logo/image displayed in overview header  
  **Files:** `resources/views/events/overview.blade.php`

- [ ] **[HIGH]** Date/time summary, location, event format displayed  
  **Files:** `EventController.php` (show method — loads all fields), `overview.blade.php`

- [ ] **[CRITICAL]** Publish button visible with correct enabled/disabled state  
  **Files:** `overview.blade.php`, `publish.js`

- [ ] **[HIGH]** Registration summary shows: ticket count, tickets sold, attendees, add-ons  
  **Files:** `EventController.php` (aggregate queries for these metrics), `overview.blade.php`

- [ ] **[HIGH]** Feature availability/status panel reflects enabled modules correctly  
  **Files:** `overview.blade.php`, `event_modules` relation on Event model

- [ ] **[HIGH]** Quick action shortcuts present: Create Tickets, Customize Landing Page, Add Session, Add Speakers, Add Team Members  
  **Files:** `overview.blade.php` — these links must point to correct routes.

---

### 2.2 Preview & Publish

- [ ] **[CRITICAL]** Preview Event Site button always visible — even when event is unpublished  
  **Files:** `overview.blade.php` — must NOT be conditionally hidden behind `is_published`.

- [ ] **[CRITICAL]** Preview routes to event URL in draft/preview mode without triggering publish validation  
  **Files:** `routes/web.php` (preview route), `PublicEventController.php` (preview mode bypass)  
  **Check:** Preview MUST work even if publish validation would fail.

- [ ] **[HIGH]** Preview and Publish are distinct actions (separate buttons, separate routes, separate logic)  
  **Files:** `overview.blade.php` (two separate buttons), `routes/web.php` (two separate routes)

- [ ] **[CRITICAL]** Publish button blocked if: no valid ticket types exist  
  **Files:** `EventPublishController.php` or `PublishValidationService.php`

- [ ] **[CRITICAL]** Publish blocked if: reserved-seat ticket types have no seat mapping in venue designer  
  **Files:** `PublishValidationService.php` — check `seat_ticket_type_map` has entries for all seat-enabled tickets.

- [ ] **[CRITICAL]** Publish blocked if: required event details are missing  
  **Files:** `PublishValidationService.php` — check name, dates, location non-null.

- [ ] **[HIGH]** Error messages shown to organizer when publish fails  
  **Files:** `publish.js` (AJAX `.fail()` handler renders error list)

- [ ] **[HIGH]** Successful publish makes event URL publicly accessible  
  **Files:** `EventPublishController.php` — sets `is_published = true`. `PublicEventController.php` checks this flag.

---

### 2.3 Left Navigation

- [ ] **[HIGH]** Persistent left nav accessible inside all event dashboard pages  
  **Files:** `resources/views/layouts/event-dashboard.blade.php`

- [ ] **[HIGH]** Active nav section visually highlighted  
  **Files:** `event-nav.blade.php` or layout, `app.js` / nav JS (active class set based on current route)

- [ ] **[HIGH]** Module-dependent nav items shown/hidden based on event wizard selections  
  **Files:** `event-nav.blade.php` — `@if($event->hasModule('fundraising'))` style conditions.

---

---

## MODULE 3 — Event Details

> PRD §8  
> Covers: all editable event metadata fields, feature card sync, private event flag, save/propagation to public page.

---

### 3.1 Editable Fields

- [ ] **[HIGH]** Event Name editable and saves to DB  
  **Files:** `EventDetailsController.php` (update method), `resources/views/events/details.blade.php`

- [ ] **[MEDIUM]** Organizer field editable  
  **Files:** `EventDetailsController.php`

- [ ] **[CRITICAL]** Start/End date & time editable with timezone selector — all save correctly  
  **Files:** `events/details.blade.php` (datetime picker), `event-details.js`, `EventDetailsRequest.php` (date validation rules)  
  **Check:** Timezone is stored with the event and used in all date comparisons.

- [ ] **[MEDIUM]** Event Format and Event Type fields editable  
  **Files:** `EventDetailsController.php`

- [ ] **[MEDIUM]** Location field editable  
  **Files:** `events/details.blade.php`

- [ ] **[HIGH]** Event Logo image upload works and saves to storage  
  **Files:** `EventDetailsController.php` (file upload handling), `config/filesystems.php` (storage disk config)  
  **Check:** `Storage::put()` or `$request->file('logo')->store()` present. Old file cleaned up on replacement.

- [ ] **[HIGH]** Changes to Event Details propagate to public event page after save  
  **Files:** `PublicEventController.php` — verify it reads directly from DB (no stale cache serving old data).

---

### 3.2 Feature Cards

- [ ] **[HIGH]** Feature cards (Main Stage, Sessions, Networking, Expo etc.) visible and in sync with wizard selections  
  **Files:** `events/details.blade.php`, `event_modules` relation on Event model

- [ ] **[MEDIUM]** Feature card state stays in sync with module dependency (can't enable a module not selected in wizard)  
  **Files:** `EventDetailsController.php` (module sync/validation logic)

---

### 3.3 Flags & Additional Fields

- [ ] **[HIGH]** Private Event toggle present — when ON, event URL is unlisted/unsearchable  
  **Files:** `EventDetailsController.php` (saves `is_private` flag), `PublicEventController.php` (blocks public access when `is_private = true`)

- [ ] **[MEDIUM]** Pre-event access timing field present and saves  
  **Files:** `EventDetailsController.php`, `events/details.blade.php`

---

### 3.4 Validation & Auth

- [ ] **[CRITICAL]** Cannot save Event Details without required fields — backend validation enforced  
  **Files:** `EventDetailsRequest.php` — `rules()` covers name, start_date, end_date, timezone, location.

- [ ] **[HIGH]** Frontend validation fires on blur/submit in sync with backend rules  
  **Files:** `event-details.js` (jQuery validate) — rules match `EventDetailsRequest.php`.

- [ ] **[CRITICAL]** Only the event's organizer can edit Event Details (policy check)  
  **Files:** `EventPolicy.php` (update method) — `$user->id === $event->organizer_id`.

---

---

## MODULE 4 — Event Design + Venue Designer

> PRD §§9, 10  
> Covers: website builder, rich text About content, tab configuration, data sync from other modules, all 6 public registration states, venue designer functional parity, seat-to-ticket mapping, draft/publish seat layout behavior.

---

### 4.1 Website Builder

- [ ] **[HIGH]** Rich text editor present for About/Description content  
  **Files:** `resources/views/events/design.blade.php` — TinyMCE / Quill / CKEditor initialized.

- [ ] **[CRITICAL]** About tab content saves to DB and renders correctly on public event page  
  **Files:** `EventDesignController.php` (saves `about_content`), public event view reads same field.

- [ ] **[HIGH]** Event hero/header image upload and replacement works  
  **Files:** `EventDesignController.php` (file upload), storage

- [ ] **[HIGH]** Visible tabs configurable: About, Agenda, Sponsors, Speakers, Exhibitors, Donate, Venue Map  
  **Files:** `events/design.blade.php` (tab toggle UI), `event_tab_config` column or related table, `EventDesignController.php`

- [ ] **[MEDIUM]** Live preview area updates as organizer edits  
  **Files:** `event-design.js` — AJAX preview reload or DOM render on change.

---

### 4.2 Data Synchronization (Public Site Tabs)

- [ ] **[HIGH]** Agenda tab on public site pulls from sessions/agenda module data  
  **Files:** `PublicEventController.php` — `$event->load('sessions')` present.

- [ ] **[HIGH]** Sponsors tab pulls from sponsor module data  
  **Files:** `PublicEventController.php` — `$event->load('sponsors')` present.

- [ ] **[HIGH]** Speakers tab pulls from speakers data  
  **Files:** `PublicEventController.php` — `$event->load('speakers')` present.

- [ ] **[MEDIUM]** Exhibitors tab pulls from expo data (only if Expo module enabled)  
  **Files:** `PublicEventController.php` — check `$event->hasModule('expo')` before loading exhibitors.

---

### 4.3 Public Contact Display

- [ ] **[HIGH]** Organizer name and support email visible on public event page  
  **Files:** `resources/views/public/event.blade.php` — organizer name and email rendered.

---

### 4.4 Public Registration States (All 6 Must Be Tested)

- [ ] **[CRITICAL]** UNPUBLISHED: event page not publicly accessible — returns 404 or redirect  
  **Files:** `PublicEventController.php` — `if (!$event->is_published) abort(404)` or redirect.

- [ ] **[CRITICAL]** PUBLISHED — REG OPENS LATER: page accessible, Register button disabled, opens-at message shown  
  **Files:** `PublicEventController.php` (ticket `sales_start_date` comparison), `public/event.blade.php` (disabled button + message)

- [ ] **[CRITICAL]** PUBLISHED — REG OPEN: Register button enabled when ≥1 public purchasable ticket type available  
  **Files:** `PublicEventController.php` — ticket availability check: `sales_start_date <= now() && sales_end_date >= now() && remaining_qty > 0`

- [ ] **[CRITICAL]** PUBLISHED — SOLD OUT: Register button disabled when no purchasable ticket types remain  
  **Files:** `PublicEventController.php` — all ticket types at `quantity_sold >= total_quantity`, button disabled.

- [ ] **[HIGH]** PUBLISHED — REG CLOSED: Register button disabled with "registration closed" message  
  **Files:** `PublicEventController.php` — `sales_end_date < now()` state.

- [ ] **[HIGH]** PUBLISHED — EVENT ENDED: Register button disabled with "event has ended" message  
  **Files:** `PublicEventController.php` — `$event->end_date < now()` state.

- [ ] **[HIGH]** Public page shows price range (min–max), not only lowest price  
  **Files:** `PublicEventController.php` — `$event->tickets()->min('price')` and `->max('price')` both passed to view.

---

### 4.5 Venue Designer

- [ ] **[CRITICAL]** Venue designer opens from Event Design / Setup Tickets area  
  **Files:** `routes/web.php` (designer route), `events/design.blade.php` (link to designer)

- [ ] **[CRITICAL]** Designer supports: create sections, rows, seats  
  **Files:** `venue-designer.js` (or Vue/React component) — section/row/seat creation UI present.

- [ ] **[CRITICAL]** Designer supports: drag-and-drop placement, zoom, pan  
  **Files:** `venue-designer.js` — canvas library (Fabric.js / Konva / custom) with drag, zoom, pan handlers.

- [ ] **[HIGH]** Alignment, selection, movement, section mapping functionally equivalent to `seatingplansoftware.pages.dev`  
  **Files:** `venue-designer.js` — cross-reference with source designer for parity.

- [ ] **[CRITICAL]** Seats/sections can be assigned to specific ticket types  
  **Files:** `seat_ticket_type_map` table, `VenueDesignerController.php` (save mapping endpoint)  
  **Check:** Each seat or section has `ticket_type_id` FK. Many-to-one allowed.

- [ ] **[CRITICAL]** Layout changes stay in draft until organizer explicitly saves/publishes  
  **Files:** `venue_layouts` table — `is_published` flag. `VenueDesignerController.php` — separate save-draft vs publish endpoints.

- [ ] **[CRITICAL]** Warning shown when destructive layout change attempted after tickets are on sale  
  **Files:** `VenueDesignerController.php` — before applying layout change, check `orders` table for any sold seats in affected area.

- [ ] **[CRITICAL]** Sold seat assignments NOT broken by layout changes  
  **Files:** `VenueDesignerController.php` — seats with `status = sold` must be excluded from destructive operations. Check: `seats` table rows with active orders cannot be deleted.

---

---

## MODULE 5 — Registration

> PRD §§11, 12  
> Covers: ticket type creation (GA + reserved), seat selection toggle, pricing rules, publish gate, fee configuration, discount codes.

---

### 5.1 Ticket Types — Core

- [ ] **[CRITICAL]** Ticket type creation form accessible from Registration module  
  **Files:** `TicketTypeController.php`, `resources/views/registration/tickets.blade.php`

- [ ] **[CRITICAL]** Required fields present and validated: ticket name, price, total quantity, sales start/end datetime  
  **Files:** `TicketTypeRequest.php` (rules), `ticket-form.js` (jQuery frontend validation)

- [ ] **[CRITICAL]** Enable Seat Selection toggle present per ticket type and saved to DB  
  **Files:** `ticket_types.enable_seat_selection` column (boolean), `TicketTypeController.php` (store/update saves it)

- [ ] **[CRITICAL]** Seat-enabled ticket triggers seat map interaction in attendee checkout  
  **Files:** `checkout.js` — conditional seat map render based on ticket type's `enable_seat_selection`.

- [ ] **[CRITICAL]** GA ticket (seat selection OFF) uses quantity-based inventory only — no seat map shown  
  **Files:** `TicketInventoryService.php`, `checkout.blade.php` (no seat map rendered for GA tickets)

- [ ] **[CRITICAL]** Reserved-seat ticket type CANNOT be published/made live without seat mapping in venue designer  
  **Files:** `PublishValidationService.php` — check `seat_ticket_type_map` has entries for this ticket type before allowing publish.

- [ ] **[HIGH]** Ticket price is at ticket-type level only — no per-seat price field in UI  
  **Files:** `ticket-form.blade.php` — verify NO per-seat price input field exists.

- [ ] **[HIGH]** Single event supports both GA and reserved seat ticket types simultaneously  
  **Files:** `ticket_types` table — multiple rows per `event_id` with different `enable_seat_selection` values.

- [ ] **[MEDIUM]** Min/max purchase quantity enforced if configured  
  **Files:** `TicketTypeRequest.php` (min/max rules), `checkout.js` (quantity input constraints)

- [ ] **[HIGH]** Ticket editing works via side panel/drawer  
  **Files:** `registration/tickets.blade.php`, `ticket-side-panel.js` (jQuery show/hide the panel)

- [ ] **[HIGH]** Frontend and backend validation rules synchronized for ticket form  
  **Files:** Compare `ticket-form.js` validation vs `TicketTypeRequest.php::rules()`.

---

### 5.2 Ticket Availability Rules

- [ ] **[CRITICAL]** Unpublished/future-sale tickets NOT shown on public event page until `sales_start_date`  
  **Files:** `PublicEventController.php` — filter: `sales_start_date <= now() && is_visible = true`

- [ ] **[CRITICAL]** When no purchasable public ticket types available, Register button disabled on public page  
  **Files:** `PublicEventController.php` (ticket availability check feeds into button state)

---

### 5.3 Ticket Fees

- [ ] **[HIGH]** Organizer fee configuration: percentage-based, absorb vs pass-through to buyer  
  **Files:** `event_fees` table, `EventFeeController.php`, fee config UI in Registration module

- [ ] **[CRITICAL]** Fee flows through correctly to order summary and checkout total  
  **Files:** `OrderCalculationService.php` — fee calculation logic. Test: create order, verify fee applied correctly based on absorb/pass-through setting.

---

### 5.4 Discount Codes

- [ ] **[HIGH]** Discount code creation page accessible from Registration module  
  **Files:** `DiscountCodeController.php`, `resources/views/registration/discounts.blade.php`

- [ ] **[HIGH]** Discount type supports: percent OR fixed amount  
  **Files:** `discount_codes.type` column (enum: `percent`, `fixed`), `discount-form.blade.php` (both options)

- [ ] **[CRITICAL]** Scope: specific ticket types OR whole order — both options present and saved  
  **Files:** `discount_codes.scope` column, `discount_codes.applicable_ticket_types` (JSON or pivot table), `DiscountCodeController.php`

- [ ] **[CRITICAL]** Ticket-type-specific discount applies ONLY to matching line items in a mixed order  
  **Files:** `OrderCalculationService.php` — loop order lines, apply discount only where `ticket_type_id` matches.

- [ ] **[CRITICAL]** Ticket-type-specific discount does NOT apply to ineligible line items  
  **Files:** `OrderCalculationService.php` — verify ineligible lines retain original price.

- [ ] **[HIGH]** Whole-order discount applies to all eligible line items  
  **Files:** `OrderCalculationService.php` — when `scope = order`, iterate all lines.

- [ ] **[HIGH]** Invalid discount code returns error message at checkout  
  **Files:** `DiscountCodeController.php` (validate endpoint), `checkout.js` (AJAX error display)

- [ ] **[CRITICAL]** Order total recalculates correctly and immediately after valid code applied  
  **Files:** `checkout.js` (live total update on code apply), `OrderCalculationService.php`

---

---

## MODULE 6 — Attendees

> PRD §§13–23, 25  
> Covers: full 3-step purchase flow, real-time seat locking, QR code model, orders management, manual order entry, check-in, order/payment statuses, refunds, cancellations, audit logs.

---

### 6.1 Purchase Step 1 — Tickets & Seats

- [ ] **[CRITICAL]** Register button on public event page routes to checkout Step 1  
  **Files:** `resources/views/public/event.blade.php` (Register button href), `routes/web.php`

- [ ] **[HIGH]** Visible step labels present: "Tickets & Seats", "Attendee Details", "Checkout"  
  **Files:** `resources/views/checkout/layout.blade.php` (progress bar/step indicator)

- [ ] **[CRITICAL]** Seat map renders for seat-enabled ticket types  
  **Files:** `resources/views/checkout/step1.blade.php`, `seat-map.js` (initialized with seat data)

- [ ] **[CRITICAL]** GA quantity selectors render for non-seat-enabled ticket types  
  **Files:** `checkout/step1.blade.php` (quantity +/- inputs for GA tickets), `checkout.js`

- [ ] **[CRITICAL]** Both seat map AND GA selectors visible on same screen in mixed event  
  **Files:** `checkout/step1.blade.php` layout — seat map section + GA section coexist.

- [ ] **[CRITICAL]** Already sold seats shown as unavailable and unselectable  
  **Files:** `CheckoutController.php` (seat availability endpoint), `seat-map.js` (marks sold seats visually)

- [ ] **[CRITICAL]** Seats held by another user's active lock cannot be selected  
  **Files:** `seat_locks` table (active holds), `CheckoutController.php` (checks `seat_locks` before returning available seats)

- [ ] **[CRITICAL]** Attendee can only select seats mapped to the chosen reserved ticket type  
  **Files:** `seat-map.js` — filters selectable seats by `ticket_type_id`. `CheckoutController.php` — server-side revalidation.

- [ ] **[HIGH]** Seat selection count must match quantity of seat-enabled ticket lines before proceeding to Step 2  
  **Files:** `checkout.js` — validation before Step 2 advance: `selectedSeats.length === requiredSeatCount`

- [ ] **[HIGH]** Seat legend shows: Available, Selected, Sold/Unavailable, Held states  
  **Files:** `seat-map.js` (legend rendering), `checkout/step1.blade.php` (legend UI)

- [ ] **[CRITICAL]** Order summary updates in real time as seats selected / GA quantity changed  
  **Files:** `checkout.js` (live recalc function on seat click and GA qty change)

- [ ] **[HIGH]** Fees, subtotal, total update immediately on each selection change  
  **Files:** `checkout.js` — calls `OrderCalculationService` via AJAX or calculates inline.

- [ ] **[HIGH]** Mobile: pinch-zoom and drag/pan work on seat map  
  **Files:** `seat-map.js` — touch event handlers (`touchstart`, `touchmove`, `touchend` or HammerJS)

---

### 6.2 Real-Time Seat Locking

- [ ] **[CRITICAL]** 10-minute seat hold created SERVER-SIDE on seat selection  
  **Files:** `SeatLockController.php` or `SeatLockService.php` — inserts row into `seat_locks` with `expires_at = now() + 10 minutes`

- [ ] **[CRITICAL]** Hold enforced server-side on every checkout step advance, not just on client timer  
  **Files:** `CheckoutController.php` — before advancing to Step 2/3, re-check `seat_locks.expires_at > now()`

- [ ] **[HIGH]** Countdown timer visible to attendee during checkout (shows remaining hold time)  
  **Files:** `checkout/layout.blade.php`, `checkout.js` (countdown interval using server-returned `expires_at`)

- [ ] **[CRITICAL]** Browser refresh does NOT reset the timer — server validates existing hold  
  **Files:** `CheckoutController.php` — on page reload with existing session, return remaining time from DB, not reset it.

- [ ] **[CRITICAL]** On hold expiry: reserved seats removed from cart, GA tickets remain, user stays in flow  
  **Files:** `checkout.js` (expiry handler), `SeatLockService.php` (releases expired locks)  
  **Check:** Attendee NOT booted to homepage — stays on Step 1 with GA items intact, must reselect seats.

- [ ] **[HIGH]** Expiry message shown to attendee when reservation expires  
  **Files:** `checkout/step1.blade.php` (expiry modal or inline alert), `checkout.js` (trigger on expiry)

- [ ] **[CRITICAL]** Cash/Check orders hold seats for 48 hours  
  **Files:** `PaymentController.php` (offline flow) — sets hold for 48h, not 10 minutes. `seat_locks` or `orders.hold_until` = `now() + 48 hours`

- [ ] **[CRITICAL]** After 48h unpaid: order auto-transitions to Expired, seats released back to inventory  
  **Files:** `app/Console/Kernel.php` (scheduler), `ExpireUnpaidOrdersJob.php` — runs hourly/every 15 min. Updates `orders.status = expired`, releases seat records.

- [ ] **[HIGH]** Manual offline orders same 48h expiry unless organizer marks paid at creation  
  **Files:** `ManualOrderController.php` — if `payment_method = offline && !mark_paid_now`, apply 48h hold logic.

- [ ] **[HIGH]** Organizer can extend hold duration from Orders interface  
  **Files:** `OrderController.php` (extendHold action), `orders/index.blade.php` (extend option in action menu)

---

### 6.3 Purchase Step 2 — Attendee Details

- [ ] **[CRITICAL]** Attendee Details form renders after Step 1 completion  
  **Files:** `resources/views/checkout/step2.blade.php`

- [ ] **[CRITICAL]** Send-to-me option: Buyer Details fields shown (First Name, Last Name, Email, Phone, Address)  
  **Files:** `checkout/step2.blade.php` — buyer fields group. `checkout.js` — toggle between send-to-me and send-to-guests.

- [ ] **[CRITICAL]** Send-to-guests: attendee form shown per registration line, attendee email required  
  **Files:** `checkout/step2.blade.php` — attendee forms loop. `CheckoutStep2Request.php` — email required when send-to-guests.

- [ ] **[CRITICAL]** Buyer record and Attendee record stored distinctly in DB  
  **Files:** `orders` table (`buyer_id` FK to `users` or `order_buyers`), `order_attendees` table — separate records.

- [ ] **[HIGH]** Number of attendee forms matches number of purchased registrations  
  **Files:** `checkout/step2.blade.php` — loop count matches ticket quantity in order.

- [ ] **[HIGH]** Countdown timer remains visible in Step 2 if reserved seats in order  
  **Files:** `checkout/step2.blade.php` — timer component persists across steps.

- [ ] **[HIGH]** Phone and address fields present for both buyer and attendee records  
  **Files:** `checkout/step2.blade.php` — both field groups include phone and address inputs.

- [ ] **[CRITICAL]** Backend validation enforces required fields conditionally based on send-to-me vs send-to-guests  
  **Files:** `CheckoutStep2Request.php` — `sometimes|required` conditional rules. Must use `$this->input('delivery_mode')` for conditional logic.

---

### 6.4 Purchase Step 3 — Checkout & Payment

- [ ] **[CRITICAL]** Stripe card payment form (Stripe Elements) renders in Step 3  
  **Files:** `checkout/step3.blade.php` (Stripe Elements mount), `stripe.js` (Stripe.js initialization with publishable key)

- [ ] **[HIGH]** Cash and Check payment options visible IF organizer has configured them for the event  
  **Files:** `checkout/step3.blade.php` — conditional render based on `event_fees.allowed_payment_methods`

- [ ] **[CRITICAL]** Successful Stripe payment: order `status = paid`, seats `status = sold`, GA qty decremented, confirmation emails sent  
  **Files:** `PaymentController.php` (Stripe charge), webhook handler (`StripeWebhookController.php`), `OrderService.php`  
  **Check:** Use Stripe test mode. Verify all 4 outcomes happen atomically (DB transaction).

- [ ] **[CRITICAL]** Cash/Check selection: order `status = pending_payment`, seats held for 48h  
  **Files:** `PaymentController.php` (offline branch), `SeatLockService.php`

- [ ] **[CRITICAL]** Zero-dollar orders proceed without Stripe, status = `free` / `no_payment_required`  
  **Files:** `PaymentController.php` — `if ($order->total === 0) skip Stripe`. `OrderService.php` — sets free status.

- [ ] **[HIGH]** Zero-dollar orders still receive QR code and confirmation email  
  **Files:** `OrderService.php` — QR generation and `OrderConfirmationMail` dispatch included in free order path.

---

### 6.5 Post-Purchase — QR Code & Emails

- [ ] **[CRITICAL]** Exactly ONE QR code generated per order (not per attendee, not per ticket)  
  **Files:** `OrderService.php` — `QrCode::generate($order->id)` called once per order, stored in `orders.qr_code`.

- [ ] **[CRITICAL]** Buyer receives confirmation email with QR code attached/linked  
  **Files:** `OrderConfirmationMail.php`, `OrderService.php` — `Mail::to($order->buyer_email)->send(new OrderConfirmationMail($order))`

- [ ] **[CRITICAL]** All attendees also receive email with the SAME QR code  
  **Files:** `OrderService.php` — loop over `order_attendees`, send `AttendeeConfirmationMail` with `$order->qr_code` (same code).

- [ ] **[CRITICAL]** QR code remains valid (scannable) until all ticket quantities on the order are checked in  
  **Files:** `CheckInController.php` — validate `$order->checked_in_count < $order->total_quantity` before allowing scan.

---

### 6.6 Orders Module

- [ ] **[CRITICAL]** Orders table accessible at Attendees > Orders  
  **Files:** `OrderController.php` (index), `resources/views/attendees/orders/index.blade.php`

- [ ] **[HIGH]** Table columns present: Buyer Name, Email, Date, Quantity, Total Amount, Payment Status, Order ID, Due Payment, Discount Code, Order Type  
  **Files:** `attendees/orders/index.blade.php` — verify all 10 columns rendered.

- [ ] **[HIGH]** Expandable rows show: attendee names, emails, ticket type, registration ID, amount paid, payment status, check-in status  
  **Files:** `orders/index.blade.php` (expand row toggle), `OrderController.php` (detail endpoint), jQuery expand handler.

- [ ] **[HIGH]** Three-dot action menu present with all actions: Edit buyer, Edit attendees, Reassign seats, Change ticket type, Mark Paid, Send payment link, Cancel, Refund  
  **Files:** `orders/index.blade.php` (action menu HTML), `OrderController.php` (all action endpoints exist)

- [ ] **[CRITICAL]** Mark as Paid: updates order status to `paid` AND converts seat hold to permanent reservation  
  **Files:** `OrderController.php::markPaid()`, `SeatService.php` — `seat.status` changes from `held` to `sold`.

- [ ] **[CRITICAL]** Changing ticket type: recalculates order balance  
  **Files:** `OrderController.php::changeTicketType()`, `OrderCalculationService.php`

- [ ] **[HIGH]** Seat reassignment: only to available seat of the same ticket type  
  **Files:** `OrderController.php::reassignSeat()` — validates target seat is: available + mapped to same ticket type.

- [ ] **[HIGH]** Unpaid orders visibly flagged with payment status badge  
  **Files:** `orders/index.blade.php` — `pending_payment` status shows distinct badge/color.

---

### 6.7 Manual Order Entry

- [ ] **[HIGH]** Add Attendees form accessible from Attendees module  
  **Files:** `ManualOrderController.php`, `resources/views/attendees/add.blade.php`

- [ ] **[HIGH]** Manual order form collects: buyer/attendee names, phone, email, payment info, ticket selection  
  **Files:** `attendees/add.blade.php` — all fields present.

- [ ] **[CRITICAL]** Reserved seating manual order requires seat selection before order can be completed  
  **Files:** `ManualOrderController.php::store()` — validation: if ticket is seat-enabled, `seat_id` must be provided and available.

- [ ] **[CRITICAL]** Manual offline unpaid orders expire after 48h if not marked paid  
  **Files:** `ExpireUnpaidOrdersJob.php` — confirm it includes manually created orders, not just online orders.

---

### 6.8 Check-In

- [ ] **[CRITICAL]** Check In tab accessible from Attendees module  
  **Files:** `CheckInController.php`, `resources/views/attendees/checkin/index.blade.php`

- [ ] **[CRITICAL]** QR scan opens the correct order record  
  **Files:** `CheckInController.php::scan()` — lookup by `orders.qr_code`. Returns correct order or 404.

- [ ] **[CRITICAL]** Associate prompted to choose how many attendees from the order are checking in  
  **Files:** `attendees/checkin/index.blade.php` — quantity selector modal after QR scan.

- [ ] **[CRITICAL]** Partial check-in works — check in 1 of 4, QR remains active for remaining 3  
  **Files:** `CheckInController.php::checkIn()` — increments `orders.checked_in_count` by selected qty, does NOT mark as fully used unless count reaches total.

- [ ] **[HIGH]** Order displays check-in count (e.g., "1/4 checked in") in orders table and check-in screen  
  **Files:** `attendees/orders/index.blade.php`, `attendees/checkin/index.blade.php` — display `checked_in_count / total_quantity`

- [ ] **[CRITICAL]** Fully used QR: scanning after all checked in shows "All attendees for this order are already checked in"  
  **Files:** `CheckInController.php::scan()` — if `checked_in_count >= total_quantity`, return this specific message. No further check-in without override.

- [ ] **[CRITICAL]** Unpaid/expired orders blocked from check-in  
  **Files:** `CheckInController.php` — gate: `if ($order->status !== 'paid' && $order->status !== 'free') return error`

- [ ] **[HIGH]** Search by first name, last name, phone, or combinations — partial match supported  
  **Files:** `CheckInController.php::search()` — uses `LIKE '%{term}%'` on first_name, last_name, phone.

- [ ] **[HIGH]** Phone search uses normalized phone formatting  
  **Files:** `CheckInController.php::search()` — strips `+`, spaces, dashes before comparing. Normalize both search input and stored value.

- [ ] **[HIGH]** Search spans BOTH buyer records AND attendee records  
  **Files:** `CheckInController.php::search()` — queries `order_buyers` OR `order_attendees` (UNION or separate queries merged).

---

### 6.9 Order & Payment Status Model

- [ ] **[CRITICAL]** All order statuses exist as valid DB states: `draft`, `pending_payment`, `paid`, `free`, `expired`, `cancelled`, `refunded`, `partially_refunded`  
  **Files:** `orders` table migration — `status` enum or string column. `OrderService.php` — all transitions defined.

- [ ] **[CRITICAL]** Stripe payment → status transitions to `paid`  
  **Files:** `StripeWebhookController.php` — `payment_intent.succeeded` event sets `orders.status = paid`

- [ ] **[CRITICAL]** Cash/check selection → status `pending_payment` until organizer marks paid  
  **Files:** `PaymentController.php` (offline branch)

- [ ] **[CRITICAL]** Free order → status `free` / `no_payment_required`  
  **Files:** `OrderService.php` (free order path)

- [ ] **[CRITICAL]** Unpaid 48h offline → auto-transition to `expired` via scheduler  
  **Files:** `ExpireUnpaidOrdersJob.php` — check it runs on schedule AND updates status correctly.

- [ ] **[CRITICAL]** Check-in only allowed on `paid` or `free` status orders  
  **Files:** `CheckInController.php` — payment gate enforced.

---

### 6.10 Refunds & Cancellations

- [ ] **[HIGH]** Full Stripe refund: order → `refunded`, inventory released if no attendees checked in  
  **Files:** `RefundController.php` — Stripe refund API call + inventory release. Check: `checked_in_count === 0` before releasing.

- [ ] **[HIGH]** Partial refund tied to specific ticket line items (not raw dollar amount)  
  **Files:** `RefundController.php` — line item selection UI exists. Refund calculated per selected lines.

- [ ] **[HIGH]** If ANY attendee on order already checked in: full refund BLOCKED by default, requires admin override  
  **Files:** `RefundController.php` — `if ($order->checked_in_count > 0 && !$adminOverride) return error`

- [ ] **[HIGH]** Partial refund only allowed for ticket lines NOT yet checked in  
  **Files:** `RefundController.php` — when selecting lines to refund, filter out already-checked-in attendees.

- [ ] **[HIGH]** Cancelled orders remain in DB (NOT hard-deleted) for audit trail  
  **Files:** `OrderController.php::cancel()` — sets `status = cancelled`, does NOT call `$order->delete()`. Verify no `forceDelete`.

- [ ] **[CRITICAL]** Expired unpaid orders auto-release seat inventory via scheduler  
  **Files:** `ExpireUnpaidOrdersJob.php` — confirm seat records are released (set `status = available`) when order expires.

---

### 6.11 Audit Logs

- [ ] **[HIGH]** Seat change logged with: who made it, old seat → new seat, timestamp  
  **Files:** `activity_logs` table (or `AuditLogService.php`). `OrderController.php::reassignSeat()` → call audit log.

- [ ] **[HIGH]** Ticket type change logged  
  **Files:** `OrderController.php::changeTicketType()` → call audit log.

- [ ] **[HIGH]** Payment update logged (e.g., marked paid, refund issued)  
  **Files:** `OrderController.php::markPaid()`, `RefundController.php` → call audit log.

- [ ] **[MEDIUM]** Attendee info edit logged  
  **Files:** `OrderController.php::updateAttendee()` → call audit log.

- [ ] **[HIGH]** Every check-in action logged: order ID, qty checked in, timestamp, staff user  
  **Files:** `check_in_logs` table (or `activity_logs`). `CheckInController.php::checkIn()` → insert log row including `user_id` of associate.

---

---

## Audit Progress Tracker

> Update as you go. Keep this table at the top of your working copy.

| Module | Total | CRITICAL | HIGH | ✅ Pass | ❌ Fail | ⚠️ Partial | Launch Ready? |
|--------|-------|----------|------|---------|---------|------------|---------------|
| Global Cross-Cutting | 12 | 5 | 7 | | | | |
| 1. Events — Dashboard & Wizard | 17 | 8 | 7 | | | | |
| 2. Overview Dashboard | 16 | 7 | 7 | | | | |
| 3. Event Details | 14 | 4 | 6 | | | | |
| 4. Event Design + Venue Designer | 24 | 10 | 10 | | | | |
| 5. Registration | 22 | 10 | 9 | | | | |
| 6. Attendees (Full) | 58 | 29 | 23 | | | | |
| **TOTAL** | **163** | **73** | **69** | | | | |

---

*Generated from Azenia PRD MVP Final — Engineering & QA Build Specification*  
*Stack: Laravel · Blade · jQuery · JavaScript*