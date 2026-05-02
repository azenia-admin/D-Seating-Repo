# Event, Seating, Registration, and Attendee Flow

**Audience:** engineers and product staff maintaining the Seating Event Platform.  
**Scope:** how **events**, the **seat designer (builder)**, **published seat maps**, **buyers**, **orders**, **order lines**, **attendees**, and **check-in** fit together in *this* codebase.  
**Last updated:** 2026-04-15.

---

## Table of contents

1. [Important terminology](#1-important-terminology)
2. [One-page mental model](#2-one-page-mental-model)
3. [Entity relationship (data model)](#3-entity-relationship-data-model)
4. [Database tables and key columns](#4-database-tables-and-key-columns)
5. [Organizer: seat design (builder)](#5-organizer-seat-design-builder)
6. [Catalog: ticket types and seat categories](#6-catalog-ticket-types-and-seat-categories)
7. [Public buyer flow (online)](#7-public-buyer-flow-online)
8. [Organizer manual registration](#8-organizer-manual-registration)
9. [Attendees: when they exist and where the seat lives](#9-attendees-when-they-exist-and-where-the-seat-lives)
10. [Check-in](#10-check-in)
11. [Seat inventory states](#11-seat-inventory-states)
12. [Event format and location (metadata)](#12-event-format-and-location-metadata)
13. [Routes and primary code locations](#13-routes-and-primary-code-locations)
14. [Configuration knobs](#14-configuration-knobs)
15. [Related documentation in this repo](#15-related-documentation-in-this-repo)

---

## 1. Important terminology

| Term | Meaning in this system |
|------|-------------------------|
| **Seat builder / seat design** | **Organizer-only** Konva editor: draw the room, rows, tables, assign **seat categories**, **save draft**, **publish**. Lives under organizer routes (`EventSeatPlannerController`). **Buyers and attendees never use this UI.** |
| **Published seat map / seat map viewer** | **Read-only** visualization of **`venue_layouts.published_json`** + **`venue_seats`** for picking seats. Used by **buyers** (public) and by **organizer manual add** (iframe seat picker). Implemented largely in `resources/js/public/seat-map-viewer.js` + `SeatPlannerLayoutService` payloads. |
| **Seat picker (organizer)** | Full-page or iframe embed: `EventAttendeeController::seatPicker` / `seatPickerData`, payload from `organizerManualSeatPickerPayload`. Not the builder. |
| **Ticket type** | Sellable product (price, inventory, `seat_enabled`, sales window). |
| **Seat category** | Map “layer”: color, name, and **which ticket type** seats in that category represent. |
| **Buyer** | Person who pays / owns the **order** (`buyers` table, scoped by `event_id`). |
| **Order** | Commercial header: totals, status, QR, expiry, `order_type` (`online` vs `manual`). |
| **Order line** | **One unit sold**: `ticket_type_id`, optional **`seat_id`**, optional **`attendee_id`**, line-level check-in. |
| **Attendee** | **Person going to the event** (name, email, etc.). **Does not store `seat_id`.** Seat is on the **line**. |

---

## 2. One-page mental model

1. Organizer defines **ticket types** for an event (some with **`seat_enabled`**, some GA-style).
2. Organizer defines **seat categories** and maps each category to a **ticket type**.
3. Organizer uses the **seat designer** to draw the floor plan and publishes → **`venue_seats`** rows are synced from published JSON.
4. **Buyer** (or **staff** on manual add) selects seats on the **published map** (not in the builder).
5. **Hold** (public) or **immediate assignment** (manual) ties specific **`venue_seats`** to an **order** via **`order_lines.seat_id`**.
6. After checkout completes (public) or manual order is created, **attendees** are created and **`order_lines.attendee_id`** is set where applicable.
7. **Check-in** updates **line-level** and **attendee** state and writes **check-in logs**.

---

## 3. Entity relationship (data model)

```mermaid
erDiagram
    events ||--o| venue_layouts : has_one
    events ||--o{ ticket_types : has
    events ||--o{ seat_categories : has
    events ||--o{ buyers : has
    events ||--o{ orders : has
    events ||--o| event_settings : has_one

    ticket_types ||--o{ seat_categories : sells_as
    venue_layouts ||--o{ venue_objects : contains
    venue_layouts ||--o{ venue_seats : syncs_from_publish
    seat_categories ||--o{ venue_seats : classifies

    buyers ||--o{ orders : pays
    orders ||--o{ order_lines : contains
    orders ||--o{ attendees : guests
    order_lines }o--|| ticket_types : product
    order_lines }o--o| venue_seats : assigned_seat
    order_lines }o--o| attendees : entitled_person
```

**Golden rule:** for seated tickets, treat **`order_lines`** as the row that binds **product + seat + person** (after checkout / manual creation).

---

## 4. Database tables and key columns

> Column lists reflect the main migrations; the codebase may add columns over time—verify with `schema.md` or migrations for drift.

### `events`

- **`id`** (UUID), **`organizer_id`**
- **`event_format`**: `in_person` | `virtual` | `hybrid` (mostly metadata today)
- **`name`**, **`slug`**, **`status`**: `draft` | `published` | `ended` | `cancelled`
- **`starts_at`**, **`ends_at`**, **`timezone`**
- **`location_type`**, **`location_*`**: venue vs online vs TBD, etc.
- **`capacity`**, **`is_private`**, **`event_type`**, branding/design fields (see `App\Models\Event`)

### `event_settings`

- **`event_id`** (unique)
- **`is_published`**, **`is_private`**
- **`allow_unpaid_checkin`**: whether pending-payment orders may check in (see migration `2026_04_15_120000_add_allow_unpaid_checkin_to_event_settings_table.php`)

### `venue_layouts` (one per event)

- **`event_id`** (unique)
- **`draft_json`**, **`published_json`**: Konva layout snapshots
- **`canvas_width_ft`**, **`canvas_height_ft`**
- **`has_unpublished_changes`**, **`published_at`**, **`published_by`**, **`last_saved_at`**

### `venue_objects`

- **`venue_layout_id`**: parent layout
- **`object_type`**: `row` | `table` | `shape`
- **`seat_category_id`**: default category for generated seats
- Geometry / label fields (row spacing, table shape, etc.)

### `seat_categories`

- **`event_id`**
- **`ticket_type_id`**: which ticket this section sells as
- **`name`**, **`color_hex`**, **`description`**, **`sort_order`**

### `venue_seats`

- **`venue_layout_id`**, **`venue_object_id`** (nullable per later migration)
- **`seat_category_id`**
- **`seat_ref`** (stable key in JSON; unique with layout)
- **`seat_number`**, **`x_pos`**, **`y_pos`**
- **`status`**: `available` | `held_online` | `held_offline` | `sold` | `blocked`
- **`held_until`**, **`is_open_space`**

### `ticket_types`

- **`event_id`**, **`name`**, **`price_cents`**
- **`seat_enabled`**: if true, lines for this product expect a **`seat_id`**
- **`quantity_total`**, **`quantity_sold`**, **`quantity_held`**
- **`sales_start_at`**, **`sales_end_at`**, **`max_per_order`**, **`is_active`**, etc.

### `buyers`

- **`event_id`**, **`email`** (indexed), name, phone, optional address fields  
- Buyers are **per event**; the same email can exist on different events.

### `orders`

- **`event_id`**, **`buyer_id`**, **`created_by_user_id`** (staff for manual orders)
- **`order_type`**: `online` | `manual`
- **`status`**: `draft` | `pending_payment` | `paid` | `free` | `expired` | `cancelled` | `refunded` | `partially_refunded`
- **`payment_method`**: `stripe` | `cash` | `check`
- **`order_number`**, **`qr_code`**, money columns, **`expires_at`**, **`send_to_guests`**, **`checkin_count`**, etc.

### `order_lines`

- **`order_id`**, **`ticket_type_id`**
- **`seat_id`** (nullable—GA lines omit)
- **`attendee_id`** (nullable until linked)
- **`ticket_name_snapshot`**, **`unit_price_cents`**, fees/discounts
- **`status`**: `active` | `refunded` | `cancelled`
- **`checked_in_at`**, **`refunded_at`**

### `attendees`

- **`order_id`**, **`event_id`**
- Name, email, phone, optional address
- **`registration_status`**: `pending_approval` | `registered` | `checked_in` | `cancelled` | `refunded`
- **No `seat_id` column**—resolve seat via the attendee’s **`order_lines`** row.

### `checkin_logs`

- **`order_id`**, **`event_id`**, **`performed_by_user_id`**
- **`quantity_checked_in`**, **`method`**: `qr_scan` | `manual_search`
- **`is_override`**, **`override_reason`**, **`device_info`**, **`checked_in_at`**

---

## 5. Organizer: seat design (builder)

### Purpose

Produce a **published** floor plan and a consistent set of **`venue_seats`** rows the checkout and maps can trust.

### User flow

1. Authenticated organizer navigates to **Seat design** for an event.
2. The SPA/editor loads layout JSON (draft if present).
3. Organizer draws **rows**, **tables**, **shapes**, assigns **seat categories**, saves **draft**.
4. Organizer clicks **Publish** (or equivalent): server copies draft → published and **syncs seats**.

### Backend

- **Routes (named under `organizer.` prefix):**
  - `GET organizer/events/{event}/seat-design` → `EventSeatPlannerController@edit` (`events.seat-design`)
  - `PUT organizer/events/{event}/seat-design` → `update` (`events.seat-design.update`)
  - `POST organizer/events/{event}/seat-design/publish` → `publish` (`events.seat-design.publish`)
- **Service:** `App\Services\SeatPlannerLayoutService`
  - `saveDraft`, `publishDraft`, `syncVenueSeats` (invoked on publish)

### Data effects

- **`venue_layouts.draft_json`** updated on save.
- **`venue_layouts.published_json`** updated on publish; **`venue_seats`** upserted/removed to match the published snapshot.
- **`venue_seats.status`** for operational inventory is managed here only at structural level; **sales** transitions happen in checkout / manual order code.

### Who does **not** use this

- **Buyers** and **attendees** never open the designer. They only consume **`published_json`** + **`venue_seats`** through the **map viewer**.

---

## 6. Catalog: ticket types and seat categories

1. Organizer creates **ticket types** (`ticket_types`) for the event.
2. For seated inventory, set **`seat_enabled = true`** on the relevant ticket types.
3. Organizer creates **seat categories** (`seat_categories`) and sets **`ticket_type_id`** so every seat in that category prices/sells as that ticket.
4. In the seat designer, seats (via objects/categories) reference **`seat_category_id`** so each **`venue_seat`** resolves to a **ticket type** through **`seat_categories.ticket_type_id`**.

---

## 7. Public buyer flow (online)

### Step A — Browse seat map

- **Route:** `GET /events/{slug}/seats` → `PublicSeatMapController@show` (`public.event.seat-map`)
- **Requirements:** event **`status === published`**, not private (403 if private).
- **View:** `resources/views/public/seat-map.blade.php`
- **Client:** loads JSON from **`data-map-data-url`** (see step B).

### Step B — Map payload (layout + seats + ticket types)

- **Route:** `GET /events/{slug}/seats/data` → `PublicSeatMapController@data` (`public.event.seat-map.data`)
- **Service:** `SeatPlannerLayoutService::publishedPayloadForBuyers($event)`
- **Contents (conceptual):**
  - **`layout`**: decoded **`published_json`**
  - **`seats`**: array of seat DTOs (id, coords, status, category, **effective** buyer-facing status; e.g. may show `sales_closed` when ticket sales window blocks purchase—even if DB seat is `available`)
  - **`ticket_types`**: for GA quantities and `max_per_order`
- **Also:** `SeatHoldReleaseService` may run to clear expired online holds before rendering.

### Step C — Hold seats / start checkout

- **Route:** `POST /events/{slug}/seats/hold` → `CheckoutController@hold` (`checkout.hold`)
- **Request:** validated by `HoldSeatsRequest` (`seat_ids`, optional `ga_quantities`).
- **Transaction (summary):**
  - Locks event, validates published layout, ticket purchasability, seat availability, capacity.
  - Creates **`orders`** with **`order_type = online`**, **`status = draft`**, **`expires_at`** from `config('seating.online_hold_minutes')`.
  - Increments **`ticket_types.quantity_held`** per ticket counts.
  - For each selected seat: creates **`order_lines`** with **`seat_id`**, sets seat **`status = held_online`**, **`held_until`**.
  - For GA: creates multiple lines with **`seat_id = null`**.
- **Response:** JSON with **`checkout_url`** → `checkout.show`.

### Step D — Checkout page

- **Route:** `GET /checkout/{order}` → `CheckoutController@show` (`checkout.show`)
- Expects **`orders.status === draft`** (otherwise redirect/expired/404).
- Displays lines; seat labels resolved via `buyerDisplayLabelsForSeats`.

### Step E — Complete checkout

- **Route:** `POST /checkout/{order}/complete` → `CheckoutController@complete` (`checkout.complete`)
- Creates/updates **`buyers`**, sets **`orders.buyer_id`**, sets final **`orders.status`** (`paid`, `free`, or `pending_payment` for offline methods per logic).
- Updates **`venue_seats`**: `held_offline` vs `sold` depending on payment path; adjusts **`quantity_sold`** / **`quantity_held`** on ticket types.
- **Attendees (important):** after a successful completion, if there are **no** attendees yet for the order, the controller **loops `order->lines` in order** and for each line:
  - Creates **`attendees`** (buyer-as-default or per-guest array if `send_to_guests` + payload).
  - Updates **`order_lines.attendee_id`** to point at the new attendee.

So: **hold** creates **draft order + lines + held seats**; **complete** finalizes money + seat states + **creates attendees and links lines**.

### Step F — Confirmation & email

- **Route:** `GET /checkout/{order}/confirmation` → `confirmation`
- Best-effort **`OrderConfirmed`** mail to buyer and attendee emails (see controller comments).

---

## 8. Organizer manual registration

### Add attendees (back office)

- **Routes:**
  - `GET organizer/events/{event}/attendees/add` → `EventAttendeeController@add` (`organizer.events.attendees.add`)
  - `POST organizer/events/{event}/attendees/add` → `storeManual` (`organizer.events.attendees.add.store`)

### Seat selection (not the builder)

- **Seat picker page:** `GET .../attendees/seat-picker?ticket_type_id=&qty=` (`organizer.events.attendees.seat-picker`)
- **JSON for iframe/map:** `GET .../attendees/seat-picker-data` (`organizer.events.attendees.seat-picker.data`, throttled)
- **Payload:** `SeatPlannerLayoutService::organizerManualSeatPickerPayload` — same published geometry, but only the chosen ticket’s category is selectable; other categories appear blocked; DB seat status is used (no buyer `sales_closed` overlay).

### `storeManual` (summary)

- Validates ticket, qty, buyer, optional per-attendee rows, **`seat_ids`** when `seat_enabled`.
- **`orders.order_type = manual`**, sets status/payment/offline hold as applicable.
- Locks **`venue_seats`**: must belong to event layout, category must match ticket type, **`status === available`**.
- Creates **`attendees`** and **`order_lines`** (one per qty) with **`seat_id`** aligned to selected IDs.

---

## 9. Attendees: when they exist and where the seat lives

| Channel | When `attendees` rows appear | Where the seat is stored |
|---------|------------------------------|---------------------------|
| **Public checkout** | After **`complete`** succeeds, if none exist yet | **`order_lines.seat_id`** (per line) |
| **Manual add** | Inside the same transaction as order/lines | **`order_lines.seat_id`** |

**Attendee rows do not contain `seat_id`.** To answer “what seat is this person in?”, query **`order_lines`** where **`attendee_id`** matches (or join through **`order_id`** and line index conventions used in your UI).

---

## 10. Check-in

- **Organizer UI:** `GET organizer/events/{event}/attendees/checkin` and related POST routes (`checkin.one`, `checkin.qr`).
- **Service:** `App\Services\EventCheckInService`
  - Validates order status, optional unpaid policy via **`event_settings.allow_unpaid_checkin`**, line states.
  - Updates **`order_lines.checked_in_at`**, syncs **`attendees.registration_status`**, updates **`orders.checkin_count`**, writes **`checkin_logs`**.

---

## 11. Seat inventory states

| DB `venue_seats.status` | Typical meaning |
|-------------------------|-----------------|
| `available` | Sellable / assignable (subject to ticket rules in buyer JSON). |
| `held_online` | Buyer started checkout; short hold (`held_until`). |
| `held_offline` | Manual or unpaid path; longer hold (`held_until`). |
| `sold` | Paid or committed seat. |
| `blocked` | Not for sale / structural block / other-category seats in organizer picker payload. |

---

## 12. Event format and location (metadata)

- **`events.event_format`** and **`location_type`** describe **in person vs virtual vs hybrid** and **where** the event happens.
- **Today**, most **checkout / seat / attendee** code paths do **not** automatically disable the seat map based on `event_format`. Treat this as **product policy** you may enforce later (e.g. hide seat map for `virtual` unless hybrid rules exist).

---

## 13. Routes and primary code locations

| Area | Controller / service | Key paths |
|------|----------------------|-----------|
| Public map | `PublicSeatMapController` | `app/Http/Controllers/PublicSeatMapController.php` |
| Hold & checkout | `CheckoutController` | `app/Http/Controllers/CheckoutController.php` |
| Seat designer | `EventSeatPlannerController` | `app/Http/Controllers/EventSeatPlannerController.php` |
| Attendees / manual / picker | `EventAttendeeController` | `app/Http/Controllers/Organizer/EventAttendeeController.php` |
| Layout & payloads | `SeatPlannerLayoutService` | `app/Services/SeatPlannerLayoutService.php` |
| Check-in rules | `EventCheckInService` | `app/Services/EventCheckInService.php` |
| Map client | `seat-map-viewer.js` | `resources/js/public/seat-map-viewer.js` |
| Named routes | — | `routes/web.php` (search `seat-map`, `checkout`, `seat-design`, `attendees`) |

---

## 14. Configuration knobs

| Config key (examples) | Purpose |
|-----------------------|---------|
| `seating.online_hold_minutes` | Draft order / `held_online` window after public hold. |
| `seating.offline_hold_hours` | Unpaid manual (or offline) seat hold duration. |

See `config/seating.php` if present in your tree.

---

## 15. Related documentation in this repo

- `docs/event-domain-gaps-and-solutions.md` — broader domain notes.
- `docs/tasks/TASK-05-interactive-seat-map-viewer.md`, `TASK-06-seat-hold-api.md`, `TASK-07-checkout-page.md` — historical task specs.
- `schema.md` — generated / maintained schema overview (verify against migrations).

---

## Changelog

| Date | Author | Notes |
|------|--------|-------|
| 2026-04-15 | Platform docs | Initial consolidated flow document. |

When you change checkout, publish sync, or attendee creation, update **§7**, **§5**, and **§9** in the same PR.
