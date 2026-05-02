# Seat Planner — Task Index for Cursor

## Project Summary
A **Laravel + Konva.js** frontend-only floor plan designer modeled after seatingplansoftware.com.
No database integration yet — all state is in-memory JS.

---

## Task Execution Order

| Task | File | What it builds | Est. complexity |
|------|------|----------------|-----------------|
| TASK-01 | `TASK-01-project-setup.md` | Laravel route, 3-panel layout, CSS scaffold | Low |
| TASK-02 | `TASK-02-canvas-engine.md` | Konva stage, dot grid, zoom, pan, fit-to-view | Medium |
| TASK-03 | `TASK-03-left-sidebar.md` | All 7 sidebar tabs with item cards and SVG icons | Medium |
| TASK-04 | `TASK-04-object-placement.md` | Click-to-place: rows, tables, shapes, text | High |
| TASK-05 | `TASK-05-selection-right-panel.md` | Selection handles, right property panel | High |
| TASK-06 | `TASK-06-toolbar-actions.md` | Dimensions modal, Clear All, Save, Export PNG | Low |
| TASK-07 | `TASK-07-advanced-row-tools.md` | Multi Row (3-click) and Custom Row (drag) tools | High |
| TASK-08 | `TASK-08-polish-and-ux.md` | Shortcuts, context menu, cursor, hover, duplicate | Medium |

---

## Key Design Decisions (read before starting)

1. **No DB yet** — `store.js` is a plain JS object. Save just logs to console.
2. **No Vue/React** — Vanilla JS ES modules only. Bootstrap 5 for layout.
3. **Konva.js v9** — install via npm. Import as `import Konva from 'konva'`
4. **1 foot = 10px** at scale 1.0. Canvas starts at ~2% zoom so 90'×90' room fits the viewport.
5. **Selection handles are custom Konva shapes** — NOT `Konva.Transformer`. Reason: the screenshots show specific handle designs (yellow squares, green rotation circle, red delete circle).
6. **All placed objects = Konva Groups** with `setAttr('objectType', ...)` for identification.
7. **Multi Row tool** is 3-click: start → end → perpendicular move → click to place.
8. **Custom Row tool** is click + drag to set length and angle.

---

## File Structure Summary

```
app/Http/Controllers/         (nothing for now — just a view route)
routes/web.php                ← add GET /seat-planner
resources/
  views/
    layouts/app.blade.php
    seat-planner/index.blade.php
  js/seat-planner/
    app.js
    store.js
    canvas.js
    sidebar.js
    placement.js
    selection.js
    right-panel.js
    toolbar.js
    shortcuts.js
  css/
    seat-planner.css
SEAT_PLANNER_README.md
```

---

## Give Each Task to Cursor Separately, In Order

Do not give Cursor all tasks at once. Complete and test each task before moving to the next.
Start with: **TASK-01-project-setup.md**

for this add rules each file must be 300 lines longer and must have single responsibility also do one task check it properly then move to another one