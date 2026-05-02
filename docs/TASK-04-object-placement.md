# TASK-04 — Canvas Object Placement: Rows, Tables & Shapes

## Depends On
TASK-02 (canvas engine), TASK-03 (sidebar sets `store.activeTool`)

## Goal
Implement the click-to-place logic for all object types. Each object placed on canvas is a Konva Group that can be selected, dragged, and deleted.

---

## Placement Behavior Overview (from screenshots)

### Seating Rows
- A row is rendered as a **horizontal line of circles** (seat circles, ~8px radius each)
- Circles are hollow/outlined — light blue stroke, white/light fill, like: `○ ○ ○ ○`
- The row as a whole is wrapped in a **blue selection rectangle** when selected
- Selected rows show: **two yellow square handles** at each end (for resizing/rotating)
- A **green rotation handle** (circle with rotation arrows icon) above the center
- A **blue dot** below the green handle for some sub-control
- Row of N: place N circles spaced evenly along a line
- `seat spacing` = 1.0pt default gap between seats

### Tables
- Circle table: a **circle shape** (orange/yellow fill like a tabletop)
- Rectangle table: a **rectangle** (same orange/yellow fill)
- Each table has a **text label** in its center (e.g. "Table")
- When selected: shows rotation handle (green) + delete handle (red circle with X)
- Tables can have **seats placed around them** (separate feature — TASK-05)

### Shapes (Circle, Square, Triangle)
- Plain geometric shapes, grey/outline fill
- Placed with click (center at click point), default size
- Selectable and draggable

---

## File to Implement

Extend `resources/js/seat-planner/canvas.js` — add placement module:

`resources/js/seat-planner/placement.js`

---

## Constants

```js
const FOOT_TO_PX  = 10;    // 1 foot = 10px at scale 1.0
const SEAT_RADIUS = 8;     // px — seat circle radius
const SEAT_SPACING = 1.0;  // pt — default gap between seat edges
const SEAT_COLOR  = '#93c5fd'; // light blue fill
const SEAT_STROKE = '#3b82f6'; // blue stroke
const TABLE_FILL  = '#fbbf24'; // amber/orange table color
const TABLE_STROKE = '#d97706';
const SHAPE_FILL  = '#e5e7eb'; // light grey
const SHAPE_STROKE = '#6b7280';
```

---

## Placement Entry Point

In `canvas.js`, after stage creation, wire up click handler:

```js
stage.on('click', (e) => {
  if (!store.activeTool) return;
  if (e.target === stage || e.target.name() === 'room-bg' || e.target.name() === 'grid-dot') {
    const pos = getRelativePointerPosition();
    placeObject(pos);
  }
});

function getRelativePointerPosition() {
  const pointer = store.stage.getPointerPosition();
  const layer   = store.mainLayer;
  return {
    x: (pointer.x - layer.x()) / layer.scaleX(),
    y: (pointer.y - layer.y()) / layer.scaleY(),
  };
}
```

---

## `placement.js` — Main Logic

```js
import Konva from 'konva';
import { store } from './store.js';
import { selectObject } from './selection.js';

export function placeObject(pos) {
  const tool = store.activeTool;
  if (!tool) return;

  let group;

  switch (tool.type) {
    case 'row':   group = placeRow(pos, tool);   break;
    case 'table': group = placeTable(pos, tool); break;
    case 'shape': group = placeShape(pos, tool); break;
    case 'chair': group = placeChair(pos);       break;
    case 'text':  group = placeText(pos);        break;
    default: return;
  }

  if (group) {
    store.mainLayer.add(group);
    store.mainLayer.draw();
    store.objects.push(group);
    selectObject(group); // auto-select after placing
  }
}
```

---

## Placing a Seating Row

```js
function placeRow(pos, tool) {
  const seats = tool.seats || 3;
  const spacing = (SEAT_RADIUS * 2) + (SEAT_SPACING * FOOT_TO_PX * 0.1);
  const totalWidth = seats * spacing - SEAT_SPACING * FOOT_TO_PX * 0.1;

  const group = new Konva.Group({
    x: pos.x - totalWidth / 2,
    y: pos.y,
    draggable: true,
    name: 'seating-row',
    id: generateId(),
  });

  // Store metadata on the group
  group.setAttr('objectType', 'row');
  group.setAttr('seats', seats);
  group.setAttr('rowLabel', '');
  group.setAttr('curve', 0);
  group.setAttr('category', null);

  // Draw seat circles
  for (let i = 0; i < seats; i++) {
    const seat = new Konva.Circle({
      x: i * spacing + SEAT_RADIUS,
      y: 0,
      radius: SEAT_RADIUS,
      fill: '#e0f2fe',
      stroke: SEAT_STROKE,
      strokeWidth: 1.5,
      name: 'seat',
    });
    group.add(seat);
  }

  addDragBehavior(group);
  addClickSelect(group);

  return group;
}
```

**Row of N seats** — same function, just `tool.seats = N`.

**Single Chair** — same as row with `seats = 1`.

**Multi Row** — place multiple rows spaced vertically:
```js
function placeMultiRow(pos, tool) {
  // Default: 2 rows, handled as TWO separate row groups
  // Each row is placed like placeRow but offset by (SEAT_RADIUS * 2 + 10) in Y
  const rowCount = tool.rows || 2;
  const groups = [];
  for (let r = 0; r < rowCount; r++) {
    const rowPos = { x: pos.x, y: pos.y + r * (SEAT_RADIUS * 2 + 12) };
    groups.push(placeRow(rowPos, { ...tool, seats: tool.seats || 5 }));
  }
  return groups; // placeObject caller must handle array
}
```

---

## Placing a Table

### Circle Table

```js
function placeCircleTable(pos, tool) {
  const radiusPx = (tool.tableDiameter / 2) * FOOT_TO_PX;

  const group = new Konva.Group({
    x: pos.x,
    y: pos.y,
    draggable: true,
    name: 'table-circle',
    id: generateId(),
  });

  group.setAttr('objectType', 'table');
  group.setAttr('tableType', 'circle');
  group.setAttr('diameter', tool.tableDiameter);
  group.setAttr('label', 'Table');
  group.setAttr('category', null);
  group.setAttr('chairs', 0);

  const circle = new Konva.Circle({
    x: 0, y: 0,
    radius: radiusPx,
    fill: TABLE_FILL,
    stroke: TABLE_STROKE,
    strokeWidth: 1.5,
    name: 'table-body',
  });

  const label = new Konva.Text({
    x: -radiusPx, y: -8,
    width: radiusPx * 2,
    align: 'center',
    text: 'Table',
    fontSize: 11,
    fill: '#92400e',
    name: 'table-label',
  });

  group.add(circle, label);
  addDragBehavior(group);
  addClickSelect(group);

  return group;
}
```

### Rectangle Table

```js
function placeRectTable(pos, tool) {
  const w = tool.tableW * FOOT_TO_PX;
  const h = tool.tableH * FOOT_TO_PX;

  const group = new Konva.Group({
    x: pos.x - w / 2,
    y: pos.y - h / 2,
    draggable: true,
    name: 'table-rect',
    id: generateId(),
  });

  group.setAttr('objectType', 'table');
  group.setAttr('tableType', 'rect');
  group.setAttr('tableW', tool.tableW);
  group.setAttr('tableH', tool.tableH);
  group.setAttr('label', 'Table');
  group.setAttr('category', null);
  group.setAttr('chairs', 0);

  const rect = new Konva.Rect({
    x: 0, y: 0,
    width: w, height: h,
    fill: TABLE_FILL,
    stroke: TABLE_STROKE,
    strokeWidth: 1.5,
    cornerRadius: 3,
    name: 'table-body',
  });

  const label = new Konva.Text({
    x: 0, y: h / 2 - 7,
    width: w,
    align: 'center',
    text: 'Table',
    fontSize: 11,
    fill: '#92400e',
    name: 'table-label',
  });

  group.add(rect, label);
  addDragBehavior(group);
  addClickSelect(group);

  return group;
}
```

---

## Placing a Shape

```js
function placeShape(pos, tool) {
  const group = new Konva.Group({
    x: pos.x, y: pos.y,
    draggable: true,
    name: 'shape',
    id: generateId(),
  });
  group.setAttr('objectType', 'shape');
  group.setAttr('shapeType', tool.subtype); // 'circle' | 'square' | 'triangle'

  let shape;
  const size = 5 * FOOT_TO_PX; // default 5 feet

  switch (tool.subtype) {
    case 'circle':
      shape = new Konva.Circle({ x:0, y:0, radius: size/2, fill: SHAPE_FILL, stroke: SHAPE_STROKE, strokeWidth: 1.5 });
      break;
    case 'square':
      shape = new Konva.Rect({ x:-size/2, y:-size/2, width: size, height: size, fill: SHAPE_FILL, stroke: SHAPE_STROKE, strokeWidth: 1.5 });
      break;
    case 'triangle':
      shape = new Konva.RegularPolygon({ x:0, y:0, sides:3, radius: size/2, fill: SHAPE_FILL, stroke: SHAPE_STROKE, strokeWidth: 1.5 });
      break;
  }

  group.add(shape);
  addDragBehavior(group);
  addClickSelect(group);

  return group;
}
```

---

## Placing a Text Label

```js
function placeText(pos) {
  const group = new Konva.Group({
    x: pos.x, y: pos.y,
    draggable: true,
    name: 'text-label',
    id: generateId(),
  });
  group.setAttr('objectType', 'text');

  const text = new Konva.Text({
    x: 0, y: 0,
    text: 'Label',
    fontSize: 14,
    fill: '#374151',
    name: 'text-node',
  });

  // Double-click to edit text inline
  text.on('dblclick', () => {
    startTextEdit(text, group);
  });

  group.add(text);
  addDragBehavior(group);
  addClickSelect(group);

  return group;
}
```

---

## Drag Behavior

```js
function addDragBehavior(group) {
  group.on('dragend', () => {
    store.mainLayer.draw();
  });
}
```

---

## Click to Select

```js
function addClickSelect(group) {
  group.on('click tap', (e) => {
    e.cancelBubble = true;
    selectObject(group);
  });
}
```

---

## ID Generator

```js
let _idCounter = 1;
function generateId() {
  return 'obj-' + (_idCounter++);
}
```

---

## Acceptance Criteria
- [ ] Click on canvas with "Row of 3" active → places 3 seat circles in a row
- [ ] Click on canvas with "Row of 5" active → places 5 seat circles
- [ ] Click on canvas with "Single Chair" active → places 1 seat circle
- [ ] Click on canvas with "Small Circle table" active → places amber circle with "Table" label
- [ ] Click on canvas with "Medium Rectangle" active → places amber rectangle with "Table" label
- [ ] Click on canvas with "Circle" shape active → places grey circle
- [ ] Click on canvas with "Square" shape active → places grey square
- [ ] Click on canvas with "Triangle" shape active → places grey triangle
- [ ] All placed objects are draggable within the canvas
- [ ] Placed objects auto-select after placement
- [ ] Clicking canvas background with no tool active does nothing
- [ ] Each placed object has a unique ID stored on the group
