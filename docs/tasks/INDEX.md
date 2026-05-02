# Seat Planner & Buyer Flow — Task Index

## Execution Order

Tasks must be done in order within each phase. Phases 0–2 are setup prerequisites; Phases 3–5 are the live purchase flow.

```
Phase 0 — Pricing Setup (prerequisite)
  TASK-00  Admin creates global seat category templates
  TASK-01  Organizer manages ticket types + prices per event
  TASK-02  Organizer picks category templates, links to ticket types

Phase 1 — Publish Pipeline
  TASK-03  Sync venue_seats when organizer publishes layout
  TASK-04  Enrich public seat map API payload (category name + price)

Phase 2 — Buyer Seat Selection
  TASK-05  Interactive seat map viewer (clickable seats + selection panel)

Phase 3 — Hold & Checkout
  TASK-06  Seat hold API + Order / Buyer / OrderLine models
  TASK-07  Checkout page (buyer info + Stripe payment)
  TASK-08  Order confirmation page + email

Phase 4 — Maintenance & Analytics
  TASK-09  Release expired seat holds (scheduled command)
  TASK-10  Organizer dashboard live counters

Phase 5 — PRD MVP Gap Sprint
  TASK-11  PRD MVP gap sprint (prioritized checklist)
```

---

## Task Files

| Task | Title | Key Files Touched |
|------|-------|-------------------|
| [TASK-00](TASK-00-seat-category-templates.md) | Admin: Global Seat Category Templates | `seat_category_templates` migration, `SeatCategoryTemplate` model, admin CRUD |
| [TASK-01](TASK-01-organizer-ticket-types.md) | Organizer: Ticket Types Management | `Organizer\TicketTypeController`, ticket-types views |
| [TASK-02](TASK-02-organizer-seat-categories.md) | Organizer: Seat Categories Setup | `Organizer\SeatCategoryController`, seat-categories view |
| [TASK-03](TASK-03-venue-seats-sync-on-publish.md) | Sync venue_seats on Publish | New migration (nullable `venue_object_id`), `SeatPlannerLayoutService`, `VenueSeat` model |
| [TASK-04](TASK-04-public-seat-map-payload.md) | Enrich Public Seat Map Payload | `SeatPlannerLayoutService::publishedPayloadForBuyers`, `seat-map-viewer.js` |
| [TASK-05](TASK-05-interactive-seat-map-viewer.md) | Interactive Seat Map Viewer | `seat-map-viewer.js`, `seat-map.blade.php` |
| [TASK-06](TASK-06-seat-hold-api.md) | Seat Hold API + Models | `Order`, `OrderLine`, `Buyer` models, `CheckoutController::hold` |
| [TASK-07](TASK-07-checkout-page.md) | Checkout Page | `CheckoutController::show/complete`, `checkout.blade.php`, Stripe |
| [TASK-08](TASK-08-order-confirmation.md) | Order Confirmation + Email | `checkout-confirmation.blade.php`, `OrderConfirmed` Mailable |
| [TASK-09](TASK-09-seat-hold-cleanup.md) | Release Expired Seat Holds | `ReleaseExpiredSeatHolds` command, scheduler |
| [TASK-10](TASK-10-organizer-dashboard-counters.md) | Organizer Dashboard Counters | `dashboard.blade.php`, event route data |
| [TASK-11](TASK-11-prd-mvp-gap-sprint.md) | PRD MVP Gap Sprint | PRD-driven cross-cutting tasks |

---

## Data Flow Diagram

```
Admin creates:
  seat_category_templates  (VIP, General — no price)

Organizer does:
  1. Create ticket_types with price_cents  → TASK-01
  2. Pick templates + link to ticket types → TASK-02
  3. Design seat layout in Konva editor
  4. Publish → venue_seats synced          → TASK-03

Buyer does:
  1. Visit /e/{slug}/seats
  2. See interactive seat map              → TASK-05
  3. Click seats (data from payload)       → TASK-04
  4. POST /e/{slug}/seats/hold             → TASK-06
     → Order(draft) + OrderLines created
     → venue_seats.status = held_online
  5. Fill buyer info + pay                 → TASK-07
     → venue_seats.status = sold
     → Order.status = paid/free
  6. Confirmation page + email             → TASK-08

Background:
  Schedule: seats:release-expired-holds   → TASK-09
  Dashboard shows real counts             → TASK-10
```

---

## Environment Variables Required

```
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_FROM_ADDRESS=noreply@yourdomain.com
```
