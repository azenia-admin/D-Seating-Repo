# Seat Planner — Frontend Guide

## Stack

- Laravel (Blade + Vite)
- Konva.js (canvas)
- Vanilla ES modules (no SPA framework)
- Bootstrap 5 (layout and primitives)

## Entry

- Route: `GET /seat-planner` → `resources/views/seat-planner/index.blade.php`
- JS entry: `resources/js/seat-planner/app.js`
- Styles: `resources/css/seat-planner.css`

## Module map

| File | Role |
|------|------|
| `app.js` | Bootstraps modules in order |
| `store.js` | In-memory state |
| `constants.js` | Shared numeric/style constants |
| `pointer.js` | Pointer → mainLayer coordinates |
| `room.js` | Room rectangle + dot grid |
| `canvas.js` | Stage, zoom, pan, resize, `redrawRoom`, `fitRoomToView` |
| `stage-clicks.js` | Stage click routing (place vs deselect) |
| `placement.js` | Creating rows, tables, shapes, text, tags |
| `placement-advanced.js` | Multi Row + Custom Row flows |
| `selection.js` | Selection layer, handles, marquee, context menu |
| `right-panel.js` | Property panel DOM |
| `right-panel-row.js` | Row / chair properties UI |
| `row-geometry.js` | Row seat layout, labels, chair styling |
| `seat-label-formats.js` | Numeric, alpha, Roman label formatting |
| `seat-tooltips.js` | Seat hover tooltip |
| `sidebar.js` | Tabs and tool cards |
| `toolbar.js` | Dimensions modal, clear, save, export |
| `shortcuts.js` | Keyboard shortcuts |
| `cursor.js` | Canvas cursor by tool |
| `utils.js` | Toasts, IDs |

## Objects

Placed items are `Konva.Group` nodes with `objectType`: `row` | `table` | `shape` | `text` | `tag`, plus type-specific attrs.

## Persistence

Save logs JSON to the browser console only; no database yet.

## Task order (docs)

TASK-01 → TASK-08 in `docs/TASK-*.md`.
