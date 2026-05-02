# Ticket types: business logic and known gaps

This document describes how **`ticket_types`** (the `TicketType` model) drive the product catalog for an event, how each field participates in **seat layout**, **public checkout**, and **organizer manual registration**, and where behavior is **incomplete, inconsistent, or misleading** relative to what organizers and buyers would reasonably expect.

> **Scope:** Application behavior as implemented in the Laravel codebase (organizer + public + services). Admin-only surfaces may differ slightly (e.g. `Admin\TicketTypeRequest`).

---

## Table of contents

1. [Conceptual model](#1-conceptual-model)
2. [Field-by-field business logic](#2-field-by-field-business-logic)
3. [Checkout vs manual add — field enforcement matrix](#3-checkout-vs-manual-add--field-enforcement-matrix)
4. [Flows where ticket types matter](#4-flows-where-ticket-types-matter)
5. [Broken, partial, or risky functionality](#5-broken-partial-or-risky-functionality)
6. [Suggested remediation themes](#6-suggested-remediation-themes)

---

## 1. Conceptual model

### What a ticket type is

A **ticket type** is one sellable product for an event (e.g. “VIP”, “GA”, “Student”). It carries:

- **Commercial data:** name, description, price, optional fees.
- **Inventory:** optional cap (`quantity_total`), denormalized counters (`quantity_sold`, `quantity_held`).
- **Sales window:** `sales_start_at`, `sales_end_at`, `is_active`.
- **Purchase rules:** `min_per_order`, `max_per_order`, `visibility`, `requires_approval` (intended; see gaps).
- **Fulfillment mode:** `seat_enabled` distinguishes **reserved seating** (must map to seats via categories) from **general admission** (quantity-only lines with `seat_id` null).

### How seats attach to ticket types

Seats are **not** stored on `ticket_types` directly. The chain is:

`Event` → `VenueLayout` → `VenueSeat` → `SeatCategory` → **`ticket_type_id`**

So **pricing and “which product this seat is”** come from the **seat category’s** linked ticket type. The seat map JSON sent to the browser includes each seat’s `ticket_type_id` (and price) from that relationship.

---

## 2. Field-by-field business logic

| Field | Role in the system |
|--------|-------------------|
| **`id`** | UUID primary key; referenced by `order_lines.ticket_type_id`, `seat_categories.ticket_type_id`, discount scopes, etc. |
| **`event_id`** | Foreign key; all queries scope types to one event. |
| **`name`** | Buyer- and staff-facing label; copied to **`ticket_name_snapshot`** on `order_lines` at creation time so historical orders keep the name even if the type is renamed later. |
| **`description`** | Rich text / copy for **display** on public event pages and organizer ticket lists; **not** used for validation, eligibility, or pricing logic. |
| **`price_cents`** | Integer cents; drives **line `unit_price_cents`**, order **subtotal**, and manual order totals. Zero = free ticket. |
| **`seat_enabled`** | **`true`:** product is treated as **reserved seating** in checkout validation (in-person lines with this type must have a `seat_id` when `seat_enabled` is true). **`false`:** GA-style (lines may have `seat_id` null). Drives whether **manual seat picker** returns a map (empty payload if false). |
| **`quantity_total`** | Optional cap. **`null`** (or not set) = **no cap** in inventory validators that skip uncapped types. When set, caps compare against **`quantity_sold + quantity_held`** (see checkout section). |
| **`quantity_sold`** | Denormalized count of units sold; incremented when online orders complete as **paid/free** and on some organizer paths (e.g. mark paid). Must stay consistent with `order_lines` or caps lie. |
| **`quantity_held`** | Denormalized “reserved but not sold” stock (e.g. **cash/check `pending_payment`** after checkout completes, manual pending, expiring jobs). **Online draft checkout does not increment `quantity_held`** for in-progress sessions. |
| **`sales_start_at` / `sales_end_at`** | With **`is_active`**, wrapped in **`TicketType::isPurchasableAt()`** and **`buyerFacingSalesBlockReason()`** for buyer-facing errors and map “sales closed” state. Organizer validation ties the pair together (both required if either set) and compares to event timezone / event end. |
| **`min_per_order`** | Stored and validated on organizer ticket CRUD; **not** enforced on public checkout hold or manual add (see gaps). |
| **`max_per_order`** | Enforced on **checkout hold** per type (aggregate seat + GA counts for that type). Used to **clamp** manual seat-picker payload metadata. **Not** enforced on manual add order size. |
| **`visibility`** | Enum: `public`, `hidden`, `invite_only`. Persisted from organizer forms. **Not** part of `isPurchasableAt()` and **not** filtered out of buyer-facing ticket type payloads (see gaps). |
| **`fee_percent` / `fee_type`** | `absorb`: organizer absorbs fee (no buyer surcharge from this logic). `pass_through` with `fee_percent > 0`: increases **order `fee_cents`** and per-line **`fee_cents`** on **public checkout** hold/line creation. |
| **`requires_approval`** | Column exists and admin request can validate it, but **organizer `TicketTypeController` forces `false` on create/update**; no checkout/manual workflow implements approval gates. |
| **`sort_order`** | Ordering in lists (`orderBy('sort_order')`, then name) for organizer ticket index and related UIs. |
| **`is_active`** | Part of **`isPurchasableAt($at, true)`** for public buyers; inactive types cannot be held/completed on public checkout. Used to filter **some** organizer pickers (e.g. manual add list). **`storeManual`** also requires **`is_active`** server-side. |

---

## 3. Checkout vs manual add — field enforcement matrix

**Answer:** Public **checkout** and **manual orders** still differ on a few fields (fees, visibility for staff, `requires_approval`), but **min/max per order**, **public visibility**, **checkout min**, **manual active + sales window**, and **inventory expiry behaviour** are now aligned where noted below. The table below is the explicit map (✓ = enforced / used for purchase logic, ✗ = not enforced or materially different).

| Field | Public checkout | Manual add (`storeManual` + UI) |
|--------|-----------------|----------------------------------|
| **`id` / `event_id`** | ✓ Scoped to event; lines store `ticket_type_id`. | ✓ Type must belong to event. |
| **`name`** | ✓ Snapshot on `order_lines`. | ✓ Snapshot on `order_lines`. |
| **`description`** | ✗ Not used in hold/complete rules (display elsewhere). | ✗ Not used in manual order logic. |
| **`price_cents`** | ✓ Subtotal and `unit_price_cents`. | ✓ Subtotal and `unit_price_cents`. |
| **`fee_percent` / `fee_type`** | ✓ Pass-through affects order/line fees on checkout. | ✗ Manual order **`fee_cents`** forced to **0**; ticket-type fees not applied like checkout. |
| **`seat_enabled`** | ✓ Validated with lines + `CompleteCheckoutRequest` / show (reserved vs GA semantics). | ✓ Seat picker + seat assignment when in-person + seated; GA path when not seated. |
| **`quantity_total`** | ✓ Cap checks vs `quantity_sold + quantity_held` (hold + complete). | ⚠ Staff path does not mirror all checkout cap checks; see [§5](#5-broken-partial-or-risky-functionality). |
| **`quantity_sold` / `quantity_held`** | ✓ Updated on complete (sold for paid/free; held for `pending_payment`). Draft checkout does **not** increment `quantity_held`. | ✓ Sold vs held updated by manual payment outcome (`paid`/`free` vs `pending_payment`). |
| **`sales_start_at` / `sales_end_at` + `is_active`** | ✓ Via **`isPurchasableAt($at, true)`** on hold and complete. | ✓ **`is_active`** + sales window enforced server-side (`isPurchasableAt($at, false)` — visibility ignored so staff can still use hidden/invite types). |
| **`min_per_order`** | ✓ Enforced on checkout hold (per type aggregate vs `min_per_order`). | ✓ Enforced in **`StoreManualAttendeeRequest`**. |
| **`max_per_order`** | ✓ Enforced on checkout hold (per type aggregate). | ✓ Enforced in **`StoreManualAttendeeRequest`** (manual order `qty`). |
| **`visibility`** | ✓ Public-only via **`isPurchasableAt(..., true)`** + buyer **`ticket_types`** payload filtered to **`public`**. | ✗ Not enforced for manual (by design: organizer may register against non-public types). |
| **`requires_approval`** | ✗ No workflow; organizer CRUD also **forces false** on save. | ✗ Same. |
| **`sort_order`** | ✗ No purchase effect on checkout. | ✗ Affects list ordering in UI only. |

**Takeaway:** Treat **checkout** and **manual** as two modules that **share** price, name, seat mode, and inventory counters in broad strokes, but **diverge** on fees, min/max per order, visibility, approval, and strict “on sale” checks. Deeper flow write-ups: [§4](#4-flows-where-ticket-types-matter). Known gaps: [§5](#5-broken-partial-or-risky-functionality). Remediation ideas: [§6](#6-suggested-remediation-themes).

---

## 4. Flows where ticket types matter

### 4.1 Organizer: create / edit / list ticket types

- **Controller:** `App\Http\Controllers\Organizer\TicketTypeController`
- **Validation:** `App\Http\Requests\Organizer\StoreTicketTypeRequest`
- **Behavior:** Persists all major fields **except `requires_approval` is hard-coded to `false`** on every save.
- **Destroy:** Blocks delete if there are order lines tied to **paid/free** orders (prevents breaking historical paid data).

### 4.2 Seat categories (seat “builder” configuration)

- **Controller:** `App\Http\Controllers\Organizer\SeatCategoryController`
- **Behavior:** Categories are assigned a **`ticket_type_id`**. Template-based category UI lists **active** ticket types (`is_active`) with id, name, price for linking.
- **Effect:** Published buyer map resolves **per-seat price** and **`ticket_type_id`** from `seatCategory.ticketType`. If **`seat_enabled`** is true but **no category** maps to that type, buyers may see a “reserved” product with **no seats** in practice (configuration gap, not a DB constraint).

### 4.3 Public seat map API (buyers)

- **Service:** `SeatPlannerLayoutService::publishedPayloadForBuyers`
- **Per seat:** Loads category → ticket type; if seat is `available` but type is not purchasable now, seat is surfaced as **`sales_closed`** with **`sales_note`**.
- **`ticket_types` array:** Loads **public** types only (`visibility === public`) with a subset of columns for GA / client logic.

### 4.4 Public virtual / hybrid ticket selection

- **Controller:** `PublicVirtualTicketsController`
- **Behavior:** Queries **`visibility === public`** types for the event, then filters with **`isPurchasableAt($now, true)`** for the view.

### 4.5 Checkout: hold → pay → confirm

**Hold** (`CheckoutController::hold` + `HoldSeatsRequest`):

- Validates event published, format (in-person / hybrid / virtual), hybrid session rules, seat availability in DB (`VenueSeat.status === available`), event **capacity** (sold + legacy **non-expired `held_online`** seats toward cap).
- For each selected seat, ticket type must **`isPurchasableAt($now, true)`** (active + public visibility + sales window).
- Builds counts per **`ticket_type_id`** (seats + GA quantities).
- Locks ticket type rows (`SELECT … FOR UPDATE`).
- **`CheckoutConstraintService::validateTicketInventoryForNewHold`:** for capped types, ensures `requested <= quantity_total - quantity_sold - quantity_held`. **Draft orders do not add to `quantity_held`.**
- Enforces **`min_per_order`** and **`max_per_order`** per type for this request (aggregate seat + GA counts).
- Computes **subtotal** from **`price_cents`**; **fees** from **`fee_percent` + `fee_type === pass_through`**.
- Creates **`orders.status = draft`**, sets **`expires_at`** from `config('seating.online_hold_minutes')` (session timeout label in UI).
- Creates **`order_lines`** with **`ticket_type_id`**, **`unit_price_cents`**, line **`fee_cents`**, optional **`seat_id`**.
- **Important:** Seats remain **`available`** in the database during draft checkout; they are only required to be available at hold time and are **claimed under lock at completion** (see complete).

**Checkout page** (`CheckoutController::show` + `CompleteCheckoutRequest`):

- Validates line consistency: e.g. virtual lines must not have seats; in-person + `seat_enabled` must have seat.

**Complete** (`CheckoutController::complete`):

- Re-checks each line’s type **`isPurchasableAt($now, true)`**.
- In a DB transaction: re-validates inventory with **`validateTicketInventoryForCompletion`:** `quantity_sold + quantity_held + needed <= quantity_total` for capped types.
- **Locks seat rows** referenced by active lines; each must still be **`available`** before flipping to **`sold`** (paid/free) or **`held_offline`** (public cash/check **`pending_payment`**).
- **Paid/free:** increments **`quantity_sold`** by active line counts per type (does **not** decrement `quantity_held` for online draft because draft never incremented it).
- **`pending_payment`:** increments **`quantity_held`** per type (offline reservation) and sets seats **`held_offline`** until paid or expiry job.

**Discounts** (`applyDiscount`):

- Ticket-specific discount scope filters **`order_lines.ticket_type_id`** against the discount’s allowed type ids.

### 4.6 Organizer: manual add attendee

- **Controller:** `App\Http\Controllers\Organizer\EventAttendeeController` (`add`, `seatPicker`, `seatPickerData`, `storeManual`)
- **Request:** `StoreManualAttendeeRequest`
- **Behavior (summary):**
  - Manual add **dropdown** lists **`is_active`** types only.
  - **`seat_enabled` + in-person:** requires **`qty`** seats whose category maps to that **`ticket_type_id`**, all **`available`**, then **`sold`** or **`held_offline`** depending on payment state.
  - **Subtotal** = `qty * price_cents`; **order `fee_cents` forced to 0** (inline comment: manual orders do not apply pass-through ticket fees by design); lines get **`unit_price_cents`** but **no fee pass-through** from ticket type.
  - **Inventory:** **`pending_payment` → `quantity_held += qty`**, **`paid`/`free` → `quantity_sold += qty`**.
  - **`storeManual`:** server-side **`is_active`** check and **`isPurchasableAt(now(), false)`** (sales window only; visibility ignored for staff).

### 4.7 Jobs and maintenance

- **`SeatHoldReleaseService::releaseExpiredOnlineHolds`:** expires **draft** orders past `expires_at` and clears legacy **`held_online`** seats on those orders. **Does not decrement `quantity_held`** for expired drafts (draft checkout never increments `quantity_held`).
- **`ExpireOfflineOrders`:** expires **`pending_payment`** cash/check orders and releases **`held_offline`** seats and **`quantity_held`**.

---

## 5. Broken, partial, or risky functionality

Issues are grouped by **severity** for prioritization.

### 5.1 High — wrong or missing enforcement vs field meaning

| Issue | Details |
|--------|---------|
| **`requires_approval` cannot be enabled (organizer path)** | `TicketTypeController` **forces** `'requires_approval' => false` on create/update. No workflow puts orders into an approval queue based on this flag. |
| **Manual orders ignore ticket-type fees** | **By design** (see inline comment in `storeManual`); `fee_percent` / `fee_type` do not apply to manual totals or line fees — document to organizers in UI/help if confusion persists. |
| **`invite_only` has no token gate** | Public buyers cannot purchase non-`public` types anymore, but **invite-only** still has no invitation/access-code flow in checkout — it behaves like “not public” until such a flow exists. |

### 5.2 Medium — inconsistent UX, sharp edges, or integrity risk

| Issue | Details |
|--------|---------|
| **`seat_enabled` without layout wiring** | A type can be `seat_enabled` while **no** `seat_category` points at it → “reserved” product with **no selectable seats** or confusing buyer flows. **Mitigation:** organizer ticket type index shows a **warning** when `seat_enabled` and `seat_categories_count === 0` (does not block save). |
| **Denormalized counters** | `quantity_sold` / `quantity_held` must stay aligned with orders/lines. Any missed increment/decrement makes caps and reporting **wrong** (no DB constraint tying lines to counters). |
| **Payment before final seat claim** | Stripe processing occurs **before** the final DB transaction that locks seats. If seats are taken between payment intent success and DB commit, the buyer can be **charged** while completion fails — needs **refund / retry** handling (architectural risk, not specific to one column). |
| **Capacity vs “open checkout”** | Event capacity checks count **sold + legacy active `held_online`**. Online checkout **no longer** creates `held_online`, so **multiple in-flight checkouts** can overlap against venue capacity until someone actually completes (race at pay time). |
| **Discount / usage edge cases** | Discount scope by `ticket_type_id` works, but any miscount on line status (`active` vs not) affects eligibility — worth auditing if partial refunds/cancellations exist. |

### 5.3 Low — misleading naming, documentation, or partial use

| Issue | Details |
|--------|---------|
| **Config / UI still say “hold”** | `seating.online_hold_minutes` is really a **checkout session timeout**; seats are not held in DB during draft. Copy in some blades may still read like a seat hold. |
| **`description` not policy-bearing** | Fine for marketing, but if organizers expect compliance text to block checkout, that logic does not exist. |
| **`sort_order`** | Only affects ordering; no purchase semantics. |
| **Rename / snapshot drift** | Changing `name` does not update old `ticket_name_snapshot` values — correct for audit, confusing if someone expects live renames everywhere. |

---

## 6. Suggested remediation themes

These are **design directions**, not committed work:

1. **Invite-only / hidden access** — optional invite token or access-code path if non-public types should ever be buyer-purchasable without staff.
2. **Stop hard-coding `requires_approval`** in organizer CRUD; if the product is not ready, hide the field from UI until workflow exists.
3. **Align fees:** optional setting to apply ticket-type pass-through fees to manual orders, or richer organizer-facing copy (beyond the `storeManual` code comment).
4. **Payment / inventory ordering:** consider **authorize + capture** or **inventory lock inside the same transaction as payment capture** to avoid charge-without-seat edge cases.
5. **Optional hard block:** prevent publishing events when `seat_enabled` types have zero seat categories (today: warning only on ticket type index).

---

## Document maintenance

- **Primary code references:** `App\Models\TicketType`, `App\Http\Controllers\CheckoutController`, `App\Http\Controllers\Organizer\TicketTypeController`, `App\Http\Controllers\Organizer\EventAttendeeController`, `App\Services\CheckoutConstraintService`, `App\Services\SeatPlannerLayoutService`, `App\Services\SeatHoldReleaseService`.
- Update this file when ticket-type rules change (especially checkout hold behavior, inventory formulas, or new gates for `visibility` / manual add).
