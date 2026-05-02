# Organizer — Registration Module

Covers: Ticket Types · Pricing · Discount Codes · Fees · Seat Selection Toggle

---

## Overview

The Registration module is where the organizer configures everything related to tickets, pricing, and discount codes. It is enabled only if **Registration** was selected during the event creation wizard.

Left nav: `Registration → Ticket Types` and `Registration → Discount & Access Codes`

---

## Ticket Types

### Creating a Ticket Type

Organizer opens a side panel/drawer to create or edit a ticket type. Each ticket type has the following fields:

| Field | Rules |
|---|---|
| Ticket Name | required, string |
| Description | optional |
| Price | required, decimal — set to 0 for free tickets |
| Total Quantity Available | required, integer — controls inventory |
| Sales Start Date & Time | required |
| Sales End Date & Time | required, must be after sales start |
| Visibility | Public / Hidden / Invite-only |
| Min Purchase Quantity | optional |
| Max Purchase Quantity | optional |
| **Enable Seat Selection** | required toggle — determines GA vs Reserved behavior |

---

### The Seat Selection Toggle — Critical Field

This toggle changes how the ticket behaves completely.

| Toggle State | Ticket Behavior | Attendee Experience |
|---|---|---|
| **Off** (default) | General Admission — quantity-based | Attendee picks a quantity, no seat map shown |
| **On** | Reserved Seating — seat-based | Attendee must pick specific seats from venue map |

**Rules when Seat Selection is ON:**
- Ticket type cannot go live unless it is mapped to active seat inventory in the Venue Designer
- All seats mapped to this ticket type share the same price — no per-seat price overrides in MVP
- Attendee must select the exact number of seats matching their ticket quantity — partial selection not allowed

---

### Ticket Type — Pricing Rules

- Price is set at the ticket type level only
- If seat selection is enabled: every seat in that ticket type costs the same price
- Seat-level price overrides are **not supported in MVP**
- Free tickets: set price to 0 — they still create an order and generate a QR code

---

### Ticket Availability Rules

| Condition | Public Behavior |
|---|---|
| Sales start date not reached yet | Ticket not shown publicly |
| Sales end date passed | Ticket not shown publicly |
| Quantity sold out | Ticket shown as sold out or hidden |
| Visibility = Hidden | Not shown publicly (organizer can still use for manual orders) |

**Register button on public site is disabled when:**
- No purchasable public ticket types exist
- All public ticket types are sold out
- Sales window has closed for all ticket types

---

### Mixed Event Support

A single event can have **both GA and reserved seating ticket types**. A single attendee order can contain multiple ticket types (e.g. 2 reserved seats + 1 GA add-on). This is a core supported scenario — not an edge case.

---

### Ticket Fees

Organizer can configure a fee applied per order.

| Setting | Options |
|---|---|
| Fee type | Percentage of order total |
| Fee absorbed by | Organizer (fee comes out of revenue) OR Buyer (added on top at checkout) |

Fee configuration flows through to:
- Checkout order summary shown to attendee
- Order total in organizer's Orders table

---

## Discount & Access Codes

### Creating a Discount Code

| Field | Rules |
|---|---|
| Code name/value | required, string — this is what the attendee types at checkout |
| Discount type | Percentage (%) or Fixed Amount ($) |
| Application scope | Whole order OR Specific ticket types |
| Applicable ticket types | Required if scope = specific ticket types |
| Validity dates | optional |
| Usage limit | optional |

---

### Discount Behavior in Mixed Orders

| Scenario | Behavior |
|---|---|
| Code applies to whole order | All eligible line items in the order are discounted |
| Code applies to specific ticket types | Only those ticket line items are discounted |
| Order has GA + reserved seats, code is for GA only | Only GA line items discounted — reserved seat lines untouched |

**Rule:** Discounts must never be applied to ineligible line items even if they are in the same order.

---

### Discount at Checkout

- Attendee enters the code in the Checkout step
- Order summary updates immediately to reflect the discount
- Invalid or expired codes show an error — do not proceed silently

---

## Organizer Checklist — Registration Module

Before publishing, the organizer should have:

- [ ] At least one ticket type created
- [ ] If reserved seating ticket exists → it must be mapped in the Venue Designer
- [ ] Sales start/end dates set correctly
- [ ] Fee configuration set (absorbed or passed through)
- [ ] Discount codes created if needed

---

## Important Rules

- Ticket types are tied to one event only — they are not reusable across events
- Changing a ticket type's seat selection toggle after orders exist requires caution — seat mapping must remain valid
- Reserved-seat tickets cannot be published without active seat inventory mapping
- A ticket type with no quantity set (unlimited) is not supported in MVP — quantity is required
- Price is always in the event's configured currency — no multi-currency in MVP
