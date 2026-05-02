# TASK-08 — Polish, UX Finishing & Cursor Instructions

## Depends On
All previous tasks (TASK-01 through TASK-07)

## Goal
Final polish pass: keyboard shortcuts, visual consistency, hover states, cursor changes, and a clean README so Cursor knows the full scope.

---

## 1. Keyboard Shortcuts

Add to `app.js` or a dedicated `shortcuts.js`:

```js
export function initShortcuts() {
  document.addEventListener('keydown', (e) => {
    // Don't fire if inside an input
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;

    switch (e.key) {
      case 'Escape':
        // Cancel any active tool, go to select mode
        cancelActiveTool();
        switchSidebarTab('select');
        break;

      case 'Delete':
      case 'Backspace':
        deleteSelectedObject();
        break;

      case 'v': case 'V':
        switchSidebarTab('select');
        break;

      case 'r': case 'R':
        switchSidebarTab('seatingRows');
        break;

      case 't': case 'T':
        switchSidebarTab('tables');
        break;

      case 's': case 'S':
        if (e.ctrlKey || e.metaKey) {
          e.preventDefault();
          document.getElementById('btn-save').click();
        } else {
          switchSidebarTab('shapes');
        }
        break;

      case '+': case '=':
        document.getElementById('zoom-in').click();
        break;

      case '-':
        document.getElementById('zoom-out').click();
        break;

      case '0':
        fitRoomToView();
        break;
    }
  });
}
```

---

## 2. Cursor Changes by Active Tool

In `canvas.js`, watch `store.activeTool` and change cursor:

```js
export function updateCursor() {
  const container = document.getElementById('konva-container');
  if (!store.activeTool) {
    container.style.cursor = 'default';
    return;
  }
  const type = store.activeTool?.type;
  if (type === 'row' || type === 'table' || type === 'shape' || type === 'text' || type === 'tag') {
    container.style.cursor = 'crosshair';
  }
}
```

Call `updateCursor()` whenever `store.activeTool` changes in `sidebar.js`.

Also: when hovering over a placed object (row/table), change cursor to `move`:

```js
group.on('mouseenter', () => {
  store.stage.container().style.cursor = 'move';
});
group.on('mouseleave', () => {
  updateCursor(); // revert to tool cursor
});
```

---

## 3. Right-Click Context Menu

When right-clicking a placed object, show a small context menu:

```html
<div id="context-menu" style="display:none; position:fixed; z-index:500">
  <ul class="context-menu-list">
    <li data-action="delete">Delete</li>
    <li data-action="duplicate">Duplicate</li>
    <li class="context-separator"></li>
    <li data-action="bring-front">Bring to Front</li>
    <li data-action="send-back">Send to Back</li>
  </ul>
</div>
```

```js
// In selection.js
function initContextMenu() {
  const menu = document.getElementById('context-menu');

  store.stage.on('contextmenu', (e) => {
    e.evt.preventDefault();
    if (e.target === store.stage) {
      menu.style.display = 'none';
      return;
    }
    // Find parent group
    let node = e.target;
    while (node && !node.getAttr('objectType')) {
      node = node.getParent();
    }
    if (!node) return;

    selectObject(node);
    menu.style.left = e.evt.clientX + 'px';
    menu.style.top  = e.evt.clientY + 'px';
    menu.style.display = 'block';
  });

  document.addEventListener('click', () => { menu.style.display = 'none'; });

  menu.addEventListener('click', (e) => {
    const action = e.target.dataset.action;
    if (!action || !store.selectedNode) return;
    handleContextAction(action, store.selectedNode);
    menu.style.display = 'none';
  });
}

function handleContextAction(action, group) {
  switch (action) {
    case 'delete':
      deleteSelectedObject();
      break;
    case 'duplicate':
      duplicateObject(group);
      break;
    case 'bring-front':
      group.moveToTop();
      store.mainLayer.draw();
      break;
    case 'send-back':
      group.moveToBottom();
      // Keep room bg at bottom
      store.mainLayer.find('.room-bg')[0]?.moveToBottom();
      store.mainLayer.draw();
      break;
  }
}
```

### Duplicate

```js
function duplicateObject(group) {
  const clone = group.clone({
    x: group.x() + 20,
    y: group.y() + 20,
    id: generateId(),
  });
  clone.draggable(true);
  addClickSelect(clone);
  addDragBehavior(clone);
  store.mainLayer.add(clone);
  store.objects.push(clone);
  store.mainLayer.draw();
  selectObject(clone);
}
```

---

## 4. Context Menu CSS

```css
#context-menu {
  background: #fff;
  border: 1px solid #e0e0e0;
  border-radius: 6px;
  box-shadow: 0 4px 16px rgba(0,0,0,0.12);
  min-width: 160px;
  overflow: hidden;
}
.context-menu-list {
  list-style: none;
  margin: 0;
  padding: 4px 0;
}
.context-menu-list li {
  padding: 7px 14px;
  font-size: 13px;
  cursor: pointer;
  color: #333;
}
.context-menu-list li:hover { background: #f5f8ff; color: #2563eb; }
.context-menu-list li[data-action="delete"] { color: #dc2626; }
.context-menu-list li[data-action="delete"]:hover { background: #fef2f2; }
.context-separator {
  height: 1px;
  background: #f0f0f0;
  margin: 4px 0;
  padding: 0 !important;
  cursor: default !important;
}
.context-separator:hover { background: #f0f0f0 !important; }
```

---

## 5. Hover Effect on Sidebar Items

Already partially in TASK-01 CSS but ensure:

```css
.sidebar-item-card {
  transition: all 0.15s ease;
}
.sidebar-item-card.active-tool {
  background: #eff6ff;
  border-color: #3b82f6;
}
```

When a sidebar item is clicked, add `active-tool` class to it and remove from others:

```js
function highlightActiveCard(clickedCard) {
  document.querySelectorAll('.sidebar-item-card').forEach(c => c.classList.remove('active-tool'));
  clickedCard.classList.add('active-tool');
}
```

---

## 6. Seat Hover Tooltip

When hovering over a seat circle (when in select mode), show a tiny tooltip:

```js
seat.on('mouseenter', () => {
  if (store.activeTool?.type) return; // don't show in placement mode
  const tooltip = document.getElementById('seat-tooltip');
  // Show seat number if labeled
  const rowGroup = seat.getParent();
  const seats = rowGroup.find('.seat');
  const seatIndex = seats.indexOf(seat);
  tooltip.textContent = `Seat ${seatIndex + 1}`;
  tooltip.style.display = 'block';
});
seat.on('mouseleave', () => {
  document.getElementById('seat-tooltip').style.display = 'none';
});
seat.on('mousemove', (e) => {
  const tooltip = document.getElementById('seat-tooltip');
  tooltip.style.left = (e.evt.clientX + 10) + 'px';
  tooltip.style.top  = (e.evt.clientY - 20) + 'px';
});
```

Add tooltip div to blade template:
```html
<div id="seat-tooltip" style="display:none; position:fixed; background:#333; color:#fff; padding:3px 8px; border-radius:4px; font-size:11px; pointer-events:none; z-index:999;"></div>
```

---

## 7. README for Cursor

Create `SEAT_PLANNER_README.md` in project root:

```markdown
# Seat Planner — Frontend Implementation Guide

## Tech Stack
- Laravel 11 (Blade views, Vite)
- Konva.js v9 (canvas engine)
- Vanilla JS ES modules (no framework)
- Bootstrap 5 (layout only)

## Entry Point
Route: GET /seat-planner → resources/views/seat-planner/index.blade.php

## JS Module Map
| File | Responsibility |
|------|---------------|
| seat-planner/app.js | Bootstrap: init all modules |
| seat-planner/store.js | In-memory state (no DB yet) |
| seat-planner/canvas.js | Konva stage, grid, zoom, pan |
| seat-planner/sidebar.js | Left panel tabs + item cards |
| seat-planner/placement.js | Object creation on canvas |
| seat-planner/selection.js | Click selection, handles, delete |
| seat-planner/right-panel.js | Right panel property forms |
| seat-planner/toolbar.js | Top bar buttons (dimensions, clear, save, export) |
| seat-planner/shortcuts.js | Keyboard shortcuts |

## Object Types
All canvas objects are Konva Groups with custom attrs:
- `objectType`: 'row' | 'table' | 'shape' | 'text' | 'tag'
- `id`: unique string
- Type-specific attrs set via `group.setAttr(key, value)`

## No Database
Currently all state is in-memory. Save button logs JSON to console.
DB integration will be added in a future task.

## Task Order
TASK-01 → TASK-02 → TASK-03 → TASK-04 → TASK-05 → TASK-06 → TASK-07 → TASK-08
```

---

## Acceptance Criteria
- [ ] Pressing `v` switches to select mode
- [ ] Pressing `r` opens seating rows panel
- [ ] Pressing `t` opens tables panel
- [ ] Pressing `Ctrl+S` triggers save
- [ ] Pressing `+` / `-` zooms in and out
- [ ] Pressing `0` fits room to view
- [ ] Cursor becomes crosshair when a placement tool is active
- [ ] Cursor becomes `move` when hovering over a placed object
- [ ] Right-clicking a placed object shows context menu
- [ ] "Duplicate" creates an offset copy of the selected object
- [ ] "Delete" from context menu removes the object
- [ ] Active sidebar item card gets blue highlight border
- [ ] Hovering a seat shows a small tooltip with seat number
- [ ] README.md file is present in project root with accurate module map
