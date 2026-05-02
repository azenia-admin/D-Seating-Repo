# TASK-03 — Left Sidebar: All 7 Tabs & Panels

## Depends On
TASK-01 (layout), TASK-02 (canvas)

## Goal
Implement the complete left sidebar with all 7 icon tabs. Each tab shows a different panel of placeable items. Clicking an item from the panel triggers object placement on the canvas.

---

## Sidebar Tab Overview (from screenshots)

The left sidebar has a narrow icon strip on the left (~44px) and a content panel on the right. Seven icons from top to bottom:

| # | Icon | Tab Name | Panel Content |
|---|------|----------|---------------|
| 1 | Arrow/cursor | **Select** | No panel — just shows "Click & drag" hint at bottom |
| 2 | Dashed rect | **Marquee** | No panel — select multiple items hint |
| 3 | Grid of dots | **Seating Rows** | List of row types (Multi Row, Custom Row, Single Chair, Row of 3–10) |
| 4 | Table icon | **Tables** | Circle Tables + Rectangle Tables sections |
| 5 | Text T | **Text** | Text label tool |
| 6 | Shapes | **Shapes** | Circle, Square, Triangle |
| 7 | Tag/label | **Tags** | Tag label tool |

---

## File to Implement

`resources/js/seat-planner/sidebar.js`

---

## Tab 1 — Select Tool

No panel content. When active:
- Cursor: default arrow
- Canvas objects become draggable/selectable
- Show hint at very bottom of sidebar icon area: `"Select\nClick &\ndrag"`

## Tab 2 — Marquee Select

No panel content. When active:
- Draw a selection rectangle on canvas to select multiple objects
- Hint: `"Marquee\nClick &\ndrag"`

## Tab 3 — Seating Rows Panel

Header: `Seating Rows`

Items (each is a clickable card with icon + title + subtitle):

```
[icon] Multi Row
       Click start, click end, move perpendicular for rows

[icon] Custom Row
       Click to start, drag to extend, click to place

[icon] Single Chair
       Click to place freely

[icon] Row of 3     Click to start, drag to set angle
[icon] Row of 4     Click to start, drag to set angle
[icon] Row of 5     Click to start, drag to set angle
[icon] Row of 6     Click to start, drag to set angle
[icon] Row of 7     Click to start, drag to set angle
[icon] Row of 8     Click to start, drag to set angle
[icon] Row of 9     Click to start, drag to set angle
[icon] Row of 10    Click to start, drag to set angle
```

Each row icon: small grid of circles (like a seating row viewed from above). Use inline SVG for icons.

**Single Chair icon:** Simple chair SVG.

**Multi Row / Custom Row icons:** Grid of colored dots arranged in rows.

## Tab 4 — Tables Panel

Two sections with headers:

### Circle Tables
```
[O] Small Circle    3' diameter
[O] Medium Circle   4' diameter
[O] Large Circle    5' diameter
[O] XL Circle       6' diameter
```

### Rectangle Tables
```
[□] Small Rectangle    4' × 2'8"
[□] Medium Rectangle   6' × 3'
[□] Large Rectangle    8' × 4'
[□] Conference Table   10' × 3'
[□] Square Table       4' × 4'
```

Each table item shows a colored preview icon (orange/yellow fill like a table top with seats around it).

## Tab 5 — Text Panel

Simple panel:
```
[T] Text Label
    Click on canvas to place a text label
```

## Tab 6 — Shapes Panel

```
[○] Circle
[□] Square
[△] Triangle
```

Clean outline icons. Clicking places shape on canvas (drag to size).

## Tab 7 — Tags Panel

```
[🏷] Tag
    Click to place a category tag label
```

---

## HTML Structure for Each Panel

Generate panel HTML in `sidebar.js` — inject into `#sidebar-panel`:

```js
const PANELS = {
  select:       renderSelectPanel,
  marquee:      renderMarqueePanel,
  seatingRows:  renderSeatingRowsPanel,
  tables:       renderTablesPanel,
  text:         renderTextPanel,
  shapes:       renderShapesPanel,
  tags:         renderTagsPanel,
};

export function initSidebar() {
  renderIconStrip();
  switchTab('seatingRows'); // default tab on load matches screenshot
}

function switchTab(tabId) {
  store.activeTool = tabId;

  // Update active icon
  document.querySelectorAll('.sidebar-icon-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.tab === tabId);
  });

  // Inject panel content
  const panel = document.getElementById('sidebar-panel');
  panel.innerHTML = '';
  if (PANELS[tabId]) {
    panel.appendChild(PANELS[tabId]());
  }
}
```

### Sidebar Item Card HTML Pattern

```js
function makeItemCard({ iconSvg, label, subtitle, onClick }) {
  const card = document.createElement('div');
  card.className = 'sidebar-item-card';
  card.innerHTML = `
    <div class="sidebar-item-icon">${iconSvg}</div>
    <div>
      <div class="sidebar-item-label">${label}</div>
      ${subtitle ? `<div class="sidebar-item-sub">${subtitle}</div>` : ''}
    </div>
  `;
  card.addEventListener('click', onClick);
  return card;
}
```

Add to CSS:
```css
.sidebar-item-sub {
  font-size: 11px;
  color: #888;
  margin-top: 2px;
  line-height: 1.3;
}
.sidebar-section-header {
  font-size: 11px;
  font-weight: 600;
  color: #999;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin: 12px 0 6px;
}
```

---

## Icon SVGs to Use

### Select (arrow)
```svg
<svg width="20" height="20" viewBox="0 0 20 20"><path d="M3 2l14 8-7 1-4 7z" fill="#555" stroke="#555" stroke-width="0.5"/></svg>
```

### Marquee (dashed rect)
```svg
<svg width="20" height="20" viewBox="0 0 20 20"><rect x="2" y="2" width="16" height="16" fill="none" stroke="#555" stroke-width="1.5" stroke-dasharray="3 2" rx="1"/></svg>
```

### Seating Rows (grid of dots)
```svg
<svg width="20" height="20" viewBox="0 0 20 20">
  <circle cx="4" cy="8" r="2" fill="#7c3aed"/>
  <circle cx="10" cy="8" r="2" fill="#7c3aed"/>
  <circle cx="16" cy="8" r="2" fill="#7c3aed"/>
  <circle cx="4" cy="14" r="2" fill="#7c3aed"/>
  <circle cx="10" cy="14" r="2" fill="#7c3aed"/>
  <circle cx="16" cy="14" r="2" fill="#7c3aed"/>
</svg>
```

### Tables (rect with chairs)
```svg
<svg width="20" height="20" viewBox="0 0 20 20"><rect x="4" y="6" width="12" height="8" rx="1" fill="#f59e0b" stroke="#d97706" stroke-width="1"/><rect x="6" y="3" width="3" height="3" rx="1" fill="#d97706"/><rect x="11" y="3" width="3" height="3" rx="1" fill="#d97706"/></svg>
```

### Text (T)
```svg
<svg width="20" height="20" viewBox="0 0 20 20"><text x="3" y="16" font-size="16" font-weight="bold" fill="#555" font-family="serif">T</text></svg>
```

### Shapes
```svg
<svg width="20" height="20" viewBox="0 0 20 20"><circle cx="6" cy="14" r="4" fill="none" stroke="#555" stroke-width="1.5"/><rect x="11" y="10" width="7" height="7" fill="none" stroke="#555" stroke-width="1.5"/><polygon points="14,2 18,9 10,9" fill="none" stroke="#555" stroke-width="1.5"/></svg>
```

### Tags
```svg
<svg width="20" height="20" viewBox="0 0 20 20"><path d="M3 3h7l7 7-7 7-7-7V3z" fill="none" stroke="#555" stroke-width="1.5"/><circle cx="7" cy="7" r="1.5" fill="#555"/></svg>
```

---

## Inline SVG icons for Seating Row items

**Row of N seats** — draw N circles in a line:
```js
function rowIcon(n, color = '#60a5fa') {
  const circles = Array.from({ length: Math.min(n, 6) }, (_, i) =>
    `<circle cx="${4 + i * 6}" cy="10" r="2.5" fill="${color}"/>`
  ).join('');
  const w = 4 + Math.min(n, 6) * 6;
  return `<svg width="${w}" height="20" viewBox="0 0 ${w} 20">${circles}</svg>`;
}
```

**Single Chair:**
```svg
<svg width="24" height="24" viewBox="0 0 24 24">
  <rect x="6" y="10" width="12" height="10" rx="2" fill="#60a5fa"/>
  <rect x="8" y="6"  width="8"  height="5"  rx="1" fill="#3b82f6"/>
</svg>
```

**Multi Row** — 3 rows of 3 dots each (purple):
```svg
<svg width="28" height="24" viewBox="0 0 28 24">
  <circle cx="4" cy="6" r="2.5" fill="#7c3aed"/>
  <circle cx="12" cy="6" r="2.5" fill="#7c3aed"/>
  <circle cx="20" cy="6" r="2.5" fill="#7c3aed"/>
  <circle cx="4" cy="13" r="2.5" fill="#7c3aed"/>
  <circle cx="12" cy="13" r="2.5" fill="#7c3aed"/>
  <circle cx="20" cy="13" r="2.5" fill="#7c3aed"/>
  <circle cx="4" cy="20" r="2.5" fill="#7c3aed"/>
  <circle cx="12" cy="20" r="2.5" fill="#7c3aed"/>
  <circle cx="20" cy="20" r="2.5" fill="#7c3aed"/>
</svg>
```

---

## Clicking a Sidebar Item Sets Active Tool

When a sidebar item is clicked, set `store.activeTool` to an object:

```js
store.activeTool = {
  type: 'row',       // 'row' | 'table' | 'shape' | 'chair' | 'text' | 'tag'
  subtype: 'row-3',  // 'row-3', 'row-4', ... 'circle-small', 'rect-medium', 'circle', 'square', 'triangle'
  seats: 3,          // for rows
  tableDiameter: 3,  // for circle tables (feet)
  tableW: 4,         // for rect tables (feet)
  tableH: 2.67,
};
```

The canvas.js placement logic reads `store.activeTool` to know what to draw on next click.

---

## Acceptance Criteria
- [ ] All 7 icon buttons render in the sidebar icon strip
- [ ] Clicking each icon switches the panel content
- [ ] Active icon gets blue highlight
- [ ] Seating Rows panel shows: Multi Row, Custom Row, Single Chair, Row of 3 through Row of 10
- [ ] Tables panel shows: 4 circle types under "Circle Tables", 5 rect types under "Rectangle Tables"
- [ ] Shapes panel shows: Circle, Square, Triangle with preview icons
- [ ] Text and Tags panels show basic placeholder cards
- [ ] Clicking any item card sets `store.activeTool` correctly (log to console for now)
- [ ] Sidebar panel scrolls vertically if content overflows
- [ ] Default active tab on load is Seating Rows (tab 3)
