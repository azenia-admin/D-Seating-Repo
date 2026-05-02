# TASK-06 — Toolbar Actions: Dimensions Modal, Clear All & Export

## Depends On
TASK-01 (top bar buttons exist), TASK-02 (canvas/store)

## Goal
Implement the three top-bar action buttons (Clear All, Save stub, Export stub) and the "Dimensions" modal that lets the user set room width and height.

---

## Top Bar Buttons

From screenshots:
- **Dimensions** — grey button with gear/settings icon, top left area. Opens a modal to set room size
- **Clear All** — red button. Removes all objects from canvas after confirmation
- **Save** — blue button. For now just `console.log` the store state (no DB yet)
- **Export** — dark button. Opens a basic export options modal (PNG download)

---

## 1. Dimensions Modal

### Trigger
`document.getElementById('btn-dimensions')` click

### Modal Content

```html
<div id="modal-dimensions" class="sp-modal-overlay" style="display:none">
  <div class="sp-modal">
    <div class="sp-modal-header">
      <span>Room Dimensions</span>
      <button class="sp-modal-close" id="dim-modal-close">×</button>
    </div>
    <div class="sp-modal-body">
      <div class="sp-modal-row">
        <label>Width (feet)</label>
        <input type="number" id="dim-width" value="90" min="10" max="500" step="1"/>
      </div>
      <div class="sp-modal-row">
        <label>Height (feet)</label>
        <input type="number" id="dim-height" value="90" min="10" max="500" step="1"/>
      </div>
    </div>
    <div class="sp-modal-footer">
      <button id="dim-cancel" class="btn btn-sm btn-outline-secondary">Cancel</button>
      <button id="dim-apply"  class="btn btn-sm btn-primary">Apply</button>
    </div>
  </div>
</div>
```

### JS Logic (`resources/js/seat-planner/toolbar.js`)

```js
import { store } from './store.js';
import { redrawRoom } from './canvas.js';

export function initToolbar() {
  initDimensionsModal();
  initClearAll();
  initSave();
  initExport();
}

function initDimensionsModal() {
  const modal  = document.getElementById('modal-dimensions');
  const btnOpen = document.getElementById('btn-dimensions');
  const btnClose = document.getElementById('dim-modal-close');
  const btnCancel = document.getElementById('dim-cancel');
  const btnApply  = document.getElementById('dim-apply');

  btnOpen.addEventListener('click', () => {
    document.getElementById('dim-width').value  = store.roomWidth;
    document.getElementById('dim-height').value = store.roomHeight;
    modal.style.display = 'flex';
  });

  [btnClose, btnCancel].forEach(b => {
    b.addEventListener('click', () => { modal.style.display = 'none'; });
  });

  btnApply.addEventListener('click', () => {
    const w = parseInt(document.getElementById('dim-width').value);
    const h = parseInt(document.getElementById('dim-height').value);

    if (isNaN(w) || isNaN(h) || w < 10 || h < 10) {
      alert('Please enter valid dimensions (minimum 10 feet)');
      return;
    }

    store.roomWidth  = w;
    store.roomHeight = h;

    // Update top bar display
    document.getElementById('room-dimensions').textContent = `${w}' × ${h}'`;

    // Redraw room on canvas
    redrawRoom();

    modal.style.display = 'none';
  });

  // Close on overlay click
  modal.addEventListener('click', (e) => {
    if (e.target === modal) modal.style.display = 'none';
  });
}
```

### `redrawRoom()` in `canvas.js`

Export this function so toolbar.js can call it:

```js
export function redrawRoom() {
  // Clear main layer and redraw room background + grid
  // Keep placed objects (they're separate from room bg)
  store.mainLayer.find('.room-bg, .grid-dot').forEach(node => node.destroy());
  drawRoom(store.mainLayer);
  fitRoomToView();
  store.mainLayer.draw();
}
```

Mark room rect and dots with names so they can be found:
```js
roomRect.name('room-bg');
dot.name('grid-dot');
```

---

## 2. Clear All

```js
function initClearAll() {
  document.getElementById('btn-clear-all').addEventListener('click', () => {
    if (!confirm('Clear all objects from the canvas? This cannot be undone.')) return;

    // Remove all placed objects (keep room bg and grid)
    store.objects.forEach(obj => obj.destroy());
    store.objects = [];
    store.selectedNode = null;

    // Clear selection handles
    if (store.selectionLayer) {
      store.selectionLayer.destroyChildren();
      store.selectionLayer.draw();
    }

    // Hide right panel
    document.getElementById('right-panel-content').style.display = 'none';
    document.getElementById('right-panel-empty').style.display = 'block';

    store.mainLayer.draw();
  });
}
```

---

## 3. Save (stub — no DB yet)

```js
function initSave() {
  document.getElementById('btn-save').addEventListener('click', () => {
    const data = {
      roomWidth:  store.roomWidth,
      roomHeight: store.roomHeight,
      objects: store.objects.map(obj => ({
        id:         obj.id(),
        type:       obj.getAttr('objectType'),
        x:          obj.x(),
        y:          obj.y(),
        rotation:   obj.rotation(),
        seats:      obj.getAttr('seats'),
        tableType:  obj.getAttr('tableType'),
        label:      obj.getAttr('label'),
        category:   obj.getAttr('category'),
      })),
    };
    console.log('Floor plan data:', JSON.stringify(data, null, 2));
    showToast('Layout saved (console only — DB integration coming)');
  });
}
```

---

## 4. Export (PNG download)

```js
function initExport() {
  document.getElementById('btn-export').addEventListener('click', () => {
    // Hide selection handles temporarily
    if (store.selectionLayer) store.selectionLayer.hide();

    // Export the stage as PNG
    const dataURL = store.stage.toDataURL({
      mimeType: 'image/png',
      quality: 1,
      pixelRatio: 2, // retina quality
    });

    if (store.selectionLayer) store.selectionLayer.show();
    store.selectionLayer?.draw();

    // Trigger download
    const link = document.createElement('a');
    link.download = 'floor-plan.png';
    link.href = dataURL;
    link.click();
  });
}
```

---

## 5. Toast Notification (utility)

Add a simple toast for feedback:

```js
// In a shared utils.js
export function showToast(message, type = 'success') {
  const existing = document.getElementById('sp-toast');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.id = 'sp-toast';
  toast.className = `sp-toast sp-toast-${type}`;
  toast.textContent = message;
  document.body.appendChild(toast);

  setTimeout(() => toast.classList.add('visible'), 10);
  setTimeout(() => {
    toast.classList.remove('visible');
    setTimeout(() => toast.remove(), 300);
  }, 2500);
}
```

CSS:
```css
.sp-toast {
  position: fixed;
  bottom: 24px;
  left: 50%;
  transform: translateX(-50%) translateY(20px);
  background: #1f2937;
  color: #fff;
  padding: 8px 20px;
  border-radius: 20px;
  font-size: 13px;
  opacity: 0;
  transition: opacity 0.2s, transform 0.2s;
  z-index: 9999;
  pointer-events: none;
}
.sp-toast.visible {
  opacity: 1;
  transform: translateX(-50%) translateY(0);
}
.sp-toast.sp-toast-error { background: #dc2626; }
```

---

## Modal CSS

```css
.sp-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}
.sp-modal {
  background: #fff;
  border-radius: 10px;
  width: 320px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.2);
  overflow: hidden;
}
.sp-modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 18px;
  font-weight: 600;
  font-size: 14px;
  border-bottom: 1px solid #f0f0f0;
}
.sp-modal-close {
  background: none; border: none; font-size: 20px;
  cursor: pointer; color: #999; padding: 0;
}
.sp-modal-body { padding: 18px; }
.sp-modal-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
  font-size: 13px;
}
.sp-modal-row label { color: #555; }
.sp-modal-row input {
  width: 100px; padding: 5px 8px;
  border: 1px solid #ddd; border-radius: 4px; font-size: 13px;
}
.sp-modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding: 12px 18px;
  border-top: 1px solid #f0f0f0;
}
```

---

## Wire up in `app.js`

```js
import { initToolbar } from './toolbar.js';

document.addEventListener('DOMContentLoaded', () => {
  initCanvas();
  initSidebar();
  initRightPanel();
  initToolbar(); // add this
});
```

---

## Acceptance Criteria
- [ ] "Dimensions" button opens a modal with width and height inputs pre-filled
- [ ] Applying dimensions updates the room size on canvas and the `90' × 90'` display in top bar
- [ ] Applying dimensions redraws the room rect and dot grid at new size
- [ ] "Clear All" shows a confirm dialog
- [ ] After confirming, all placed objects removed, canvas shows only empty room
- [ ] "Save" button logs floor plan JSON to browser console (formatted)
- [ ] "Export" button downloads a PNG of the current canvas (selection handles hidden in export)
- [ ] Toast notification appears after save
- [ ] Modal closes on overlay click, Cancel, and Close (×) button
- [ ] Min dimension validation works (can't set room to 0 or negative)
