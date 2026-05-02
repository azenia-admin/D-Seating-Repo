## Task
Organizer Website tabs: persist tab content and render selected tabs on `/organizer/events/{id}/website`.

## Files changed
- `database/migrations/2026_04_20_000003_add_sections_content_to_event_website_table.php`
- `app/Models/EventWebsite.php`
- `routes/web.php`
- `app/Http/Controllers/Organizer/EventManagementController.php`
- `resources/views/organizer/events/design.blade.php`
- `resources/views/organizer/events/website.blade.php`

## What changed
- Added `event_website.sections_content` (nullable JSON) to store per-tab HTML/text content for:
  - `agenda`, `sponsors`, `speakers`, `exhibitors`, `donate`, `venue_map` (and `about` if needed).
- Added `POST /organizer/events/{event}/website/sections` (`organizer.events.website.sections.save`) to save section content (AJAX).
- Updated `design.blade.php` panels for Agenda/Sponsors/Speakers/Exhibitors/Donate/Venue Map to include textarea editors and Save buttons that persist to `sections_content`.
- Updated `website.blade.php` to:
  - Render **only** tabs selected in `visible_tabs` (fallback to About if none).
  - Display saved content from `sections_content` for those sections.
  - Default the UI to the first available tab instead of forcing About.

## Notes / risks
- This stores section content as raw HTML/text (like existing `about_content`). Make sure only trusted organizers can edit this (the endpoint is organizer-auth + event authorization).

