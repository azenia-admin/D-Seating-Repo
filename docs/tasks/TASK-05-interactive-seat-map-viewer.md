# TASK-05 — Interactive Public Seat Map (Seat Selection UI)

## Overview
The public seat map viewer is currently read-only. This task makes it interactive: buyers can click available seats to select them, see the seat details and price in a side panel, and proceed to checkout. The viewer already uses Konva and loads the layout JSON — we extend it with a selection layer and a selection panel.

## Prerequisites
- TASK-04 complete (payload includes `category_name`, `category_color`, `price_cents`)
- TASK-03 complete (`venue_seats` rows exist after publish)

## Acceptance Criteria
- [ ] Clicking an available seat selects it (blue ring), clicking again deselects it
- [ ] Hovering a seat shows a tooltip: seat ref, category name, price
- [ ] Sold / held / blocked seats are not clickable (cursor: not-allowed)
- [ ] Selection panel (right sidebar / bottom sheet on mobile) lists selected seats with price
- [ ] Total price is shown in the panel
- [ ] "Proceed to Checkout" button is enabled only when ≥1 seat is selected
- [ ] If a ticket type has `max_per_order`, buyer cannot select more than that many seats of the same type

---

## Step 1 — Seat Map View Layout Update

**Modify:** `resources/views/public/seat-map.blade.php`

Change from a single canvas container to a two-column layout:

```
+----------------------------------+------------------+
|                                  |  SELECTION PANEL |
|   SEAT MAP CANVAS                |                  |
|   (Konva)                        |  Selected seats  |
|                                  |  list + totals   |
|                                  |  [Checkout btn]  |
+----------------------------------+------------------+
```

On mobile: canvas full width, panel slides up from bottom as a sheet when seats are selected.

New HTML structure:
```html
<div id="seat-map-layout" class="flex flex-col lg:flex-row gap-4">
    <!-- Canvas -->
    <div id="seat-map-viewer-app" class="flex-1 min-h-0" data-map-data-url="{{ $dataUrl }}"
         data-checkout-url="{{ route('checkout.hold', $event->slug) }}">
        <div id="seat-map-canvas" class="h-[min(70vh,600px)] w-full rounded-xl bg-slate-100"></div>
        <p id="seat-map-empty" class="hidden ...">No published seat map yet.</p>
        <p id="seat-map-error" class="hidden ..."></p>
    </div>

    <!-- Selection panel -->
    <aside id="seat-selection-panel" class="w-full lg:w-80 shrink-0">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Your Selection</h2>
            <p id="panel-empty-msg" class="mt-3 text-sm text-slate-500">
                Click a seat on the map to select it.
            </p>
            <ul id="selected-seats-list" class="mt-3 divide-y divide-slate-100 hidden"></ul>
            <div id="panel-total" class="mt-4 hidden border-t border-slate-200 pt-4">
                <div class="flex justify-between text-sm font-medium">
                    <span>Total</span>
                    <span id="total-price" class="text-slate-900">$0.00</span>
                </div>
            </div>
            <button id="btn-checkout"
                    disabled
                    class="mt-4 w-full rounded-lg bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white
                           disabled:opacity-40 disabled:cursor-not-allowed hover:bg-sky-700 transition">
                Proceed to Checkout
            </button>
        </div>
        <!-- Legend -->
        <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Legend</p>
            <div class="space-y-1.5 text-xs text-slate-600">
                <div class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-green-700"></span> Available</div>
                <div class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-sky-500"></span> Selected</div>
                <div class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-orange-600"></span> Reserved</div>
                <div class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-red-700"></span> Sold</div>
            </div>
        </div>
    </aside>
</div>
```

Pass `$event` and checkout URL to the view from `PublicSeatMapController::show()`.

---

## Step 2 — Interactive seat-map-viewer.js

**Modify:** `resources/js/public/seat-map-viewer.js`

### 2a — Selection state

```js
const selectedSeatIds = new Set();  // Set of venue_seat UUIDs
const maxPerOrder = {};             // ticketTypeId → max_per_order (null = unlimited)
const selectedCounts = {};          // ticketTypeId → count

function isSelectable(seat) {
    return seat.status === 'available';
}
```

### 2b — Tooltip

```js
function showTooltip(seat, pointerPos) {
    // Create/update a floating div near the cursor
    // Content: seat.seat_ref, seat.category_name, formatted price or "Free"
}
function hideTooltip() { ... }
```

### 2c — Click handler on seat circles

Inside `renderSeatOverlay`, after creating each `Konva.Circle`:

```js
const circle = new Konva.Circle({ ... });
circle.setAttr('seatData', s);

if (isSelectable(s)) {
    circle.on('mouseenter', () => {
        stage.container().style.cursor = 'pointer';
        showTooltip(s, stage.getPointerPosition());
    });
    circle.on('mouseleave', () => {
        stage.container().style.cursor = 'default';
        hideTooltip();
    });
    circle.on('click tap', () => toggleSeatSelection(s, circle));
} else {
    circle.on('mouseenter', () => { stage.container().style.cursor = 'not-allowed'; });
    circle.on('mouseleave', () => { stage.container().style.cursor = 'default'; });
}
```

### 2d — toggleSeatSelection

```js
function toggleSeatSelection(seat, circle) {
    if (selectedSeatIds.has(seat.id)) {
        // Deselect
        selectedSeatIds.delete(seat.id);
        circle.stroke(null);
        circle.strokeWidth(0);
        circle.fill(seatFillColor(seat));
    } else {
        // Check max_per_order limit for this ticket type
        const ttId = seat.ticket_type_id;
        const max = maxPerOrder[ttId] ?? Infinity;
        const current = selectedCounts[ttId] ?? 0;
        if (current >= max) {
            showToast(`Max ${max} seats of this type allowed.`, 'warning');
            return;
        }
        // Select
        selectedSeatIds.add(seat.id);
        circle.fill('#3b82f6');       // blue
        circle.stroke('#1d4ed8');
        circle.strokeWidth(2);
    }
    circle.getLayer().batchDraw();
    updateSelectionPanel();
}
```

### 2e — updateSelectionPanel

Builds the `#selected-seats-list` UL from `selectedSeatIds`, computes total, toggles `#btn-checkout` enabled state, shows/hides `#panel-total` and `#panel-empty-msg`.

```js
function updateSelectionPanel() {
    const list = document.getElementById('selected-seats-list');
    const emptyMsg = document.getElementById('panel-empty-msg');
    const totalPanel = document.getElementById('panel-total');
    const totalEl = document.getElementById('total-price');
    const checkoutBtn = document.getElementById('btn-checkout');

    // Re-build list items
    // Calculate total cents
    // Toggle visibility
    checkoutBtn.disabled = selectedSeatIds.size === 0;
}
```

### 2f — Checkout button click

```js
document.getElementById('btn-checkout')?.addEventListener('click', async () => {
    const checkoutUrl = document.getElementById('seat-map-viewer-app').dataset.checkoutUrl;
    const seatIds = [...selectedSeatIds];

    checkoutBtn.disabled = true;
    checkoutBtn.textContent = 'Reserving…';

    try {
        const res = await fetch(checkoutUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                Accept: 'application/json',
            },
            body: JSON.stringify({ seat_ids: seatIds }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Could not reserve seats.');
        window.location.href = data.checkout_url;
    } catch (e) {
        showToast(e.message, 'error');
        checkoutBtn.disabled = false;
        checkoutBtn.textContent = 'Proceed to Checkout';
    }
});
```

### 2g — Load `max_per_order` limits from payload

In `main()`, after fetching payload:
```js
// Build max_per_order map from ticket_types in payload (add to PublicSeatMapController response in TASK-04 extension)
for (const tt of (payload.ticket_types || [])) {
    maxPerOrder[tt.id] = tt.max_per_order;  // null = unlimited
}
```

Update `SeatPlannerLayoutService::publishedPayloadForBuyers()` to also return:
```php
'ticket_types' => TicketType::where('event_id', $event->id)
    ->get(['id', 'max_per_order'])
    ->toArray(),
```

---

## Step 3 — Price Formatting Helper

```js
function formatPrice(cents) {
    if (cents === null || cents === undefined) return 'TBD';
    if (cents === 0) return 'Free';
    return '$' + (cents / 100).toFixed(2);
}
```

---

## Step 4 — CSRF Meta Tag

**Modify:** `resources/views/public/seat-map.blade.php` — add to `<head>`:
```html
<meta name="csrf-token" content="{{ csrf_token() }}">
```

---

## Files Summary

| Action | File |
|--------|------|
| Modify | `resources/views/public/seat-map.blade.php` |
| Modify | `resources/js/public/seat-map-viewer.js` |
| Modify | `app/Services/SeatPlannerLayoutService.php` |
| Modify | `app/Http/Controllers/PublicSeatMapController.php` |
