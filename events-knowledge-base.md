# Azenia Platform — Events Knowledge Base

This file captures the full business context, logic, and rules for the events domain. Use this as a reference before touching any event-related feature.

---

## What Is an Event?

An event on Azenia is the top-level entity that an **Event Organizer** creates, configures, and operates. It combines:

- A public-facing event website (landing page, registration, agenda, sponsors, speakers)
- A ticketing and seating system (general admission + reserved seating)
- An attendee management system (orders, payments, check-in)
- An organizer dashboard (configuration, publishing, operations)

Everything — tickets, seats, attendees, orders, discount codes, venue designs — belongs to an event.

---

## Who Creates Events?

Only **Event Organizers** create events. Platform Admins can view all events for support but do not create them. Attendees have no access to the organizer dashboard.

---

## Event Lifecycle (End to End)

```
1. Organizer creates event (wizard)
        ↓
2. Organizer configures event details and public website (Event Design)
        ↓
3. Organizer creates ticket types (Registration module)
        ↓
4. Organizer designs venue and maps seats to ticket types (Venue Designer)
        ↓
5. Organizer previews public event page
        ↓
6. Organizer publishes event (publish validation must pass)
        ↓
7. Attendee visits public event URL → clicks Register
        ↓
8. Attendee goes through 3-step purchase flow:
        Step 1: Tickets & Seats
        Step 2: Attendee Details
        Step 3: Checkout & Payment
        ↓
9. Order created → payment status assigned → seats/inventory updated → emails + QR sent
        ↓
10. Organizer manages orders and follows up on unpaid orders
        ↓
11. Event day: check-in via QR scan or manual search
```

---

## Event Modules (Driven by Wizard Selections)

The wizard selections in Step 1 are not decorative. They directly control what the organizer sees in their dashboard and what tabs appear on the public event site.

| Module | Dashboard Impact | Public Site Impact |
|---|---|---|
| Registration | Enables Tickets, Orders, Attendees, Check-in | Register button, ticket selection flow |
| Fundraising | Enables fundraising sub-modules | Donate tab |
| Expo | Enables exhibitor management | Exhibitors tab |
| Sessions / Main Stage | Enables agenda/session management | Agenda tab |
| Networking | Enables networking content | Networking tab |

**Rule:** Modules not selected during creation are not active. Do not render them in the dashboard nav or public site.

---

## Ticket Types — What You Need to Know

There are two fundamental ticket behaviors:

### General Admission (GA)
- Quantity-based inventory
- No seat selection required
- Attendee picks a quantity, not a seat

### Reserved Seating
- Seat-selection toggle must be enabled on the ticket type
- Attendee must pick specific seats during checkout
- Seats are mapped to ticket types via the Venue Designer
- Reserved-seat tickets **cannot go live** unless they are mapped to active seat inventory
- All seats mapped to a ticket type share the same price (no per-seat price overrides in MVP)

### Mixed Orders
A single order can contain both GA and reserved seating ticket types. This is a core supported scenario — not an edge case.

---

## Real-Time Seat Locking

This is critical to get right. Two different hold models exist:

### Online Checkout Hold (10 minutes)
- When an attendee selects reserved seats, they are locked for **10 minutes** server-side
- A visible countdown timer is shown to the attendee
- If the hold expires before payment, reserved seats are released from the cart
- GA tickets in the same cart remain — attendee must reselect seats and continue
- Hold must be enforced server-side — browser refresh cannot extend or abuse the timer

### Offline Payment Hold (48 hours)
- When attendee chooses cash or check, seats are held for **48 hours**
- After 48 hours with no payment, order status automatically becomes `Expired`
- Expired orders release seats back to inventory
- Organizer can manually extend the hold, mark as paid, or resend payment reminders

---

## Order Status Model

| Status | When it applies |
|---|---|
| `Draft` | Order started but not completed |
| `Pending Payment` | Offline (cash/check) order created, awaiting payment |
| `Paid` | Stripe card payment captured, or organizer manually marked paid |
| `No Payment Required` | Free/zero-dollar order |
| `Expired` | Offline unpaid order, 48-hour window passed |
| `Cancelled` | Organizer cancelled the order |
| `Refunded` | Full refund issued |
| `Partially Refunded` | Partial refund on specific ticket line items |

**Check-in eligibility:** Only orders with status `Paid` or `No Payment Required` can be checked in. `Pending Payment` and `Expired` orders are blocked.

---

## Attendee Details — Buyer vs Attendee

These are separate records. One buyer can purchase multiple tickets for multiple attendees.

**Buyer fields:** First Name, Last Name, Email, Phone, Address

**Attendee fields:** First Name, Last Name, Email (required in send-to-guests mode), Phone, Address

**Two delivery modes:**
1. **Send to me** — buyer receives all confirmations and QR codes for the whole order
2. **Send to guests** — each attendee receives their own email with ticket details and shared QR code

**Final rule (regardless of mode):** Both buyer AND all attendees on the order receive ticket details and the QR code.

---

## QR Code Model

- One QR code per **order** (not per attendee)
- QR code can be scanned multiple times — once per ticket quantity on the order
- Example: Order has 4 tickets → QR can be scanned 4 times (group can arrive separately)
- After all 4 are checked in → scanning shows "All attendees for this order are already checked in"

---

## Check-In Flow

1. Scan order QR code → opens the order record
2. Check-in associate sees the order, attendee names, and remaining check-in count
3. Associate selects how many are checking in right now (partial group support)
4. Associate verifies names/IDs
5. System records check-in with timestamp, quantity, and staff user

**Search-based check-in (when QR is unavailable):**
- Search by first name, last name, phone, or combinations
- Supports partial matches
- Phone number search uses normalized formatting
- Searches across both buyer records AND attendee records

---

## Payment Methods

| Method | Order Status After | Seat Status |
|---|---|---|
| Stripe card | `Paid` | Permanently reserved |
| Cash | `Pending Payment` | Held for 48 hours |
| Check | `Pending Payment` | Held for 48 hours |
| Free (zero-dollar) | `No Payment Required` | Confirmed |

---

## Refund Rules

- Refunds are tied to specific ticket line items, not to raw dollar amounts
- Full refund: if no attendees on the order have checked in, all seats/inventory are released
- Partial refund: only the refunded ticket line items release inventory
- If any attendee has already checked in, full refund is blocked (requires admin override)
- Partial refund is only allowed for attendees/tickets not yet checked in

---

## Event Website (Public-Facing)

The public event site is built inside **Event Design** in the organizer dashboard.

**What the organizer controls:**
- Rich text About/Description content
- Hero/header image and event card image
- Theme/template selection
- Visible navigation tabs: About, Agenda, Sponsors, Speakers, Exhibitors, Donate, Venue Map

**Data sync rule:** Content entered in other modules auto-populates the relevant website tab. The organizer does NOT enter the same data twice:
- Agenda tab ← sessions module
- Sponsors tab ← sponsors module
- Speakers tab ← speakers module
- Exhibitors tab ← expo module

**Public contact display:** Organizer name and support email are shown on the public event page. Phone is optional.

---

## Venue Designer

- Accessed from Event Design → Setup Tickets sub-tab
- Must be functionally equivalent to the prior Azenia seating tool at `seatingplansoftware.pages.dev`
- Organizer creates sections, rows, and seats with drag-and-drop
- Seats/sections are assigned to specific ticket types
- Layout changes stay in **draft** until explicitly published
- If tickets are already on sale, destructive layout changes must show a warning
- Existing sold seat assignments must never be broken by layout edits

---

## Pricing Display Rule

The public event page shows a **price range** (min–max across ticket types), not just the cheapest ticket price.

---

## MVP Limitations (Do Not Build These)

- Multi-day seating variations (different seating charts per day) — not in MVP
- Waitlist — not in MVP
- Organization containers with multiple users — future
- White labeling / custom domains — future
- Custom attendee questions (dietary restrictions, company, etc.) — future
- Attendee account creation — not required in MVP purchase flow

---

## Key Rules Summary (Quick Reference)

1. Attendees do not need to log in to browse or purchase
2. Reserved-seat tickets cannot go live without active seat mapping
3. Seat prices are at the ticket-type level — no per-seat price overrides
4. One QR code per order, reusable up to the ticket quantity
5. Online seat hold = 10 minutes (server-side enforced)
6. Offline payment hold = 48 hours then auto-Expired
7. Only Paid or Free orders can check in
8. Slug is locked after creation — changing event name does not change the URL
9. Preview always works — publish has validation requirements
10. Module selections from wizard are the source of truth for dashboard and public site structure
