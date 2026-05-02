# TASK-04 — Enrich Public Seat Map API Payload

## Overview
`PublicSeatMapController::data()` currently returns `seats` with only `id`, `seat_ref`, `x_pos`, `y_pos`, `status`, `seat_category_id`, and `is_open_space`. The seat selection UI (TASK-05) needs the category name, colour, and price for each seat so it can render tooltips and the selection panel without extra API calls.

## Prerequisites
- TASK-03 complete (`venue_seats` rows are populated after publish)
- TASK-01/02 complete (seat categories have `ticket_type_id` with `price_cents`)

## Acceptance Criteria
- [ ] Public `/e/{slug}/seats/data` JSON includes `category_name`, `category_color`, `price_cents` per seat
- [ ] `price_cents` is `null` for seats with no linked ticket type (organizer hasn't priced them yet)
- [ ] Payload also includes event-level metadata: `currency` (default `USD`), `hold_expires_minutes` (15)
- [ ] Private/unpublished events still return 403/404

---

## Step 1 — Update `publishedPayloadForBuyers()` in SeatPlannerLayoutService

**Modify:** `app/Services/SeatPlannerLayoutService.php`

Change the seats query to eager-load the category + ticket type:

```php
$seats = $layout->seats()
    ->with(['seatCategory.ticketType'])
    ->get(['id', 'seat_ref', 'x_pos', 'y_pos', 'status', 'seat_category_id', 'is_open_space'])
    ->map(static fn ($s) => [
        'id'             => $s->id,
        'seat_ref'       => $s->seat_ref,
        'x_pos'          => (float) $s->x_pos,
        'y_pos'          => (float) $s->y_pos,
        'status'         => $s->status,
        'is_open_space'  => (bool) $s->is_open_space,
        'category_id'    => $s->seat_category_id,
        'category_name'  => $s->seatCategory?->name,
        'category_color' => $s->seatCategory?->color_hex,
        'price_cents'    => $s->seatCategory?->ticketType?->price_cents,
        'ticket_type_id' => $s->seatCategory?->ticket_type_id,
    ])
    ->all();
```

Change the return value:
```php
return [
    'layout'               => $decoded,
    'seats'                => $seats,
    'currency'             => 'USD',
    'hold_expires_minutes' => 15,
];
```

---

## Step 2 — Add Missing Relations to SeatCategory Model

**Modify:** `app/Models/SeatCategory.php` — ensure the following relation exists (may already be added in TASK-02):

```php
public function ticketType(): BelongsTo
{
    return $this->belongsTo(TicketType::class, 'ticket_type_id');
}
```

---

## Step 3 — Update seat-map-viewer.js Colour Logic

**Modify:** `resources/js/public/seat-map-viewer.js`

The current `statusColor(status)` function returns a fixed green for available seats. Update `renderSeatOverlay` to use `category_color` from the payload when status is `available`, falling back to green:

```js
function seatFillColor(seat) {
    switch (seat.status) {
        case 'sold':         return '#b91c1c';
        case 'held_online':
        case 'held_offline': return '#c2410c';
        case 'blocked':      return '#64748b';
        default:             return seat.category_color || '#15803d';
    }
}
```

Update the `Konva.Circle` construction in `renderSeatOverlay` to use `seatFillColor(s)`.

Also attach `seat` data to the Konva node for use in TASK-05 click handlers:
```js
new Konva.Circle({
    // ...
    name: 'seat-dot',
    id: s.id,
}).setAttr('seatData', s);
```

---

## Step 4 — Public Event Page: Show "View Seat Map" Link

**Modify:** `resources/views/public/event.blade.php`

Show a "Select Seats" or "View Seat Map" button only if the event has a published seat map (`$event->venueLayout?->published_json !== null`).

Pass a `hasSeatMap` boolean from `EventController::publicShow()`:
```php
'hasSeatMap' => $event->venueLayout?->published_json !== null,
```

In the view:
```blade
@if($hasSeatMap)
    <a href="{{ route('public.event.seat-map', $event->slug) }}"
       class="btn-primary">
        Select Seats
    </a>
@endif
```

---

## Files Summary

| Action | File |
|--------|------|
| Modify | `app/Services/SeatPlannerLayoutService.php` |
| Modify | `app/Models/SeatCategory.php` |
| Modify | `resources/js/public/seat-map-viewer.js` |
| Modify | `resources/views/public/event.blade.php` |
| Modify | `app/Http/Controllers/EventController.php` |
