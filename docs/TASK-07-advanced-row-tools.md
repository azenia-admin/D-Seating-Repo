# TASK-07 — Advanced Row Tools: Multi Row & Custom Row

## Depends On
TASK-04 (basic row placement), TASK-05 (selection)

## Goal
Implement the two complex row placement tools — "Multi Row" and "Custom Row" — which require multi-step click interactions rather than a single click.

---

## Multi Row Tool

### How it Works (from screenshots + description)
> "Click start, click end, move perpendicular for rows"

Three-step interaction:
1. **Click** — sets the start point of the row section
2. **Click again** — sets the end point (defines row length and angle)
3. **Move mouse** perpendicular to that line — preview shows multiple rows being added as you move
4. **Click** — finalizes, places N rows where the preview shows

The number of rows snaps based on mouse distance from the line. Each row is a full seating row spanning from start to end.

### Visual During Placement
- A **line** shows from start to end (first two clicks)
- As mouse moves perpendicular, **dashed row previews** appear (blue circles, dimmed)
- The distance label shows how many rows will be placed

### Implementation

```js
// In placement.js

let multiRowState = null; // tracks multi-step click state

export function startMultiRowTool() {
  multiRowState = { step: 'start', points: [] };
  store.stage.container().style.cursor = 'crosshair';

  // Override canvas click handler temporarily
  store.mainLayer.on('click.multirow', (e) => {
    const pos = getRelativePointerPosition();

    if (multiRowState.step === 'start') {
      multiRowState.points.push(pos);
      multiRowState.step = 'end';
      drawMultiRowStartPoint(pos);

    } else if (multiRowState.step === 'end') {
      multiRowState.points.push(pos);
      multiRowState.step = 'perpendicular';
      drawMultiRowLine(multiRowState.points[0], pos);

    } else if (multiRowState.step === 'perpendicular') {
      // Finalize — place all previewed rows
      finalizeMultiRows();
      cancelMultiRowTool();
    }
  });

  store.stage.on('mousemove.multirow', () => {
    if (multiRowState?.step === 'perpendicular') {
      updateMultiRowPreview();
    }
  });

  // Escape to cancel
  document.addEventListener('keydown', cancelOnEscape);
}

function cancelOnEscape(e) {
  if (e.key === 'Escape') cancelMultiRowTool();
}

function cancelMultiRowTool() {
  multiRowState = null;
  store.mainLayer.off('click.multirow');
  store.stage.off('mousemove.multirow');
  document.removeEventListener('keydown', cancelOnEscape);
  store.stage.container().style.cursor = 'default';
  clearMultiRowPreview();
}
```

### Preview Drawing

```js
let multiRowPreviewGroup = null;

function updateMultiRowPreview() {
  const [start, end] = multiRowState.points;
  const mousePos = getRelativePointerPosition();

  // Vector from start to end
  const dx = end.x - start.x;
  const dy = end.y - start.y;
  const len = Math.sqrt(dx * dx + dy * dy);
  if (len === 0) return;

  // Perpendicular unit vector
  const perpX = -dy / len;
  const perpY =  dx / len;

  // Distance mouse has moved perpendicular
  const mx = mousePos.x - start.x;
  const my = mousePos.y - start.y;
  const perpDist = mx * perpX + my * perpY;

  // Number of rows = perpDist / rowSpacing (min 1, max 20)
  const ROW_SPACING = 20; // px between rows
  const rowCount = Math.max(1, Math.min(20, Math.round(Math.abs(perpDist) / ROW_SPACING)));
  const direction = perpDist >= 0 ? 1 : -1;

  // Destroy old preview
  clearMultiRowPreview();

  // Draw preview rows
  multiRowPreviewGroup = new Konva.Group({ listening: false });
  const seatsPerRow = Math.max(2, Math.round(len / 20)); // auto-calculate seats from length

  for (let r = 0; r < rowCount; r++) {
    const offsetX = perpX * r * ROW_SPACING * direction;
    const offsetY = perpY * r * ROW_SPACING * direction;
    const angle = Math.atan2(dy, dx) * (180 / Math.PI);

    const rowGroup = buildRowPreview(
      start.x + offsetX,
      start.y + offsetY,
      seatsPerRow,
      angle
    );
    multiRowPreviewGroup.add(rowGroup);
  }

  store.mainLayer.add(multiRowPreviewGroup);
  store.mainLayer.draw();

  // Store for finalization
  multiRowState.previewRowCount = rowCount;
  multiRowState.previewSeats    = seatsPerRow;
  multiRowState.previewDir      = direction;
}

function buildRowPreview(x, y, seats, angleDeg) {
  const spacing = (SEAT_RADIUS * 2) + 2;
  const group = new Konva.Group({ x, y, rotation: angleDeg, opacity: 0.5 });
  for (let i = 0; i < seats; i++) {
    const seat = new Konva.Circle({
      x: i * spacing, y: 0,
      radius: SEAT_RADIUS,
      fill: '#e0f2fe',
      stroke: '#3b82f6',
      strokeWidth: 1,
      dash: [3, 2],
      listening: false,
    });
    group.add(seat);
  }
  return group;
}

function clearMultiRowPreview() {
  if (multiRowPreviewGroup) {
    multiRowPreviewGroup.destroy();
    multiRowPreviewGroup = null;
  }
}

function finalizeMultiRows() {
  const [start, end] = multiRowState.points;
  const dx = end.x - start.x;
  const dy = end.y - start.y;
  const len = Math.sqrt(dx * dx + dy * dy);
  if (len === 0) return;

  const perpX = -dy / len;
  const perpY =  dx / len;
  const ROW_SPACING = 20;
  const rowCount = multiRowState.previewRowCount || 1;
  const direction = multiRowState.previewDir || 1;
  const seats = multiRowState.previewSeats || 5;
  const angle = Math.atan2(dy, dx) * (180 / Math.PI);

  for (let r = 0; r < rowCount; r++) {
    const offsetX = perpX * r * ROW_SPACING * direction;
    const offsetY = perpY * r * ROW_SPACING * direction;
    const group = placeRow(
      { x: start.x + offsetX, y: start.y + offsetY },
      { type: 'row', seats }
    );
    if (group) {
      group.rotation(angle);
      store.mainLayer.add(group);
      store.objects.push(group);
    }
  }

  store.mainLayer.draw();
}
```

---

## Custom Row Tool

### How it Works
> "Click to start, drag to extend, click to place"

Two-step interaction:
1. **Click** — sets start point of the row
2. **Drag** — as you drag, preview shows a row extending from the start point in the drag direction. The angle is locked to the drag angle. The number of seats grows as you drag further.
3. **Release/Click** — finalizes the row at current length

```js
let customRowState = null;
let customRowPreview = null;

export function startCustomRowTool() {
  store.stage.container().style.cursor = 'crosshair';

  store.stage.on('mousedown.customrow', (e) => {
    if (e.target.name() === 'seat' || e.target.name() === 'table-body') return;
    const pos = getRelativePointerPosition();
    customRowState = { start: pos, dragging: true };

    store.stage.on('mousemove.customrow', () => {
      if (!customRowState?.dragging) return;
      updateCustomRowPreview();
    });
  });

  store.stage.on('mouseup.customrow', () => {
    if (!customRowState?.dragging) return;
    finalizeCustomRow();
    cancelCustomRowTool();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') cancelCustomRowTool();
  });
}

function updateCustomRowPreview() {
  const mousePos = getRelativePointerPosition();
  const { start } = customRowState;

  const dx  = mousePos.x - start.x;
  const dy  = mousePos.y - start.y;
  const len = Math.sqrt(dx * dx + dy * dy);

  const SEAT_PITCH = SEAT_RADIUS * 2 + 2;
  const seats = Math.max(1, Math.round(len / SEAT_PITCH));
  const angle = Math.atan2(dy, dx) * (180 / Math.PI);

  if (customRowPreview) customRowPreview.destroy();

  customRowPreview = buildRowPreview(start.x, start.y, seats, angle);
  customRowPreview.opacity(0.7);
  store.mainLayer.add(customRowPreview);
  store.mainLayer.draw();

  customRowState.seats = seats;
  customRowState.angle = angle;
}

function finalizeCustomRow() {
  if (!customRowState) return;
  if (customRowPreview) { customRowPreview.destroy(); customRowPreview = null; }

  const group = placeRow(customRowState.start, { type: 'row', seats: customRowState.seats || 3 });
  if (group) {
    group.rotation(customRowState.angle || 0);
    store.mainLayer.add(group);
    store.objects.push(group);
    store.mainLayer.draw();
    selectObject(group);
  }
}

function cancelCustomRowTool() {
  if (customRowPreview) { customRowPreview.destroy(); customRowPreview = null; }
  customRowState = null;
  store.stage.off('mousedown.customrow');
  store.stage.off('mousemove.customrow');
  store.stage.off('mouseup.customrow');
  store.stage.container().style.cursor = 'default';
}
```

---

## Wiring Tools to Sidebar

In `sidebar.js`, when Multi Row card is clicked:

```js
import { startMultiRowTool, startCustomRowTool } from './placement.js';

// Multi Row card click:
card.addEventListener('click', () => {
  store.activeTool = null; // clear simple tool
  startMultiRowTool();
  highlightActiveCard(card);
});

// Custom Row card click:
card.addEventListener('click', () => {
  store.activeTool = null;
  startCustomRowTool();
  highlightActiveCard(card);
});
```

---

## Acceptance Criteria
- [ ] Clicking "Multi Row" changes cursor to crosshair
- [ ] First click on canvas sets start point (small dot indicator)
- [ ] Second click sets end point, draws a line between them
- [ ] Moving mouse perpendicular shows 1-N dashed row previews
- [ ] Row count increases as mouse moves further from the line
- [ ] Third click finalizes and places solid rows matching preview count
- [ ] Clicking "Custom Row" changes cursor to crosshair
- [ ] Click + drag on canvas shows a growing row preview
- [ ] Seat count increases as you drag further
- [ ] Row angle follows drag direction
- [ ] Releasing mouse places the final row
- [ ] Escape key cancels both tools and removes preview
- [ ] After placement, tool resets to cursor mode (not stuck in multi-row mode)
