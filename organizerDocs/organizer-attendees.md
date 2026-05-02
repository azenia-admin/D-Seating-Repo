# Organizer — Attendees Module

Covers: Orders · Manual Order Entry · Check-In

Left nav: `Attendees → Orders` · `Attendees → Add Attendees` · `Attendees → Check In`

---

## 1. Orders

The main operational table for all ticket orders — both online purchases and manually created orders.

### Orders Table Columns

| Column | Notes |
|---|---|
| Buyer Name | Person who placed the order |
| Buyer Email | — |
| Date | Order creation date |
| Quantity | Total tickets in the order |
| Total Amount | Order total after fees and discounts |
| Payment Status | Paid / Pending / Free / Expired / Cancelled / Refunded |
| Order ID | Unique identifier |
| Due Payment | Outstanding balance if any |
| Discount Code | Code applied if any |
| Order Type | Online / Offline (manual) |

---

### Expanded Order Detail View

Clicking an order row expands it to show registration-level detail:

- Holder/attendee names
- Holder/attendee emails
- Registration/ticket type for each line
- Registration ID per line
- Amount paid
- Payment status
- Registration status (Registered / Checked In / Cancelled / Refunded)
- Check-in count (e.g. `2/4 checked in`)

---

### Order Actions Menu (Three-Dot Menu Per Row)

| Action | Notes |
|---|---|
| Edit buyer info | Update buyer name, email, phone, address |
| Edit attendee names and emails | Update individual attendee details on the order |
| Reassign seats | Move attendee to another available seat — must be mapped to same ticket type |
| Change ticket type | Recalculates order balance — balance due shown if new type costs more |
| Mark as Paid | For cash/check offline orders — permanently reserves seats |
| Apply / Adjust payment | Manual payment adjustment |
| Send payment link | Resend payment follow-up to buyer |
| Cancel order | Sets status to Cancelled — order stays in system for audit, not hard-deleted |
| Refund order | Full or partial — see refund rules below |

---

### Order Status Model

| Status | Meaning |
|---|---|
| `Draft` | Order started but not completed |
| `Pending Payment` | Offline order created, awaiting cash/check payment |
| `Paid` | Stripe payment captured or manually marked paid |
| `No Payment Required` | Free / zero-dollar order |
| `Expired` | Offline unpaid order — 48-hour window passed, auto-transitioned |
| `Cancelled` | Cancelled by organizer |
| `Refunded` | Fully refunded |
| `Partially Refunded` | Specific line items refunded |

---

### Offline Payment Workflow

1. Attendee selects cash or check at checkout → order created as `Pending Payment`
2. Seats held for **48 hours**
3. Organizer receives payment in person/externally
4. Organizer opens order → clicks **Mark as Paid**
5. Status changes to `Paid` → seats permanently reserved → confirmation email can be resent

If 48 hours pass without payment:
- System auto-transitions order to `Expired`
- Seats released back to inventory
- Order remains in the system (not deleted) for audit

Organizer can also:
- Extend the hold manually
- Keep seats manually blocked
- Resend payment reminder

---

### Order Editing & Recalculation Rules

| Edit Action | System Behavior |
|---|---|
| Change to higher-priced ticket type | Shows balance due on order |
| Change to lower-priced ticket type | Organizer may issue refund or manual credit |
| Reassign seat | Only to another available seat mapped to the same ticket type |
| Change ticket type | Must revalidate seat compatibility and price difference |

---

### Refund Rules

- Refunds are tied to **specific ticket line items** — not raw dollar amounts
- **Full refund:** If no attendee has checked in and event has not started → seats and inventory released
- **Partial refund:** Organizer chooses which line items to refund → only those lines release inventory
- **If any attendee has checked in:** Full refund is blocked by default — requires admin override
- Partial refund only allowed for ticket lines where the attendee has **not** yet checked in
- Stripe orders: full or partial refund processed via Stripe
- Cash/check orders: manual adjustment (no automatic refund processing)

---

## 2. Add Attendees (Manual Order Entry)

Used when organizer or staff needs to register someone without them going through the public checkout.

### Manual Entry Fields

- Buyer first name, last name, email, phone, address
- Ticket type selection
- If reserved seating ticket: **organizer must select the seat** before completing the registration
- Payment details: Paid now (mark as paid) OR Pending (offline payment)

### Rules for Manual Orders

- Manual offline unpaid orders follow the same **48-hour expiration** logic as online offline orders
- Exception: if organizer marks the order paid at time of creation → no expiration applies
- Reserved seating manual orders require seat selection before the registration is completed — organizer cannot skip this
- Manual orders appear in the Orders table exactly like online orders, with Order Type = `Offline`

---

## 3. Check In Attendees

Event-day screen used by organizer, managers, or invited team members to check attendees in.

### Method 1 — QR Code Scan

1. Scan the shared order QR code
2. System opens the corresponding order record
3. Check-in associate sees:
   - All attendees on the order
   - Names for ID verification
   - Remaining check-in count (e.g. `2 of 4 remaining`)
4. Associate selects how many are checking in right now (supports partial group arrival)
5. System records check-in, decrements remaining count
6. QR remains active until all ticket quantities are checked in

**When QR is fully used:**
System displays: *"All attendees for this order are already checked in."*
No further check-in allowed without manual override.

---

### Method 2 — Manual Search

Used when the attendee does not have the QR code.

| Search Input | Notes |
|---|---|
| First name | Partial match supported |
| Last name | Partial match supported |
| Phone number | Normalized format matching (e.g. with/without country code) |
| Combinations | First + last, name + phone, etc. |

Search spans **both** buyer records AND attendee records — because either the buyer or a guest attendee may be the person physically arriving.

---

### Check-In Payment Gate

| Order Status | Can Check In? |
|---|---|
| `Paid` | ✅ Yes |
| `No Payment Required` | ✅ Yes |
| `Pending Payment` | ❌ No — organizer must resolve payment first |
| `Expired` | ❌ No |
| `Cancelled` | ❌ No |

---

### Check-In Audit Trail

Every check-in action is logged with:
- Order ID
- Number of attendees checked in this action
- Timestamp
- Staff user who performed the check-in (if available)

Order record shows cumulative count at all times: e.g. `1/4 checked in`, `3/4 checked in`.

---

## Important Rules

- Cancelled orders stay in the system — they are never hard-deleted (audit trail)
- Seat inventory is only permanently reserved after order status is `Paid` or `No Payment Required`
- Check-in eligibility is always checked server-side — client cannot bypass the payment gate
- Search for check-in spans buyers AND attendees — do not query only one table
- Partial group check-in is a core supported feature — do not require all attendees in an order to check in at the same time
