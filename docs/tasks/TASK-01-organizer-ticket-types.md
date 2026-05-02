# TASK-01 — Organizer: Ticket Types Management (per Event)

## Overview
Organizers need to manage ticket types for their own event from the event dashboard — without needing admin access. Each ticket type has a name, price, quantity limit, sales window, and fee settings. Ticket types are what buyers will "purchase" and are linked to seat categories to give seats a price.

## Prerequisites
- None (independent of TASK-00, but ticket types must exist before TASK-02)

## Acceptance Criteria
- [ ] Organizer can create, edit, delete ticket types from the event dashboard
- [ ] Ticket type has: name, description, price (dollars display / cents stored), quantity_total (optional), sales_start_at, sales_end_at, min/max per order, visibility, fee settings, is_active
- [ ] Price displayed in dollars in the form, stored as cents in DB
- [ ] Organizer cannot delete a ticket type that has sold order lines (show error)
- [ ] Ticket types list shows sold count vs total quantity

---

## Step 1 — Organizer Controller

**Create:** `app/Http/Controllers/Organizer/TicketTypeController.php`

Methods:
- `index(Event $event)` — list ticket types for the event
- `create(Event $event)` — show create form
- `store(Event $event, StoreTicketTypeRequest $request)` — validate + create
- `edit(Event $event, TicketType $ticketType)` — show edit form
- `update(Event $event, TicketType $ticketType, StoreTicketTypeRequest $request)` — validate + update
- `destroy(Event $event, TicketType $ticketType)` — delete (guard: no sold order lines)

**Ownership guard** (add to all methods):
```php
abort_if($event->organizer_id !== Auth::id(), 403);
abort_if($ticketType->event_id !== $event->id, 404); // on member methods
```

---

## Step 2 — Form Request

**Create:** `app/Http/Requests/Organizer/StoreTicketTypeRequest.php`

```php
'name'            => ['required', 'string', 'max:255'],
'description'     => ['nullable', 'string', 'max:1000'],
'price'           => ['required', 'numeric', 'min:0', 'max:99999.99'],   // dollars
'quantity_total'  => ['nullable', 'integer', 'min:1'],
'sales_start_at'  => ['nullable', 'date'],
'sales_end_at'    => ['nullable', 'date', 'after_or_equal:sales_start_at'],
'min_per_order'   => ['integer', 'min:1', 'max:20'],
'max_per_order'   => ['nullable', 'integer', 'min:1', 'max:20'],
'visibility'      => ['in:public,hidden,invite_only'],
'fee_percent'     => ['numeric', 'min:0', 'max:100'],
'fee_type'        => ['in:absorb,pass_through'],
'requires_approval' => ['boolean'],
'is_active'       => ['boolean'],
```

Dollar → cents conversion in the controller before saving:
```php
'price_cents' => (int) round($validated['price'] * 100),
```

---

## Step 3 — Update TicketType Model

**Modify:** `app/Models/TicketType.php`

Add relations:
```php
public function event(): BelongsTo
{
    return $this->belongsTo(Event::class);
}

public function seatCategories(): HasMany
{
    return $this->hasMany(SeatCategory::class, 'ticket_type_id');
}

public function orderLines(): HasMany
{
    return $this->hasMany(OrderLine::class, 'ticket_type_id');
}
```

Add accessor for display price:
```php
public function getPriceAttribute(): string
{
    return number_format($this->price_cents / 100, 2);
}
```

---

## Step 4 — Routes

**Modify:** `routes/web.php` — add inside the **existing** `Route::prefix('event')->group(function (): void { ... })` block (around line 66), alongside the existing event routes:

```php
// Inside the existing: Route::prefix('event')->group(function (): void {
Route::resource('{event}/ticket-types', Organizer\TicketTypeController::class)
    ->except('show')
    ->names([
        'index'   => 'events.ticket-types.index',
        'create'  => 'events.ticket-types.create',
        'store'   => 'events.ticket-types.store',
        'edit'    => 'events.ticket-types.edit',
        'update'  => 'events.ticket-types.update',
        'destroy' => 'events.ticket-types.destroy',
    ]);
// });
```

Also add the import at the top of `routes/web.php`:
```php
use App\Http\Controllers\Organizer\TicketTypeController as OrganizerTicketTypeController;
```

Routes generated:
- `GET  /event/{event}/ticket-types`              → `index`
- `GET  /event/{event}/ticket-types/create`       → `create`
- `POST /event/{event}/ticket-types`              → `store`
- `GET  /event/{event}/ticket-types/{ticketType}/edit` → `edit`
- `PUT  /event/{event}/ticket-types/{ticketType}` → `update`
- `DELETE /event/{event}/ticket-types/{ticketType}` → `destroy`

---

## Step 5 — Views

**Create:** `resources/views/events/ticket-types/index.blade.php`

Layout: event sub-navigation at top, then a responsive table:

| Name | Price | Sold / Total | Sales Window | Visibility | Active | Actions |
|------|-------|-------------|-------------|------------|--------|---------|

- Price shown as "$X.XX"
- Sold count pulled from `quantity_sold` column
- Edit / Delete buttons (delete uses AJAX + confirm dialog)
- Delete disabled with tooltip if ticket type has sold orders
- "Add Ticket Type" primary button top-right

**Create:** `resources/views/events/ticket-types/create.blade.php`
**Create:** `resources/views/events/ticket-types/edit.blade.php`

Form layout (two columns on desktop, stacked on mobile):
- Left column: Name, Description, Price (dollar input with $ prefix), Quantity (leave blank = unlimited)
- Right column: Sales Start, Sales End, Min/Max per order, Visibility select, Fee percent + type, Active checkbox

**UX rules:**
- AJAX submit, disable button while saving, show toast on success/error
- Validation errors appear below each field with red border
- Price field accepts decimals, shows `$` prefix

---

## Step 6 — Event Dashboard Link

**Modify:** `resources/views/events/dashboard.blade.php`

Add "Ticket Types" card/link to the event dashboard shortcuts section, pointing to `route('events.ticket-types.index', $event)`.

---

## Files Summary

| Action | File |
|--------|------|
| Create | `app/Http/Controllers/Organizer/TicketTypeController.php` |
| Create | `app/Http/Requests/Organizer/StoreTicketTypeRequest.php` |
| Modify | `app/Models/TicketType.php` |
| Modify | `routes/web.php` |
| Create | `resources/views/events/ticket-types/index.blade.php` |
| Create | `resources/views/events/ticket-types/create.blade.php` |
| Create | `resources/views/events/ticket-types/edit.blade.php` |
| Modify | `resources/views/events/dashboard.blade.php` |
