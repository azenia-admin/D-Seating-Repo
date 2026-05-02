# TASK-02 — Konva Canvas Engine: Stage, Grid, Zoom & Pan

## Depends On
TASK-01 must be complete (layout scaffold exists)

## Goal
Set up the Konva stage inside the canvas wrapper. Implement the dot-grid background, zoom with +/− buttons and mouse wheel, and pan with the on-screen pan controls and middle-mouse drag.

---

## What the Canvas Looks Like (from screenshots)

- Background: light grey `#f0f0f0`
- Inside the stage: a **white rectangle** representing the room (e.g. 90' × 90')
- The white room area has a **dot grid** pattern — evenly spaced small dots (not lines)
- Dot color: `#c8c8c8` approximately, small ~2px dots, ~20px apart
- The room rect has a subtle border/shadow
- Zoom starts at **2%** (very zoomed out — whole room visible)
- Zoom control shows `2%` and has `−` and `+` buttons
- Pan controls: a circle with up/down/left/right arrow buttons

---

## File to Implement

`resources/js/seat-planner/canvas.js`

---

## Implementation Details

### Konva Stage Setup

```js
import Konva from 'konva';
import { store } from './store.js';

export function initCanvas() {
  const container = document.getElementById('konva-container');
  const width  = container.offsetWidth;
  const height = container.offsetHeight;

  // Create stage
  const stage = new Konva.Stage({
    container: 'konva-container',
    width,
    height,
    draggable: false, // we control pan manually
  });
  store.stage = stage;

  // Layer for background (grid) — never transforms
  const bgLayer = new Konva.Layer();

  // Layer for all placed objects — this one gets scaled/panned
  const mainLayer = new Konva.Layer();
  store.mainLayer = mainLayer;

  stage.add(bgLayer);
  stage.add(mainLayer);

  // Draw room + grid on bgLayer
  drawRoom(bgLayer, mainLayer);

  // Fit room to view on init
  fitRoomToView();

  // Wire up zoom and pan controls
  initZoomControls();
  initPanControls();
  initMouseWheelZoom();
  initMiddleMousePan();

  // Handle window resize
  window.addEventListener('resize', () => {
    stage.width(container.offsetWidth);
    stage.height(container.offsetHeight);
    bgLayer.draw();
  });
}
```

### Room + Dot Grid

The room size in pixels: use a scale where **1 foot = 10px** at 100% zoom.
So 90' × 90' = 900px × 900px at 100%.

At 2% zoom, that's 18px × 18px visible — but Konva's scale handles this.

```js
const FOOT_TO_PX = 10; // 1 foot = 10px at scale 1.0

function drawRoom(bgLayer, mainLayer) {
  const { roomWidth, roomHeight } = store;
  const roomPxW = roomWidth  * FOOT_TO_PX;
  const roomPxH = roomHeight * FOOT_TO_PX;

  // White room background
  const roomRect = new Konva.Rect({
    x: 0,
    y: 0,
    width: roomPxW,
    height: roomPxH,
    fill: '#ffffff',
    stroke: '#cccccc',
    strokeWidth: 1,
    shadowColor: 'rgba(0,0,0,0.1)',
    shadowBlur: 8,
    shadowOffsetX: 2,
    shadowOffsetY: 2,
  });
  mainLayer.add(roomRect);

  // Dot grid — draw dots every 20px (= 2 feet at FOOT_TO_PX=10)
  drawDotGrid(mainLayer, roomPxW, roomPxH);
}

function drawDotGrid(layer, width, height) {
  const spacing = 20; // pixels between dots
  const dotRadius = 1; // dot size

  for (let x = spacing; x < width; x += spacing) {
    for (let y = spacing; y < height; y += spacing) {
      const dot = new Konva.Circle({
        x,
        y,
        radius: dotRadius,
        fill: '#c8c8c8',
        listening: false, // dots don't need events
      });
      layer.add(dot);
    }
  }
}
```

### Fit Room to View on Init

Center the room and scale so it fills ~85% of the canvas area.

```js
function fitRoomToView() {
  const { stage, mainLayer, roomWidth, roomHeight } = store;
  const roomPxW = roomWidth  * FOOT_TO_PX;
  const roomPxH = roomHeight * FOOT_TO_PX;

  const scaleX = (stage.width()  * 0.85) / roomPxW;
  const scaleY = (stage.height() * 0.85) / roomPxH;
  const scale  = Math.min(scaleX, scaleY);

  mainLayer.scale({ x: scale, y: scale });

  // Center
  const offsetX = (stage.width()  - roomPxW * scale) / 2;
  const offsetY = (stage.height() - roomPxH * scale) / 2;
  mainLayer.position({ x: offsetX, y: offsetY });

  store.zoomLevel = scale;
  updateZoomDisplay();
  mainLayer.draw();
}
```

### Zoom Controls

```js
const ZOOM_STEP   = 1.25;
const ZOOM_MIN    = 0.01;
const ZOOM_MAX    = 5;

function initZoomControls() {
  document.getElementById('zoom-in').addEventListener('click', () => zoom(ZOOM_STEP));
  document.getElementById('zoom-out').addEventListener('click', () => zoom(1 / ZOOM_STEP));
}

function zoom(factor) {
  const { mainLayer, stage } = store;
  const oldScale = mainLayer.scaleX();
  const newScale = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, oldScale * factor));

  // Zoom toward center of stage
  const centerX = stage.width()  / 2;
  const centerY = stage.height() / 2;

  const oldPos = mainLayer.position();
  const newPos = {
    x: centerX - (centerX - oldPos.x) * (newScale / oldScale),
    y: centerY - (centerY - oldPos.y) * (newScale / oldScale),
  };

  mainLayer.scale({ x: newScale, y: newScale });
  mainLayer.position(newPos);
  mainLayer.draw();

  store.zoomLevel = newScale;
  updateZoomDisplay();
}

function updateZoomDisplay() {
  const pct = Math.round(store.zoomLevel * 100);
  document.getElementById('zoom-level').textContent = pct + '%';
}
```

### Mouse Wheel Zoom

```js
function initMouseWheelZoom() {
  const container = document.getElementById('konva-container');
  container.addEventListener('wheel', (e) => {
    e.preventDefault();
    const factor = e.deltaY < 0 ? ZOOM_STEP : 1 / ZOOM_STEP;
    zoomToPoint(factor, { x: e.offsetX, y: e.offsetY });
  }, { passive: false });
}

function zoomToPoint(factor, pointer) {
  const { mainLayer } = store;
  const oldScale = mainLayer.scaleX();
  const newScale  = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, oldScale * factor));

  const oldPos = mainLayer.position();
  const newPos = {
    x: pointer.x - (pointer.x - oldPos.x) * (newScale / oldScale),
    y: pointer.y - (pointer.y - oldPos.y) * (newScale / oldScale),
  };

  mainLayer.scale({ x: newScale, y: newScale });
  mainLayer.position(newPos);
  mainLayer.draw();

  store.zoomLevel = newScale;
  updateZoomDisplay();
}
```

### Middle Mouse Pan

```js
function initMiddleMousePan() {
  const container = document.getElementById('konva-container');
  let isPanning = false;
  let lastPos   = { x: 0, y: 0 };

  container.addEventListener('mousedown', (e) => {
    if (e.button === 1) { // middle mouse
      isPanning = true;
      lastPos = { x: e.clientX, y: e.clientY };
      e.preventDefault();
    }
  });

  container.addEventListener('mousemove', (e) => {
    if (!isPanning) return;
    const dx = e.clientX - lastPos.x;
    const dy = e.clientY - lastPos.y;
    const pos = store.mainLayer.position();
    store.mainLayer.position({ x: pos.x + dx, y: pos.y + dy });
    store.mainLayer.draw();
    lastPos = { x: e.clientX, y: e.clientY };
  });

  window.addEventListener('mouseup', () => { isPanning = false; });
}
```

### Pan Button Controls

```js
const PAN_STEP = 50; // pixels

function initPanControls() {
  document.querySelector('.pan-up')    .addEventListener('click', () => pan(0, -PAN_STEP));
  document.querySelector('.pan-down')  .addEventListener('click', () => pan(0,  PAN_STEP));
  document.querySelector('.pan-left')  .addEventListener('click', () => pan(-PAN_STEP, 0));
  document.querySelector('.pan-right') .addEventListener('click', () => pan( PAN_STEP, 0));
  document.querySelector('.pan-center').addEventListener('click', () => fitRoomToView());
}

function pan(dx, dy) {
  const pos = store.mainLayer.position();
  store.mainLayer.position({ x: pos.x + dx, y: pos.y + dy });
  store.mainLayer.draw();
}
```

### Konva Installation

Add to `package.json`:
```json
"konva": "^9.3.6"
```

Run: `npm install`

Import in `app.js`:
```js
import Konva from 'konva';
```

---

## Acceptance Criteria
- [ ] White room rectangle visible on grey canvas background
- [ ] Dot grid visible inside the room (not lines — dots only)
- [ ] Room is centered and fits the viewport at ~2% zoom on load
- [ ] Zoom display shows correct percentage
- [ ] `+` and `−` buttons zoom in/out smoothly
- [ ] Mouse wheel zooms toward cursor position
- [ ] Middle mouse drag pans the canvas
- [ ] Pan arrow buttons move canvas 50px per click
- [ ] Center button (●) resets to fit-to-view
- [ ] Resize window — canvas adjusts without breaking
