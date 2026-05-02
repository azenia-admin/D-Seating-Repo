# TASK-01 — Project Setup & Layout Scaffold

## Stack
- Laravel 11 (Blade + Vite)
- Konva.js (canvas engine)
- Vanilla JS (no framework, keep it simple)
- Bootstrap 5 (layout only)

## Goal
Create the base Laravel project structure and the full 3-panel layout that matches the Floor Plan Designer UI.

---

## Layout Overview

The UI has 3 columns:

```
+------------------+------------------------------------+------------------+
|   Left Sidebar   |         Canvas Area                |   Right Panel    |
|   ~260px fixed   |         flex-grow                  |   ~320px fixed   |
+------------------+------------------------------------+------------------+
```

**Top bar** (full width, above everything):
- Left: "Floor Plan Designer" title + "Dimensions" button (gear icon)
- Center: Room dimensions display e.g. `90' × 90'`
- Right: "Clear All" (red), "Save" (blue), "Export" (dark) buttons

---

## File Structure to Create

```
resources/
  views/
    layouts/
      app.blade.php          ← base layout with Vite assets
    seat-planner/
      index.blade.php        ← main view, 3-panel layout
  js/
    seat-planner/
      app.js                 ← entry point, initializes everything
      canvas.js              ← Konva stage setup
      sidebar.js             ← left panel tab switching
      right-panel.js         ← right panel property display
      store.js               ← simple JS object as state (no DB yet)
  css/
    seat-planner.css         ← custom styles on top of Bootstrap

routes/
  web.php                    ← add GET /seat-planner route

vite.config.js               ← ensure seat-planner/app.js is included
```

---

## Detailed Implementation Instructions

### 1. Route (`routes/web.php`)
```php
Route::get('/seat-planner', function () {
    return view('seat-planner.index');
})->name('seat-planner.index');
```

### 2. Base Layout (`resources/views/layouts/app.blade.php`)
Standard Bootstrap 5 layout. Include:
- `@vite(['resources/css/seat-planner.css', 'resources/js/seat-planner/app.js'])`
- No extra navbar — the seat planner has its own top bar

### 3. Main View (`resources/views/seat-planner/index.blade.php`)

Full viewport height layout. Structure:

```html
<div id="seat-planner-app">

  <!-- TOP BAR -->
  <div id="top-bar">
    <div class="top-bar-left">
      <span class="app-title">Floor Plan Designer</span>
      <button id="btn-dimensions" class="btn btn-sm btn-outline-secondary">
        <i class="icon-settings"></i> Dimensions
      </button>
    </div>
    <div class="top-bar-center">
      <span id="room-dimensions">90' × 90'</span>
    </div>
    <div class="top-bar-right">
      <button id="btn-clear-all" class="btn btn-sm btn-danger">Clear All</button>
      <button id="btn-save"      class="btn btn-sm btn-primary">Save</button>
      <button id="btn-export"    class="btn btn-sm btn-dark">Export</button>
    </div>
  </div>

  <!-- MAIN BODY -->
  <div id="main-body">

    <!-- LEFT SIDEBAR -->
    <div id="left-sidebar">
      <!-- Tab icons (vertical icon strip) -->
      <div id="sidebar-icons">
        <!-- Each icon switches the active panel below -->
        <!-- Icons: Select, Marquee, Seating Rows, Tables, Text, Shapes, Tags -->
      </div>
      <!-- Panel content area (changes based on active tab) -->
      <div id="sidebar-panel">
        <!-- Content injected by sidebar.js based on active tab -->
      </div>
    </div>

    <!-- CANVAS WRAPPER -->
    <div id="canvas-wrapper">
      <div id="konva-container"></div>
      <!-- Pan controls (circle with arrows) bottom-right of canvas -->
      <div id="pan-controls">
        <button class="pan-btn pan-up">▲</button>
        <div class="pan-row">
          <button class="pan-btn pan-left">◀</button>
          <button class="pan-btn pan-center">●</button>
          <button class="pan-btn pan-right">▶</button>
        </div>
        <button class="pan-btn pan-down">▼</button>
      </div>
      <!-- Zoom controls bottom-right -->
      <div id="zoom-controls">
        <button id="zoom-out">−</button>
        <span id="zoom-level">2%</span>
        <button id="zoom-in">+</button>
      </div>
    </div>

    <!-- RIGHT PANEL -->
    <div id="right-panel">
      <!-- Shown when nothing selected -->
      <div id="right-panel-empty">
        <p>Select an object to see its properties</p>
      </div>
      <!-- Shown when object selected — content injected by right-panel.js -->
      <div id="right-panel-content" style="display:none"></div>
    </div>

  </div>

</div>
```

### 4. CSS (`resources/css/seat-planner.css`)

```css
/* Full viewport, no scroll on body */
html, body { height: 100%; margin: 0; overflow: hidden; }

#seat-planner-app {
  display: flex;
  flex-direction: column;
  height: 100vh;
}

/* TOP BAR */
#top-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 16px;
  background: #fff;
  border-bottom: 1px solid #e0e0e0;
  height: 52px;
  flex-shrink: 0;
  z-index: 100;
}
.top-bar-left  { display: flex; align-items: center; gap: 12px; }
.top-bar-right { display: flex; align-items: center; gap: 8px; }
.app-title     { font-weight: 600; font-size: 15px; }
#room-dimensions { font-weight: 500; color: #444; font-size: 14px; }

/* MAIN BODY */
#main-body {
  display: flex;
  flex: 1;
  overflow: hidden;
}

/* LEFT SIDEBAR */
#left-sidebar {
  display: flex;
  width: 260px;
  flex-shrink: 0;
  border-right: 1px solid #e0e0e0;
  background: #fff;
  overflow-y: auto;
}

#sidebar-icons {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 8px 0;
  gap: 4px;
  width: 44px;
  border-right: 1px solid #f0f0f0;
  background: #fafafa;
}

.sidebar-icon-btn {
  width: 36px;
  height: 36px;
  border: none;
  background: transparent;
  border-radius: 6px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #666;
  font-size: 14px;
}
.sidebar-icon-btn:hover    { background: #f0f0f0; }
.sidebar-icon-btn.active   { background: #2563eb; color: #fff; }

#sidebar-panel {
  flex: 1;
  padding: 12px;
  overflow-y: auto;
}

/* CANVAS */
#canvas-wrapper {
  flex: 1;
  background: #f0f0f0;
  position: relative;
  overflow: hidden;
}
#konva-container { width: 100%; height: 100%; }

/* Pan & Zoom Controls */
#pan-controls {
  position: absolute;
  bottom: 60px;
  right: 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  background: rgba(255,255,255,0.9);
  border-radius: 50%;
  width: 88px;
  height: 88px;
  justify-content: center;
  gap: 0;
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}
#zoom-controls {
  position: absolute;
  bottom: 20px;
  right: 20px;
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255,255,255,0.9);
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 13px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* RIGHT PANEL */
#right-panel {
  width: 320px;
  flex-shrink: 0;
  border-left: 1px solid #e0e0e0;
  background: #fff;
  overflow-y: auto;
  padding: 16px;
}

/* Sidebar panel item cards (shapes, tables etc) */
.sidebar-item-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid #e8e8e8;
  border-radius: 8px;
  margin-bottom: 8px;
  cursor: pointer;
  background: #fff;
}
.sidebar-item-card:hover { background: #f5f8ff; border-color: #2563eb44; }
.sidebar-item-icon { width: 36px; height: 36px; }
.sidebar-item-label { font-size: 13px; font-weight: 500; }

/* Right panel sections */
.rp-section { margin-bottom: 20px; }
.rp-section-title { font-weight: 600; font-size: 13px; margin-bottom: 8px; color: #333; }
.rp-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 6px;
  font-size: 13px;
}
.rp-row label { color: #555; }
.rp-row input[type="number"],
.rp-row input[type="text"],
.rp-row select {
  width: 90px;
  padding: 3px 6px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 13px;
}
```

### 5. JS Entry Point (`resources/js/seat-planner/app.js`)

```js
import { initCanvas } from './canvas.js';
import { initSidebar } from './sidebar.js';
import { initRightPanel } from './right-panel.js';

document.addEventListener('DOMContentLoaded', () => {
  initCanvas();
  initSidebar();
  initRightPanel();
});
```

### 6. State Store (`resources/js/seat-planner/store.js`)

Simple in-memory store — no DB yet.

```js
export const store = {
  stage: null,          // Konva.Stage instance
  mainLayer: null,      // Konva.Layer for canvas objects
  selectedNode: null,   // currently selected Konva node
  objects: [],          // array of all placed objects metadata
  roomWidth: 90,        // feet
  roomHeight: 90,       // feet
  zoomLevel: 0.02,      // start at 2%
};
```

---

## Acceptance Criteria
- [ ] `/seat-planner` route loads without errors
- [ ] 3-panel layout is visible: left sidebar, canvas area, right panel
- [ ] Top bar shows title, room dimensions, and action buttons
- [ ] Left sidebar has 7 icon buttons (even if not functional yet)
- [ ] Canvas area has grey background (Konva stage mounts but empty)
- [ ] Right panel shows "Select an object" placeholder
- [ ] Pan controls and zoom controls visible in canvas corner
- [ ] No console errors on page load
