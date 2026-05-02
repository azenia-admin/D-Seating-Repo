## Task
Show organizer-configured website section content on the public event page (e.g. `/events/{slug}#speakers`).

## Files modified
- `resources/views/public/event.blade.php`

## What changed
- Render HTML for these sections from `event_website.sections_content` when present:
  - Agenda, Sponsors, Speakers, Exhibitors, Donate, Venue Map
- Sections render if the tab is enabled in `visible_tabs` **or** if saved content exists (so deep links like `#speakers` work even if the tab pill list is minimal).
- **Update:** the public Thumbnail block was removed per product request; see `docs/updates/2026-04-20-public-event-no-thumbnail-section.md`.
- Removed accidentally embedded duplicate “Not available” section markup that was incorrectly nested inside the Gallery loop (invalid Blade structure).

## Notes
- Content is trusted organizer HTML (same model as other rich-text fields on the site).
