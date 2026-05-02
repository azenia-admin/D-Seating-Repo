## Task
Remove the Thumbnail image/section from the public event page (`/events/{slug}`).

## File modified
- `resources/views/public/event.blade.php`

## What changed
- Removed the `#thumbnail` content block (thumbnail + logo cards).
- Removed `thumbnail` from the public page tab map so it no longer appears in the shortcut pills or as a navigable section.
- Dropped unused `Storage` import and the media URL helper that existed only for that section.

## Notes
- Organizer Design / Website preview pages are unchanged; only the **buyer-facing** public event page hides this block.
