# Event domain — gaps and solutions

## Seated orders vs registration / attendees

**Seated checkout** creates `orders`, `order_lines`, and ties seats on the venue layout. **Registration forms** and **`attendees`** (including website preview registration) are separate flows. There is no automatic merge today: use orders + seats for gate-ready ticketing; use attendees when you rely on the registration module or manual registration. Linking them (e.g. creating an attendee from a paid order) is a future enhancement.

---

Purchase eligibility is driven by **ticket types** only: `TicketType::isPurchasableAt()` (**`is_active`** + **`sales_start_at`** / **`sales_end_at`**). **`hold`** and **`complete`** already validate each selected seat’s ticket type.

**Removed:** event-level **registration window** columns and logic (`registration_opens_at` / `registration_closes_at`), `Event::isRegistrationOpenAt()`, `canAccessPublicSeatMap()`, and the registration-closed page. The public **seat map** is available for published, non-private events; **checkout** uses **ticket type** sales windows only.

---

## How to choose (for implementation)

Reply with selections such as:

```text
1-A, 2-B, 3-A, …
```

---

## Recommended defaults (summary)

If you want a sensible baseline without deciding every row, use this column in the decision log:

| # | Recommended | One-line rationale |
|---|-------------|-------------------|
| 1 | **A** | One `updateEvent()` that matches all organizer-editable fields is easiest to keep complete. |
| 2 | **B** | Event page lists each ticket type and sale status—fixes confusion when windows differ. |
| 3 | **C** | “On sale now” vs “Upcoming” sections match how buyers scan listings. |
| 4 | **C** | Enforce **capacity** on **hold** and again on **complete** so expiry races cannot oversell. |
| 5 | **A** | Document the split until you need check-in or CRM; then move to **B**. |
| 6 | **B** | Minimum feature tests for seat map + **hold** + **complete** catch regressions cheaply. |
| 7 | **D** | Cap inventory on **hold**, re-check on **complete**; add **`quantity_held`** sync (**C**) only if reporting needs it. |
| 8 | **A** | For **seat maps**, minimum-per-order is awkward; hide **min** in seated ticket UI unless you add bundle rules (**C**). |
| 9 | **A** | Hide **requires_approval** until you can ship a real workflow (**C**). |
| 10 | **C** | Publish checks should run whenever the event has ticket types, not only when the **registration** module is toggled. |
| 11 | **C** | Reject **complete** if the event is not **published** or is **cancelled** / **ended**. |
| 12 | **A** | UUID checkout links are normal for magic-link checkout; add **B** if security review requires signed URLs. |

---

## End-to-end flow (organizer → buyer)

1. Organizer configures **ticket types** (including **sales windows**), seat map, publishes the event.
2. Buyer browses the event; **event cards** show **Select seats** when at least one ticket type is purchasable now; otherwise **Tickets not on sale** (tooltip has detail).
3. Buyer opens the map; **`hold`** creates a draft order (ticket rules per seat).
4. **`complete`** re-checks ticket sales windows, then payment / free completion.

---

## Gaps at a glance (what is still left)

| # | In simple terms |
|---|-----------------|
| 1 | **`EventService::updateEvent()`** does not persist every organizer-relevant **`Event`** field. |
| 2 | **Several ticket types** can have different sales windows; the UI summarizes with one message—edge cases may still confuse buyers. |
| 3 | **Public browse** lists all upcoming published events; **cards** reflect ticket sales, but you may still want listing filters or sections. |
| 4 | Event **`capacity`** is not enforced against sold + held seats. |
| 5 | **Registration forms / attendees** vs **seated orders** are not unified. |
| 6 | **Automated tests** are thin for seat map, **`hold`**, and **`complete`**. |
| 7 | Ticket **`quantity_total`** / **`quantity_held`** not enforced on **`hold`** (oversell risk per SKU). |
| 8 | **`min_per_order`** is not enforced in **`hold`** (only **`max_per_order`**). |
| 9 | **`requires_approval`** on ticket types is ignored in checkout. |
| 10 | **Publish** validation for tickets + seat map runs only if the **`registration`** module flag is on the event. |
| 11 | **`complete()`** does not re-check event **`status`** (e.g. unpublished mid-checkout). |
| 12 | **Checkout URLs** use order UUIDs without extra signing/session binding. |

---

## Logical gaps — options per problem

### 1. `EventService::updateEvent()` subset of fields

**Gap:** Organizer-editable columns may be missing from `updateEvent()`’s `$fill`.

| Option | What you get |
|--------|----------------|
| **A** | Expand `$fill` for every organizer-editable column (+ matching requests/views). |
| **B** | Split focused updaters (`updateSchedule`, …) + orchestrator. |
| **C** | Defer; manual checklist only. |

**Recommended:** **A** — Keeps one obvious place to update when new `Event` columns ship; fits most Laravel apps until the service becomes unwieldy (then consider **B**).

---

### 2. Multiple ticket types, different sales windows

**Gap:** `Event::buyerFacingTicketSalesBlockMessage()` picks a single explanatory string when nothing is purchasable; multiple types with different future open times are not fully spelled out on the card.

| Option | What you get |
|--------|----------------|
| **A** | Keep current summary + tooltip; document limitation. |
| **B** | Event page + card: list each ticket type with status / next sales time. |
| **C** | Treat “event on sale” as **any** type purchasable; per-seat tooltips only on the map (already ticket-scoped in **`hold`**). |

**Recommended:** **B** — Buyers understand “VIP opens Tuesday, GA Wednesday” only if the event page spells it out; **A** is acceptable for an early MVP.

---

### 3. Public browse vs ticket sales

**Gap:** Index still lists events that are not on sale; the card shows **Tickets not on sale** instead of hiding the event.

| Option | What you get |
|--------|----------------|
| **A** | Current behavior + optional copy/badge tweaks. |
| **B** | Hide or deprioritize events with no purchasable ticket type. |
| **C** | Two sections: “On sale now” vs “Browse upcoming”. |

**Recommended:** **C** — Preserves discovery for marketing while surfacing what can be bought today; **A** if you want zero listing work.

---

### 4. Event `capacity` not enforced

**Gap:** `capacity` on `events` is not compared to sold + held seats on **`hold`** / **`complete`**.

| Option | What you get |
|--------|----------------|
| **A** | No enforcement; document. |
| **B** | Enforce on **`hold`** (define count: unique seats vs tickets). |
| **C** | **B** + re-check on **`complete`**. |

**Recommended:** **C** — Matches real failure mode: two buyers after hold expiry can otherwise exceed cap.

---

### 5. Registration forms / attendees vs seated orders

**Gap:** Seated checkout and registration/attendee flows can diverge.

| Option | What you get |
|--------|----------------|
| **A** | Document split only. |
| **B** | On **paid/free**, create/update **Attendee** from **Buyer** + lines. |
| **C** | Post-checkout registration step with **`order_id`**. |

**Recommended:** **A** until you need a single check-in or CRM story; then **B** for seated events, or **C** if forms are mandatory and must tie to orders.

---

### 6. Automated tests

**Gap:** Easy to regress **`hold`**, **`complete`**, and seat map behavior.

| Option | What you get |
|--------|----------------|
| **A** | Defer. |
| **B** | Feature tests: seat map **200** for published public event, **`hold`** **422** when ticket not on sale, happy path **`hold`** + optional **`complete`**. |
| **C** | **B** + broader matrix (expired hold, event status if you add checks). |

**Recommended:** **B** — Good ROI before you grow **C**; **A** only if you truly cannot run CI yet.

---

### 7. Ticket inventory (`quantity_total`, `quantity_held`)

**Gap:** **`hold`** does not enforce per–ticket-type caps; **`quantity_held`** not updated on hold.

| Option | What you get |
|--------|----------------|
| **A** | No inventory enforcement beyond physical seats. |
| **B** | Enforce cap on **`hold`** (sold + active holds + cart vs **`quantity_total`**). |
| **C** | **B** + sync **`quantity_held`**. |
| **D** | **B** or **C** + re-check on **`complete`**. |

**Recommended:** **D** with **B**’s rules + **`complete`** re-check; add **C** only if you need the column for dashboards/reports. Skip **A** if **`quantity_total`** is shown to organizers.

---

### 8. `min_per_order` not enforced in `hold`

**Gap:** Only **`max_per_order`** is enforced per ticket type.

| Option | What you get |
|--------|----------------|
| **A** | No enforcement for seated flow; hide/minimize **min** in seated ticket UI. |
| **B** | Enforce in **`hold`** per ticket type in the selection. |
| **C** | Custom bundle rule (specify when chosen). |

**Recommended:** **A** for seat-based selection; use **B** if you treat “order” as a cart of same-type seats and organizers rely on **min**.

---

### 9. `requires_approval` ignored

**Gap:** Flag on **TicketType** has no checkout behavior.

| Option | What you get |
|--------|----------------|
| **A** | Hide flag in organizer UI until implemented. |
| **B** | **422** on **`hold`** or **`complete`** with clear message. |
| **C** | Full approval workflow + payment timing. |

**Recommended:** **A** — Avoids promising a flow you do not enforce; **B** if the flag must stay visible for legacy data.

---

### 10. Publish rules gated on `registration` module

**Gap:** Ticket + published seat map checks in **`validateBeforePublish()`** only if **`registration`** ∈ **`modules`**.

| Option | What you get |
|--------|----------------|
| **A** | Keep module-gated behavior. |
| **B** | If **any** ticket type exists, require tickets + published layout when **seat_enabled**. |
| **C** | Run checks if **registration** module **or** any ticket type exists. |

**Recommended:** **C** — Stops “module off → publish broken sellable event” holes while keeping **registration**-module checks when that module is on.

---

### 11. `complete()` vs event `status`

**Gap:** **`hold`** requires **published** event; **`complete`** does not re-check if status changed.

| Option | What you get |
|--------|----------------|
| **A** | No change. |
| **B** | **422** if `event.status !== 'published'`. |
| **C** | **B** + block **cancelled** / **ended** explicitly if used. |

**Recommended:** **C** — Aligns payment with lifecycle; **B** if you never set **cancelled**/**ended** on live events.

---

### 12. Checkout URLs (order UUID)

**Gap:** `/checkout/{order}` is guessable / shareable without extra protection.

| Option | What you get |
|--------|----------------|
| **A** | Accept; document magic-link model. |
| **B** | Signed URL / token from **`hold`** response. |
| **C** | Session-bound **`hold`** (limits email handoff unless combined with auth). |

**Recommended:** **A** for typical consumer ticketing; **B** for stricter threat models or enterprise procurement.

---

## Related code (quick reference)

| Area | Location |
|------|----------|
| Ticket purchasability | `app/Models/TicketType.php` — `isPurchasableAt()`, `buyerFacingSalesBlockReason()` |
| Event-level ticket summary | `app/Models/Event.php` — `hasPurchasableTicketTypeAt()`, `buyerFacingTicketSalesBlockMessage()`, `ticketTypes()` |
| Seat map | `app/Http/Controllers/PublicSeatMapController.php` |
| Hold / complete | `app/Http/Controllers/CheckoutController.php` |
| Publish | `app/Services/EventValidationService.php` — `validateBeforePublish()` |
| Event updates / browse | `app/Services/EventService.php` — `updateEvent()`, `publicBrowseEvents()` |
| Public event page | `app/Http/Controllers/EventController.php` — `publicShow()`, `preview()` |
| Routes | `routes/web.php` — `checkout.*`, public event routes |

---

## Decision log

| # | Your option | Notes |
|---|-------------|-------|
| 1 | | |
| 2 | | |
| 3 | | |
| 4 | | |
| 5 | | |
| 6 | | |
| 7 | | |
| 8 | | |
| 9 | | |
| 10 | | |
| 11 | | |
| 12 | | |

You can pre-fill the first column with the **Recommended defaults** above, then adjust any row.
