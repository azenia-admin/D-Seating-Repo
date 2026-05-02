## Task
Enable rich text editor for new Website tabs on Event Design and revert organizer Website preview page code.

## Files changed
- `resources/views/organizer/events/design.blade.php`
- `resources/views/organizer/events/website.blade.php` (reverted to git HEAD)
- `docs/updates/2026-04-20-website-tabs-richtext-revert.md`

## What changed
- Added CKEditor rich text support to the tab editors:
  - Agenda, Sponsors, Speakers, Exhibitors, Donate, Venue Map
  - Each textarea now has `class="richtext-editor"` and a unique `id`, so `partials/ckeditor-4-standard.blade.php` auto-initializes CKEditor.
- Updated the save JavaScript to read HTML from `CKEDITOR.instances[textareaId].getData()` when available (so formatted text is saved).
- Reverted `resources/views/organizer/events/website.blade.php` back to its original state in git.
 - Updated `saveVisibleTabs` to persist JSON correctly via Eloquent (so selected tabs stay selected after refresh).
 - Updated organizer `/website` preview to render section content from `event_website.sections_content` for:
   - Agenda, Sponsors, Speakers, Exhibitors, Donate, Venue Map.
- Updated `saveWebsiteSections` so saving section content also auto-adds that tab to `event_website.visible_tabs` (so it appears on `/organizer/events/{id}/website` without needing a separate “Save tabs” click).

## Notes
- `/website` now reflects the saved tab selection and displays the saved section content.

