# TASK-03 — Sync `venue_seats` When Organizer Publishes Layout

## Overview
When an organizer clicks "Publish" in the seat planner, the published JSON must be parsed to extract every individual seat and upsert corresponding rows into `venue_seats`. This is what makes the public seat map interactive — each `venue_seats` row tracks real-time availability (`available`, `held_online`, `sold`, etc.).

Currently `publishDraft()` in `SeatPlannerLayoutService` only copies `draft_json` → `published_json`. It does not touch `venue_seats`, so `PublicSeatMapController::data()` always returns `seats: []`.

## Prerequisites
- TASK-02 complete (seat categories exist with `ticket_type_id` links so `seat_category_id` is meaningful)
- `venue_seats` migration already exists with columns: `venue_layout_id`, `seat_ref`, `x_pos`, `y_pos`, `seat_category_id`, `status`, `held_until`, `is_open_space`, `seat_number`
- **Step 0 must run first** — `venue_object_id` must be made nullable (see Step 0 below)

## Acceptance Criteria
- [ ] After publish, `venue_seats` contains one row per individual seat in the layout
- [ ] `seat_ref` is stable (format: `{groupId}-{seatIndex}`)
- [ ] Already-sold or held seats are NOT reset to `available` if `seat_ref` still exists
- [ ] `available` seats removed from the layout (seat_ref gone) are deleted from `venue_seats`
- [ ] Sold/held seats whose seat_ref was removed from the layout are left untouched (no delete)
- [ ] All DB writes are wrapped in the existing `DB::transaction`

---

## Step 0 — Migration: Make `venue_object_id` Nullable

**This is a blocker.** The existing `venue_seats` migration defines `venue_object_id` as a non-nullable FK. The JSON-driven sync does not work through `venue_objects`, so this column must be made nullable for the upsert to succeed.

**Create:** `database/migrations/YYYY_MM_DD_make_venue_object_id_nullable_in_venue_seats_table.php`

```php
Schema::table('venue_seats', function (Blueprint $table) {
    $table->foreignUuid('venue_object_id')
        ->nullable()
        ->default(null)
        ->change();
});
```

Run `php artisan migrate` after creating this file.

---

## How the Konva JSON is structured

The `published_json` `children` array contains Konva `Group` objects serialized via `toObject()`. Seat-producing object types (confirmed from `placement.js` and `row-geometry.js`):

- **`objectType = "row"`** — group attrs: `id` (e.g. `"obj-10"`), `x`, `y`, `category` (UUID of seat category, **not** `seatCategoryId`). Children include groups named `seat-unit` for each seat. Each `seat-unit` group has `x`, `y` attrs relative to the row group. **No `seatIndex` attr** — use array position (0, 1, 2…) as the index.
- **`objectType = "table"`** — same structure: group attrs `id`, `x`, `y`, `category`. Chair/seat children are groups named `table-chairs` → individual children named `seat`. Use array position as index.

**`seat_ref` format:** `{groupId}-{seatPosition}` (0-based position in the `seat-unit` children array)

Example: group `obj-10` with 5 seats → `seat_refs`: `obj-10-0`, `obj-10-1`, `obj-10-2`, `obj-10-3`, `obj-10-4`

**Absolute coordinates:** `x_pos = group.attrs.x + seatUnit.attrs.x`, `y_pos = group.attrs.y + seatUnit.attrs.y`

---

## Step 1 — Parse Helper (private method)

**Modify:** `app/Services/SeatPlannerLayoutService.php`

Add private method `extractSeatsFromJson(string $json, string $layoutId): array`

```
Returns array of:
[
  'venue_layout_id' => $layoutId,
  'seat_ref'        => "{groupId}-{positionIndex}",  // 0-based position
  'seat_number'     => "{positionIndex + 1}",        // human-readable
  'x_pos'           => float,                        // absolute canvas x
  'y_pos'           => float,                        // absolute canvas y
  'seat_category_id'=> string|null,                  // group's 'category' attr
  'status'          => 'available',
  'is_open_space'   => false,
  'venue_object_id' => null,                         // nullable since Step 0 migration
]
```

Parsing logic:
1. `json_decode($json, true)` → get `children` array
2. Loop each child; check `attrs.objectType` is in `['row', 'table']`
3. Get group `attrs.id` (= `groupId`), `attrs.x`, `attrs.y`, `attrs.category` (seat category UUID)
4. For **rows**: find children with `name = 'seat-unit'`; use array position as `$seatPosition`
5. For **tables**: drill into child with `name = 'table-chairs'`, then find its children (individual chair markers); use array position as `$seatPosition`
6. `seat_ref = $groupId . '-' . $seatPosition`
7. `x_pos = (float)($group['attrs']['x'] ?? 0) + (float)($seatUnit['attrs']['x'] ?? 0)`
8. `y_pos = (float)($group['attrs']['y'] ?? 0) + (float)($seatUnit['attrs']['y'] ?? 0)`
9. `seat_category_id = $group['attrs']['category'] ?? null` (validate it's a valid UUID, else null)

---

## Step 2 — Sync Method

**Modify:** `app/Services/SeatPlannerLayoutService.php`

Add private method `syncVenueSeats(VenueLayout $record, string $json): void`

```php
private function syncVenueSeats(VenueLayout $record, string $json): void
{
    $incoming = $this->extractSeatsFromJson($json, $record->id);

    if (empty($incoming)) {
        // No seats in layout — delete only available seats (protect sold/held)
        $record->seats()
            ->where('status', 'available')
            ->delete();
        return;
    }

    $incomingRefs = array_column($incoming, 'seat_ref');

    // Upsert all incoming seats (insert new, update x/y/category for existing AVAILABLE seats)
    // Do NOT update status/held_until — preserve them for held/sold seats
    foreach (array_chunk($incoming, 200) as $chunk) {
        VenueSeat::upsert(
            $chunk,
            uniqueBy: ['venue_layout_id', 'seat_ref'],
            update: ['x_pos', 'y_pos', 'seat_category_id', 'seat_number', 'updated_at'],
        );
    }

    // Delete only AVAILABLE seats that are no longer in the layout
    $record->seats()
        ->whereNotIn('seat_ref', $incomingRefs)
        ->where('status', 'available')
        ->delete();
}
```

---

## Step 3 — Call from `publishDraft()`

**Modify:** `app/Services/SeatPlannerLayoutService.php` — inside the `publishDraft()` transaction, after setting `published_json`:

```php
$record->published_json = $record->draft_json;
$record->published_at   = now();
$record->published_by   = $user?->getAuthIdentifier();
$record->has_unpublished_changes = false;
$record->save();

// NEW: sync venue_seats from the published snapshot
if ($record->published_json) {
    $this->syncVenueSeats($record, (string) $record->published_json);
}

return $record;
```

---

## Step 4 — Update VenueSeat Model

**Modify:** `app/Models/VenueSeat.php` — add missing relations:

```php
public function seatCategory(): BelongsTo
{
    return $this->belongsTo(SeatCategory::class, 'seat_category_id');
}
```

---

## Step 5 — Guard: Publish Warning for Removed Sold Seats

In `EventSeatPlannerController::publish()`, after calling `publishDraft()`, check if any sold/held seats were orphaned (their `seat_ref` is no longer in the new JSON). If so, include a warning in the JSON response so the organizer UI can display it.

```php
// After publishDraft():
$orphaned = $venueLayout->seats()
    ->whereIn('status', ['sold', 'held_online', 'held_offline'])
    ->whereNotIn('seat_ref', $currentSeatRefs)
    ->count();

return response()->json([
    'ok'      => true,
    'message' => 'Published seat map is now visible to buyers.',
    'warning' => $orphaned > 0
        ? "{$orphaned} sold/held seat(s) are no longer in the layout. Their orders are unaffected."
        : null,
]);
```

The frontend toolbar (`toolbar-persist.js`) should display the `warning` value as an info toast if non-null.

---

## Step 6 — Unique Index on venue_seats

Confirmed: `2025_04_06_100010_create_venue_seats_table.php` already has `$table->unique(['venue_layout_id', 'seat_ref'])` — this is required for `upsert()` to work correctly.

---

## Files Summary

| Action | File |
|--------|------|
| Create | `database/migrations/..._make_venue_object_id_nullable_in_venue_seats_table.php` |
| Modify | `app/Services/SeatPlannerLayoutService.php` |
| Modify | `app/Models/VenueSeat.php` |
| Modify | `app/Http/Controllers/EventSeatPlannerController.php` |
| Modify | `resources/js/seat-planner/toolbar-persist.js` |
