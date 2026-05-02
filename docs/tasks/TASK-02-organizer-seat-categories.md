# TASK-02 — Organizer: Seat Categories Setup (per Event)

## Overview
After an admin has created global seat category templates (TASK-00), organizers open their event dashboard, pick which templates apply to their event, and link each category to one of their ticket types (from TASK-01). These per-event `seat_categories` rows are what the seat planner uses in row/table dropdowns and what the buyer sees when selecting seats.

## Prerequisites
- TASK-00 complete (seat_category_templates table + admin templates exist)
- TASK-01 complete (organizer has created at least one ticket type with a price)

## Acceptance Criteria
- [ ] Organizer sees a list of active global templates to pick from
- [ ] Organizer can activate/deactivate a template for their event (creates/deletes a `seat_categories` row)
- [ ] For each active category, organizer picks which ticket type it maps to
- [ ] Category name and colour are inherited from the template (read-only; organizer cannot rename)
- [ ] Seat planner receives updated categories list without re-publishing

---

## Step 1 — Update SeatCategory Model

**Modify:** `app/Models/SeatCategory.php`

Add to `$fillable`:
```php
'template_id', 'ticket_type_id',
```

Add relations:
```php
public function template(): BelongsTo
{
    return $this->belongsTo(SeatCategoryTemplate::class, 'template_id');
}

public function ticketType(): BelongsTo
{
    return $this->belongsTo(TicketType::class, 'ticket_type_id');
}

public function event(): BelongsTo
{
    return $this->belongsTo(Event::class);
}
```

---

## Step 2 — Organizer Controller

**Create:** `app/Http/Controllers/Organizer/SeatCategoryController.php`

Methods:

### `index(Event $event)`
- Load all active `SeatCategoryTemplate` records ordered by `sort_order`
- Load this event's `seat_categories` with `ticket_type_id`
- Load this event's `ticket_types` (for the dropdown)
- Return view with: `$templates`, `$active` (keyed by `template_id`), `$ticketTypes`

### `toggle(Event $event, Request $request)`
AJAX POST. Body: `{ template_id, enable: bool }`

- If `enable = true`: create `seat_category` from template (copy `name`, `color_hex`)
- If `enable = false`: check no `venue_seats` with this `seat_category_id` exist in published layout → delete; if seats exist, return 409 with error message

### `assignTicketType(Event $event, SeatCategory $seatCategory, Request $request)`
AJAX PATCH. Body: `{ ticket_type_id }`

- Validate `ticket_type_id` belongs to this event
- Update `seat_category.ticket_type_id`
- Return `{ ok: true }`

---

## Step 3 — Routes

**Modify:** `routes/web.php` — add inside the **existing** `Route::prefix('event')->group(function (): void { ... })` block, alongside the existing routes:

```php
// Inside the existing: Route::prefix('event')->group(function (): void {
Route::get('{event}/seat-categories', [Organizer\SeatCategoryController::class, 'index'])
    ->name('events.seat-categories.index');
Route::post('{event}/seat-categories/toggle', [Organizer\SeatCategoryController::class, 'toggle'])
    ->name('events.seat-categories.toggle');
Route::patch('{event}/seat-categories/{seatCategory}/ticket-type', [Organizer\SeatCategoryController::class, 'assignTicketType'])
    ->name('events.seat-categories.assign-ticket-type');
// });
```

Also add the import at the top of `routes/web.php`:
```php
use App\Http\Controllers\Organizer\SeatCategoryController as OrganizerSeatCategoryController;
```

---

## Step 4 — View

**Create:** `resources/views/events/seat-categories/index.blade.php`

Layout:
- Page title: "Seat Categories for [Event Name]"
- Instructions: "Activate the categories you need. Then link each to a ticket type to set the price."
- Grid/table of all admin templates, each row showing:
  - Colour swatch + template name
  - Toggle switch (enabled/disabled for this event) — AJAX on change
  - Ticket type dropdown (shown only when enabled) — AJAX on change, populated with organizer's ticket types
  - Price shown next to dropdown (pulled from selected ticket type's `price_cents`)
- Save state: no save button needed (auto-saves via AJAX on each toggle/select change)
- Toast notification on each save/error

**JavaScript behaviour (inline or small JS module):**
- Toggle switch → `POST /event/{event}/seat-categories/toggle`
- Ticket type `<select>` change → `PATCH /event/{event}/seat-categories/{id}/ticket-type`
- Disable button during request, re-enable after
- Show success/error toast

---

## Step 5 — Seat Planner Integration

The seat planner editor already loads `seatCategories` from `EventSeatPlannerController::edit()`:

```php
$seatCategories = SeatCategory::query()
    ->where('event_id', $event->id)
    ->orderBy('sort_order')
    ->orderBy('name')
    ->get(['id', 'name', 'color_hex'])
    ...
```

No change needed here — once the organizer activates categories via TASK-02, they will automatically appear in the seat planner's row/table category dropdowns.

---

## Step 6 — Event Dashboard Link

**Modify:** `resources/views/events/dashboard.blade.php`

Add "Seat Categories" card/link pointing to `route('events.seat-categories.index', $event)`.

Place it adjacent to the "Ticket Types" link so the organizer follows the natural flow:
1. Create Ticket Types → set prices
2. Set up Seat Categories → link to ticket types
3. Design Seat Layout → assign categories to rows/tables

---

## Files Summary

| Action | File |
|--------|------|
| Modify | `app/Models/SeatCategory.php` |
| Create | `app/Http/Controllers/Organizer/SeatCategoryController.php` |
| Modify | `routes/web.php` |
| Create | `resources/views/events/seat-categories/index.blade.php` |
| Modify | `resources/views/events/dashboard.blade.php` |
