# TASK-10 — Organizer Dashboard: Live Ticket & Revenue Counters

## Overview
The organizer event dashboard currently shows `totalAttendees = 0` and `ticketsSold = 0` as hard-coded placeholders (see `routes/web.php` comment). This task wires real counts from the `orders` and `order_lines` tables and adds a simple revenue figure.

## Prerequisites
- TASK-06 complete (`Order`, `OrderLine` models exist)
- At least one completed order exists in the system to verify

## Acceptance Criteria
- [ ] Dashboard shows: tickets sold, total attendees, gross revenue
- [ ] Counts only include `orders` with `status` in `['paid', 'free']`
- [ ] Revenue shown in dollars (cents / 100, formatted)
- [ ] Stats update on page load (no caching needed for now)

---

## Step 1 — Update Route / Controller Data

**Modify:** `routes/web.php` (or move logic to `EventController::dashboard()`):

Current placeholder:
```php
'totalAttendees' => 0,  // TODO: wire orders
'ticketsSold'    => 0,  // TODO: wire orders
```

Replace with:
```php
$completedOrders = \App\Models\Order::where('event_id', $event->id)
    ->whereIn('status', ['paid', 'free'])
    ->get(['id', 'total_cents']);

$ticketsSold = \App\Models\OrderLine::whereIn('order_id', $completedOrders->pluck('id'))
    ->where('status', 'active')
    ->count();

$grossRevenueCents = $completedOrders->sum('total_cents');
```

Pass to view:
```php
'totalAttendees'    => $completedOrders->count(),
'ticketsSold'       => $ticketsSold,
'grossRevenueCents' => $grossRevenueCents,
```

---

## Step 2 — Update Dashboard View

**Modify:** `resources/views/events/dashboard.blade.php`

Update the stats cards to show real values:

```blade
<!-- Tickets Sold -->
<div class="stat-card">
    <p class="stat-label">Tickets Sold</p>
    <p class="stat-value">{{ number_format($ticketsSold) }}</p>
</div>

<!-- Total Orders / Attendees -->
<div class="stat-card">
    <p class="stat-label">Orders</p>
    <p class="stat-value">{{ number_format($totalAttendees) }}</p>
</div>

<!-- Gross Revenue -->
<div class="stat-card">
    <p class="stat-label">Gross Revenue</p>
    <p class="stat-value">${{ number_format($grossRevenueCents / 100, 2) }}</p>
</div>
```

---

## Step 3 — Seat Availability Summary (Optional Enhancement)

Add a small "Seat Availability" row to the dashboard showing how many seats are available vs sold:

```php
$venueLayout = $event->venueLayout;
$seatStats = $venueLayout
    ? $venueLayout->seats()
        ->selectRaw('status, count(*) as total')
        ->groupBy('status')
        ->pluck('total', 'status')
        ->toArray()
    : [];
```

Pass `$seatStats` to the view and render:
```
Available: 200   Held: 3   Sold: 47   Total: 250
```

---

## Step 4 — Add Manage Orders Link

**Modify:** `resources/views/events/dashboard.blade.php`

Add an "Orders" card/link pointing to a future orders management page (can link to `#` for now with a "coming soon" tooltip, or implement a basic read-only orders list).

Basic orders list view (optional, simple):
- `GET /event/{event}/orders` → new `Organizer\OrderController::index()`
- Table: order number, buyer name, email, seats, total, status, date
- Read-only, no actions needed for this task

---

## Files Summary

| Action | File |
|--------|------|
| Modify | `routes/web.php` or `app/Http/Controllers/EventController.php` |
| Modify | `resources/views/events/dashboard.blade.php` |
