# Event Module Audit (PRD vs Tracking Verification)

**Audit date:** 2026-04-20  
**Scope:** Event Module only (event creation, design, registration/ticketing, seating, orders, checkout, attendee management, check-in, notifications, and event-related DB).

---

## Important note about `Azenia_PRD_Tracking.md`

This tracking file currently appears to be a **verbatim PRD-style document** and **does not contain any status markers** in the required formats:

- `[x]` implemented
- `[ ]` missing
- `[~]` partial
- `[!]` issue

No equivalent checkbox glyphs (`☑/☐`) or status labels were found either.

**Result:** There are **no “marked items” to validate** as “wrongly marked” vs reality. The sections below therefore reflect **PRD verification against code** (Event Module) and identify mismatches/partials/missing based on the codebase.

---

## SECTION 1: ❌ Wrongly Marked Items

- **None — tracking file contains no `[x]` items to verify.**

---

## SECTION 2: ⚠️ Partial Features (PRD vs code)

- **Attendee flow step model is not fully PRD-shaped as a single routed wizard**
  - **PRD ref:** 13 (Tickets & Seats → Attendee Details → Checkout)
  - **Observed:** Seat/ticket selection occurs on seat-map/virtual-tickets pages; checkout is a separate page. (Now routed through a dedicated `/checkout/{order}/attendees` step before payment, matching PRD step naming.)

- **Hold expiration behavior (GA persists, seats removed) may be incomplete**
  - **PRD ref:** 15.1.2
  - **Observed:** Reserved seats are released on expiration; GA can persist in the draft order when seats expire.

---

## SECTION 3: ❌ Still Missing Features (PRD vs code)

- **No remaining “Section 2 missing features” from the prior audit**
  - Those items were implemented after approval (server-side online holds, 10-minute default, payment link action, orders UI actions, event design visible tabs UI, ticket drawer, wizard subdomain-first preview).

Other PRD requirements may still be missing (not exhaustive) but are outside the former “Missing Features” list, e.g. full Attendee Details step as a distinct route with per-attendee required fields.

---

## SECTION 4: 🔄 Flow Issues (PRD vs actual flow)

- **Ticket + seat selection vs checkout flow separation**
  - **PRD expectation:** Single cohesive 3-step attendee flow with consistent step labels.
  - **Actual:** Seat-map selection and checkout are separate pages; flow now routes through a dedicated Attendee Details step before checkout.

- **Organizer Registration “Open Venue Designer” link**
  - **PRD ref:** 10.1
  - **Observed:** Registration “Set Up Tickets” page routes “Open Venue Designer” to the organizer seat designer (`/event/{event}/seat-design`).

---

## SECTION 5: ✅ Correctly Implemented (PRD vs code)

- **Event creation wizard with conditional fundraising step** (PRD 5)
- **Publish readiness/validation with ticket + seating prerequisites** (PRD 26)
- **Ticket types with seat toggle, inventory windows, min/max, fee model** (PRD 11)
- **Mixed GA + reserved seating in one order** (PRD 11.1.4 / 14)
- **Discount codes (percent/fixed; ticket-specific vs order-wide)** (PRD 12)
- **Checkout payment methods: Stripe + offline (cash/check) + free orders** (PRD 17)
- **Order-level QR code + partial check-in + unpaid check-in gating** (PRD 18 / 21 / 22)
- **Audit logs + check-in logs for operational traceability** (PRD 25)
- **Orders action menu coverage now includes change ticket, reassign seat, apply payment, send payment link** (PRD 19.1.3)
- **Event Design tab visibility configuration for website tabs** (PRD 9.1.1)
- **Reserved seat online holds enforced server-side for the hold window** (PRD 15.1.1)
- **Wizard subdomain-first URL preview when `EVENT_PUBLIC_BASE_DOMAIN` is configured** (PRD 5.1.3 / 26.1.1)


