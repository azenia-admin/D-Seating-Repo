# TASK-05 — Selection System & Right Panel Properties

## Depends On
TASK-04 (objects exist on canvas)

## Goal
Implement the selection system: clicking an object shows selection handles on canvas and populates the right panel with that object's editable properties.

---

## Selection Visual (from screenshots)

When an object is selected:

### For a Seating Row:
- A **blue dashed/solid bounding rectangle** drawn around the group
- **Two yellow square handles** at the left and right ends (resize/extend)
- **Green circular handle** above center — rotation control (shows rotation arrows icon)
- **Blue dot** below the green handle — some secondary handle
- Right panel title changes to **"ROW"** or **"2 ROWS"** (uppercase)

### For a Table:
- **Green circular handle** (rotation, top center)
- **Red circular handle with X** (delete button, top right of table)
- A **blue dot** somewhere for drag anchor
- Right panel title: **"TABLE"**

### No selection handle transformer — implement custom handles, NOT Konva.Transformer.

---

## Files to Implement

- `resources/js/seat-planner/selection.js`
- `resources/js/seat-planner/right-panel.js`

---

## `selection.js`

```js
import Konva from 'konva';
import { store } from './store.js';
import { renderRightPanel } from './right-panel.js';

let selectionLayer;   // dedicated layer for handles
let activeHandles = []; // track handle shapes for cleanup

export function initSelection(stage) {
  selectionLayer = new Konva.Layer();
  stage.add(selectionLayer);
  store.selectionLayer = selectionLayer;

  // Click on stage background = deselect
  stage.on('click', (e) => {
    if (e.target === stage) {
      deselectAll();
    }
  });
}

export function selectObject(group) {
  deselectAll();
  store.selectedNode = group;

  const type = group.getAttr('objectType');

  if (type === 'row')   drawRowHandles(group);
  if (type === 'table') drawTableHandles(group);
  if (type === 'shape') drawShapeHandles(group);
  if (type === 'text')  drawShapeHandles(group); // same basic handles

  renderRightPanel(group);
  selectionLayer.draw();
}

export function deselectAll() {
  store.selectedNode = null;
  activeHandles.forEach(h => h.destroy());
  activeHandles = [];
  selectionLayer.draw();

  // Show empty right panel
  document.getElementById('right-panel-content').style.display = 'none';
  document.getElementById('right-panel-empty').style.display = 'block';
}
```

---

## Drawing Selection Handles

### Helper: get bounding box in layer coordinates

```js
function getGroupBBox(group) {
  const layer = store.mainLayer;
  const rect  = group.getClientRect({ relativeTo: layer });
  return rect; // { x, y, width, height }
}
```

### Row Handles

```js
function drawRowHandles(group) {
  const bbox  = getGroupBBox(group);
  const layer = store.mainLayer;
  const scale = layer.scaleX();
  const lpos  = layer.position();

  // Convert layer coords to stage coords
  function toStage(lx, ly) {
    return { x: lx * scale + lpos.x, y: ly * scale + lpos.y };
  }

  const tl = toStage(bbox.x, bbox.y);
  const w  = bbox.width  * scale;
  const h  = bbox.height * scale;

  // Blue bounding rectangle
  const boundRect = new Konva.Rect({
    x: tl.x - 4, y: tl.y - 4,
    width: w + 8, height: h + 8,
    fill: 'transparent',
    stroke: '#3b82f6',
    strokeWidth: 1.5,
    dash: [4, 3],
    listening: false,
    name: 'selection-handle',
  });

  // Green rotation handle (top center)
  const rotCenter = toStage(bbox.x + bbox.width / 2, bbox.y - 20);
  const rotHandle = new Konva.Circle({
    x: rotCenter.x, y: rotCenter.y,
    radius: 10,
    fill: '#22c55e',
    stroke: '#16a34a',
    strokeWidth: 1,
    cursor: 'crosshair',
    name: 'selection-handle',
  });
  // Rotation icon inside (simple arrows text)
  const rotIcon = new Konva.Text({
    x: rotCenter.x - 7, y: rotCenter.y - 7,
    text: '↻',
    fontSize: 13,
    fill: '#fff',
    listening: false,
    name: 'selection-handle',
  });

  // Blue dot below green handle
  const blueDot = new Konva.Circle({
    x: rotCenter.x, y: rotCenter.y + 16,
    radius: 4,
    fill: '#3b82f6',
    listening: false,
    name: 'selection-handle',
  });

  // Yellow square handles — left end and right end
  const leftHandlePos  = toStage(bbox.x, bbox.y + bbox.height / 2);
  const rightHandlePos = toStage(bbox.x + bbox.width, bbox.y + bbox.height / 2);

  const leftHandle = makeSquareHandle(leftHandlePos.x, leftHandlePos.y);
  const rightHandle = makeSquareHandle(rightHandlePos.x, rightHandlePos.y);

  [boundRect, rotHandle, rotIcon, blueDot, leftHandle, rightHandle].forEach(h => {
    selectionLayer.add(h);
    activeHandles.push(h);
  });

  // Rotation drag logic on rotHandle
  addRotationDrag(rotHandle, group);
}
```

```js
function makeSquareHandle(x, y) {
  const handle = new Konva.Rect({
    x: x - 6, y: y - 6,
    width: 12, height: 12,
    fill: '#fbbf24',
    stroke: '#d97706',
    strokeWidth: 1,
    cornerRadius: 2,
    cursor: 'ew-resize',
    name: 'selection-handle',
  });
  activeHandles.push(handle);
  return handle;
}
```

### Table Handles

```js
function drawTableHandles(group) {
  const layer = store.mainLayer;
  const bbox  = getGroupBBox(group);
  const scale = layer.scaleX();
  const lpos  = layer.position();

  function toStage(lx, ly) {
    return { x: lx * scale + lpos.x, y: ly * scale + lpos.y };
  }

  const topCenter = toStage(bbox.x + bbox.width / 2, bbox.y - 18);
  const topRight  = toStage(bbox.x + bbox.width + 10, bbox.y - 10);

  // Green rotation handle
  const rotHandle = new Konva.Circle({
    x: topCenter.x, y: topCenter.y,
    radius: 10,
    fill: '#22c55e',
    stroke: '#16a34a',
    strokeWidth: 1,
    cursor: 'crosshair',
    name: 'selection-handle',
  });
  const rotIcon = new Konva.Text({
    x: topCenter.x - 7, y: topCenter.y - 7,
    text: '↻', fontSize: 13, fill: '#fff',
    listening: false, name: 'selection-handle',
  });

  // Blue dot below green
  const blueDot = new Konva.Circle({
    x: topCenter.x, y: topCenter.y + 16,
    radius: 4, fill: '#3b82f6',
    listening: false, name: 'selection-handle',
  });

  // Red delete handle
  const delHandle = new Konva.Circle({
    x: topRight.x, y: topRight.y,
    radius: 10,
    fill: '#ef4444',
    stroke: '#dc2626',
    strokeWidth: 1,
    cursor: 'pointer',
    name: 'selection-handle',
  });
  const delIcon = new Konva.Text({
    x: topRight.x - 6, y: topRight.y - 7,
    text: '✕', fontSize: 12, fill: '#fff',
    listening: false, name: 'selection-handle',
  });

  delHandle.on('click', () => deleteSelectedObject());

  [rotHandle, rotIcon, blueDot, delHandle, delIcon].forEach(h => {
    selectionLayer.add(h);
    activeHandles.push(h);
  });

  addRotationDrag(rotHandle, group);
}
```

### Shape Handles (simple bounding box)

```js
function drawShapeHandles(group) {
  // Same as row handles but without yellow end handles
  const bbox  = getGroupBBox(group);
  const scale = store.mainLayer.scaleX();
  const lpos  = store.mainLayer.position();
  function toStage(lx, ly) { return { x: lx * scale + lpos.x, y: ly * scale + lpos.y }; }

  const tl = toStage(bbox.x, bbox.y);
  const w  = bbox.width * scale;
  const h  = bbox.height * scale;

  const boundRect = new Konva.Rect({
    x: tl.x - 4, y: tl.y - 4,
    width: w + 8, height: h + 8,
    fill: 'transparent',
    stroke: '#3b82f6', strokeWidth: 1.5,
    dash: [4, 3], listening: false,
    name: 'selection-handle',
  });

  const rotCenter = toStage(bbox.x + bbox.width / 2, bbox.y - 20);
  const rotHandle = new Konva.Circle({
    x: rotCenter.x, y: rotCenter.y,
    radius: 10, fill: '#22c55e',
    stroke: '#16a34a', strokeWidth: 1,
    cursor: 'crosshair', name: 'selection-handle',
  });

  [boundRect, rotHandle].forEach(h => {
    selectionLayer.add(h);
    activeHandles.push(h);
  });
  addRotationDrag(rotHandle, group);
}
```

---

## Rotation Drag

```js
function addRotationDrag(rotHandle, group) {
  let startAngle = 0;
  let startRotation = 0;

  rotHandle.on('mousedown', (e) => {
    e.cancelBubble = true;
    const center = getGroupCenter(group);
    const pos = store.stage.getPointerPosition();
    startAngle = Math.atan2(pos.y - center.y, pos.x - center.x);
    startRotation = group.rotation();

    const onMove = () => {
      const p = store.stage.getPointerPosition();
      const angle = Math.atan2(p.y - center.y, p.x - center.x);
      const delta = (angle - startAngle) * (180 / Math.PI);
      group.rotation(startRotation + delta);
      store.mainLayer.draw();
      selectObject(group); // redraw handles
    };

    const onUp = () => {
      window.removeEventListener('mousemove', onMove);
      window.removeEventListener('mouseup', onUp);
    };

    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', onUp);
  });
}

function getGroupCenter(group) {
  const layer = store.mainLayer;
  const bbox  = group.getClientRect({ relativeTo: layer });
  const scale = layer.scaleX();
  const lpos  = layer.position();
  return {
    x: (bbox.x + bbox.width / 2)  * scale + lpos.x,
    y: (bbox.y + bbox.height / 2) * scale + lpos.y,
  };
}
```

---

## Delete Selected Object

```js
export function deleteSelectedObject() {
  const node = store.selectedNode;
  if (!node) return;

  node.destroy();
  store.objects = store.objects.filter(o => o !== node);
  deselectAll();
  store.mainLayer.draw();
}

// Wire Delete key
document.addEventListener('keydown', (e) => {
  if ((e.key === 'Delete' || e.key === 'Backspace') && store.selectedNode) {
    // Don't delete if user is typing in an input
    if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA') return;
    deleteSelectedObject();
  }
});
```

---

## `right-panel.js` — Property Panel

```js
import { store } from './store.js';
import { deleteSelectedObject } from './selection.js';

export function initRightPanel() {
  // Initial empty state
  document.getElementById('right-panel-empty').style.display = 'block';
  document.getElementById('right-panel-content').style.display = 'none';
}

export function renderRightPanel(group) {
  const type = group.getAttr('objectType');

  document.getElementById('right-panel-empty').style.display = 'none';
  const content = document.getElementById('right-panel-content');
  content.style.display = 'block';
  content.innerHTML = '';

  switch (type) {
    case 'row':   content.appendChild(buildRowPanel(group));   break;
    case 'table': content.appendChild(buildTablePanel(group)); break;
    case 'shape': content.appendChild(buildShapePanel(group)); break;
    default:      content.innerHTML = '<p style="color:#999;font-size:13px">No properties</p>';
  }
}
```

### Row Right Panel

Matches screenshot exactly — title "ROW", sections: Category, Row, Section labeling, Row labeling, Seat labeling

```js
function buildRowPanel(group) {
  const div = document.createElement('div');
  div.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">ROW</span>
      <button class="rp-close" onclick="deselectAllFromPanel()">×</button>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Category</div>
      <select class="rp-select-full" onchange="updateProp(this, 'category')">
        <option value="">No category assigned</option>
      </select>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Row</div>
      <div class="rp-row">
        <label>Number of seats</label>
        <span class="rp-value">${group.getAttr('seats') || 1}</span>
      </div>
      <div class="rp-row">
        <label>Curve</label>
        <input type="number" value="${group.getAttr('curve') || 0}" step="0.1"
               onchange="updateGroupAttr('${group.id()}', 'curve', this.value)"/>
      </div>
      <div class="rp-row">
        <label>Seat spacing</label>
        <div style="display:flex;align-items:center;gap:4px">
          <input type="number" value="1.0" step="0.1" style="width:60px"
                 onchange="updateGroupAttr('${group.id()}', 'seatSpacing', this.value)"/>
          <span style="color:#999;font-size:12px">pt</span>
        </div>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Section labeling</div>
      <input type="text" class="rp-input-full" placeholder="Section label"
             onchange="updateGroupAttr('${group.id()}', 'sectionLabel', this.value)"/>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Row labeling</div>
      <div class="rp-row">
        <label>Enabled</label>
        <input type="checkbox" checked onchange="updateGroupAttr('${group.id()}', 'rowLabelEnabled', this.checked)"/>
      </div>
      <div class="rp-row">
        <label>Labels</label>
        <select onchange="updateGroupAttr('${group.id()}', 'rowLabelType', this.value)">
          <option value="numeric">1, 2, 3…</option>
          <option value="alpha">A, B, C…</option>
        </select>
      </div>
      <div class="rp-row">
        <label>Start at</label>
        <div style="display:flex;align-items:center;gap:4px">
          <button class="rp-step-btn" onclick="stepAttr('${group.id()}', 'rowStart', -1)">‹</button>
          <span>1</span>
          <button class="rp-step-btn" onclick="stepAttr('${group.id()}', 'rowStart', 1)">›</button>
        </div>
      </div>
      <div class="rp-row">
        <label>Direction</label>
        <button class="rp-dir-btn">⇄</button>
      </div>
      <div class="rp-row">
        <label>Position</label>
        <div class="rp-position-dots">
          <span>1</span>
          ${Array(7).fill('<span class="rp-dot"></span>').join('')}
          <span>1</span>
        </div>
      </div>
      <div class="rp-row">
        <label>Displayed type</label>
        <select>
          <option>Row</option>
          <option>Section</option>
        </select>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Seat labeling</div>
      <div class="rp-row">
        <label>Enabled</label>
        <input type="checkbox" onchange="updateGroupAttr('${group.id()}', 'seatLabelEnabled', this.checked)"/>
      </div>
      <div class="rp-row">
        <label>Labels</label>
        <select>
          <option value="numeric">1, 2, 3…</option>
          <option value="alpha">A, B, C…</option>
        </select>
      </div>
      <div class="rp-row">
        <label>Start at</label>
        <div style="display:flex;align-items:center;gap:4px">
          <button class="rp-step-btn">‹</button>
          <span>1</span>
          <button class="rp-step-btn">›</button>
        </div>
      </div>
      <div class="rp-row">
        <label>Direction</label>
        <button class="rp-dir-btn">⇄</button>
      </div>
      <div class="rp-row">
        <label>Displayed type</label>
        <select>
          <option>Seat</option>
          <option>Row</option>
        </select>
      </div>
    </div>
  `;
  return div;
}
```

### Table Right Panel

```js
function buildTablePanel(group) {
  const div = document.createElement('div');
  div.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">TABLE</span>
      <button class="rp-close">×</button>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Category</div>
      <select class="rp-select-full">
        <option value="">No category assigned</option>
      </select>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Table</div>
      <div class="rp-row">
        <label>Chairs</label>
        <span class="rp-value">${group.getAttr('chairs') || 0} chairs</span>
      </div>
      <div class="rp-row">
        <label>Open spaces</label>
        <input type="number" value="0" min="0" style="width:60px"/>
      </div>
      <div class="rp-row">
        <label>Automatic radius</label>
        <input type="checkbox" checked/>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Shape</div>
      <div class="rp-row">
        <label>Rotation</label>
        <div style="display:flex;align-items:center;gap:4px">
          <input type="number" value="${Math.round(group.rotation())}" style="width:60px"
                 onchange="updateRotation('${group.id()}', this.value)"/>
          <span style="color:#999;font-size:12px">°</span>
        </div>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Section labeling</div>
      <input type="text" class="rp-input-full" placeholder="Section label"/>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Table labeling</div>
      <div class="rp-row">
        <label>Label</label>
      </div>
      <input type="text" class="rp-input-full" placeholder="Table label"
             value="${group.getAttr('label') || ''}"
             onchange="updateTableLabel('${group.id()}', this.value)"/>
      <div class="rp-row" style="margin-top:8px">
        <label>Visible</label>
        <input type="checkbox" checked/>
      </div>
    </div>
  `;
  return div;
}
```

---

## Right Panel CSS additions

```css
.rp-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
  padding-bottom: 10px;
  border-bottom: 1px solid #f0f0f0;
}
.rp-title { font-weight: 700; font-size: 14px; letter-spacing: 0.5px; }
.rp-close {
  background: none; border: none; font-size: 18px; cursor: pointer;
  color: #999; padding: 0; line-height: 1;
}
.rp-select-full, .rp-input-full {
  width: 100%; padding: 5px 8px; border: 1px solid #ddd;
  border-radius: 4px; font-size: 13px; box-sizing: border-box;
}
.rp-value { font-weight: 500; font-size: 13px; color: #222; }
.rp-step-btn {
  width: 22px; height: 22px; border: 1px solid #ddd; border-radius: 3px;
  background: #f8f8f8; cursor: pointer; font-size: 13px;
  display: flex; align-items: center; justify-content: center;
}
.rp-dir-btn {
  padding: 3px 10px; border: 1px solid #ddd; border-radius: 3px;
  background: #f8f8f8; cursor: pointer; font-size: 14px;
}
.rp-dot {
  width: 10px; height: 10px; border-radius: 50%;
  background: #d1d5db; display: inline-block;
}
.rp-position-dots { display: flex; align-items: center; gap: 3px; font-size: 12px; }
```

---

## Acceptance Criteria
- [ ] Clicking a row shows blue bounding rect + green rotation handle + yellow end handles + blue dot
- [ ] Clicking a table shows green rotation handle + red delete handle + blue dot
- [ ] Right panel shows "ROW" title when a row is selected
- [ ] Right panel shows "TABLE" title when a table is selected
- [ ] Right panel shows correct number of seats for selected row
- [ ] Clicking canvas background deselects and hides right panel content
- [ ] Delete key removes selected object from canvas
- [ ] Red delete handle on table also removes it
- [ ] Rotation handle drag rotates the object
- [ ] All right panel inputs/selects are visible and styled correctly
