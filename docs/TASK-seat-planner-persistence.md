# Seat planner persistence — execution tasks

Checklist to implement full save/load, optional normalization for ticketing, and edge-case handling. Complete phases in order unless noted.

---

## Phase 0 — Decisions (blockers)

- [ ] **0.1** Confirm source of truth: JSON snapshot only vs JSON + synced `venue_objects` / `venue_seats` for sales.
- [ ] **0.2** Confirm editor behavior when `draft_json` is null: load `published_json` as starting draft or keep empty canvas.
- [ ] **0.3** Confirm how text/tag objects are stored if normalizing: extend `venue_objects`, new `layout_elements`, or JSON-only.
- [ ] **0.4** Confirm category UX: load event `seat_categories` into row/table dropdowns and persist UUID on groups.
- [ ] **0.5** Confirm pricing/currency model (e.g. cents only on `ticket_types`).

---

## Phase 1 — Quick fixes & hygiene

- [ ] **1.1** Update `resources/js/seat-planner/store.js` comment: persistence exists via `draft_json` / Save button (remove “no persistence yet”).
- [ ] **1.2** Fix `generateId()` in `resources/js/seat-planner/utils.js`: after layout load, set counter above max existing Konva `id` (or switch to UUIDs) to avoid duplicate `obj-*` ids.
- [ ] **1.3** Ensure transient nodes (e.g. `.sp-multi-guide` in `placement-advanced.js`) are never included in save: destroy on tool cancel or filter in `serializePlannerLayout` (`layout-snapshot.js`).
- [ ] **1.4** Review `UpdateSeatPlannerLayoutRequest` `children` max (2000); raise or document limit if large venues need more.

---

## Phase 2 — Schema & models

- [ ] **2.1** If keeping JSON-only: add optional `venue_layouts` columns only if needed (`last_saved_at`, `layout_schema_version`, optional `ui_state_json` for sidebar/tool).
- [ ] **2.2** If normalizing: migration — extend `venue_objects.object_type` (or add table) for `text`, `tag`; add stable `client_id` (string, unique per `venue_layout_id`).
- [ ] **2.3** If normalizing: migration — add `venue_objects.style_json` (or equivalent) for Konva attrs not mapped to columns.
- [ ] **2.4** If normalizing: define `seat_ref` format (e.g. `{groupClientId}-{seatIndex}`) and document; ensure unique per layout (`venue_seats` unique key).
- [ ] **2.5** Update Eloquent models (`VenueLayout`, `VenueObject`, `VenueSeat`) fillable/casts for new fields.
- [ ] **2.6** Optional: one-off Artisan command to backfill `venue_objects` / `venue_seats` from existing `draft_json` / `published_json`.

---

## Phase 3 — Backend save / publish

- [ ] **3.1** Extend `SeatPlannerLayoutService` (or new service): `saveDraft` remains writing `draft_json` + canvas ft; add `syncLayoutToNormalizedTables($layout, $venueLayout, $mode: draft|publish)` if Phase 0 chooses sync.
- [ ] **3.2** On **publish**, enforce rules: reject or warn when removing/changing seats that have `order_lines` / non-`available` `venue_seats.status` (define product rule).
- [ ] **3.3** Wrap save/publish in `DB::transaction` when touching multiple tables.
- [ ] **3.4** Expand `UpdateSeatPlannerLayoutRequest` validation for any new top-level keys (`version`, `ui`) without breaking existing clients.
- [ ] **3.5** Adjust `EventSeatPlannerController::edit` initial layout: implement **0.2** (draft vs published fallback).
- [ ] **3.6** Ensure `publishedPayloadForBuyers` stays consistent: layout JSON + `venue_seats` overlay when seats are synced.

---

## Phase 4 — Frontend serialization & UX

- [ ] **4.1** Add optional `layoutVersion` (integer) in serialized JSON in `layout-snapshot.js` for forward compatibility.
- [ ] **4.2** Optional debounced auto-save in `toolbar-persist.js` (respect user’s AJAX/disabled-button/loading patterns from project rules).
- [ ] **4.3** Optional `beforeunload` warning when canvas dirty and not saved since last edit.
- [ ] **4.4** If **0.4**: pass `seatCategories` in `seatPlannerConfig` from `EventSeatPlannerController@edit`; populate row/table category `<select>` in `right-panel-row.js` / `right-panel-table.js`.
- [ ] **4.5** After load, call id-counter fix (**1.2**) inside `applyPlannerLayout` or immediately after `hydrateFromInitialLayout`.

---

## Phase 5 — Load / restore & public viewer

- [ ] **5.1** Verify `applyPlannerLayout` + `rebindPlacedGroup` restore all `objectType` handlers (text dblclick, tooltips, selection).
- [ ] **5.2** Add Pest/feature test: save layout with representative `children`, reload `GET seat-design`, assert `initialLayout` contains key fields (extend `tests/Feature/SeatPlannerPersistenceTest.php`).
- [ ] **5.3** If syncing seats: test `PublicSeatMapController::data` returns non-empty `seats` after publish and viewer overlay matches expectations (`resources/js/public/seat-map-viewer.js`).

---

## Phase 6 — Tests & docs

- [ ] **6.1** Tests: organizer 403 for non-owner; validation failures on bad `roomWidth` / `roomHeight`.
- [ ] **6.2** Tests: publish copies draft → published; `has_unpublished_changes` toggles correctly.
- [ ] **6.3** If normalized sync: unit/integration tests for seat_ref stability and sold-seat guard on publish.
- [ ] **6.4** Add short note in `docs/INDEX.md` linking this task file (optional).

---

## Optional follow-ups

- [ ] **O.1** Admin `venue_objects` CRUD vs event planner: document single workflow or deprecate duplicate path.
- [ ] **O.2** API endpoint `GET event/{event}/seat-design/layout` (JSON only) for future SPA or mobile editor.

---

## File reference map

| Area        | Primary files |
|------------|----------------|
| Routes     | `routes/web.php` |
| Controller | `app/Http/Controllers/EventSeatPlannerController.php` |
| Service    | `app/Services/SeatPlannerLayoutService.php` |
| Request    | `app/Http/Requests/Organizer/UpdateSeatPlannerLayoutRequest.php` |
| Models     | `app/Models/VenueLayout.php`, `VenueObject.php`, `VenueSeat.php` |
| Migrations | `database/migrations/*venue_layouts*`, `*venue_objects*`, `*venue_seats*` |
| Save UI    | `resources/js/seat-planner/toolbar-persist.js`, `layout-snapshot.js` |
| Boot       | `resources/js/seat-planner/app.js`, `history.js`, `planner-config.js` |
| View config| `resources/views/events/seat-design.blade.php` |
| Public API | `app/Http/Controllers/PublicSeatMapController.php`, `resources/js/public/seat-map-viewer.js` |
| Tests      | `tests/Feature/SeatPlannerPersistenceTest.php` |
