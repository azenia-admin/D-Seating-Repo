import { store } from './store.js';
import { cancelShapeDraw } from './stage-clicks.js';
import { updateCursor } from './cursor.js';
import { cancelCustomRowTool, cancelMultiRowTool, startCustomRowTool, startMultiRowTool } from './placement-advanced.js';

/** Panel list cards only (rail icons live in Blade). Uses currentColor for theme alignment. */
const ICON = {
    text: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 5h12M12 5v14" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>',
    shapes:
        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="8.5" cy="15" r="5" stroke="currentColor" stroke-width="1.75"/><rect x="14" y="5" width="8" height="8" rx="1.5" stroke="currentColor" stroke-width="1.75"/></svg>',
    tags: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 7.5a2 2 0 012-2h3.6L19.2 15.1l-5 5L3 12.5V7.5z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><circle cx="6" cy="7.5" r="1.35" fill="currentColor"/></svg>',
};

/** Seat-dot preview icons — fill/stroke use currentColor from .sidebar-item-icon */
function rowIconDots(n) {
    const count = Math.min(n, 8);
    const circles = Array.from({ length: count }, (_, i) => {
        const cx = 4 + i * 6;
        return `<circle cx="${cx}" cy="10" r="2.5" fill="currentColor"/>`;
    }).join('');
    const w = 4 + count * 6;
    return `<svg width="${w}" height="20" viewBox="0 0 ${w} 20" aria-hidden="true">${circles}</svg>`;
}

const multiRowSvg = `<svg width="28" height="24" viewBox="0 0 28 24" fill="none" aria-hidden="true">
  <circle cx="4" cy="6" r="2.5" fill="currentColor"/><circle cx="12" cy="6" r="2.5" fill="currentColor"/><circle cx="20" cy="6" r="2.5" fill="currentColor"/>
  <circle cx="4" cy="13" r="2.5" fill="currentColor"/><circle cx="12" cy="13" r="2.5" fill="currentColor"/><circle cx="20" cy="13" r="2.5" fill="currentColor"/>
  <circle cx="4" cy="20" r="2.5" fill="currentColor"/><circle cx="12" cy="20" r="2.5" fill="currentColor"/><circle cx="20" cy="20" r="2.5" fill="currentColor"/>
</svg>`;

const chairIcon = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
  <rect x="5.5" y="11" width="13" height="9.5" rx="2" stroke="currentColor" stroke-width="1.75"/>
  <path d="M8 11V8.5a4 4 0 018 0V11" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
</svg>`;

const customRowSvg = `<svg width="28" height="20" viewBox="0 0 28 20" fill="none" aria-hidden="true">
  <circle cx="4" cy="10" r="2.5" fill="currentColor"/><circle cx="12" cy="10" r="2.5" fill="currentColor"/><circle cx="20" cy="10" r="2.5" fill="currentColor"/>
</svg>`;

function makeItemCard({ iconSvg, label, subtitle, onClick }) {
    const card = document.createElement('button');
    card.type = 'button';
    card.className = 'sidebar-item-card w-100 text-start';
    card.innerHTML = `
      <span class="sidebar-item-icon d-inline-flex" aria-hidden="true">${iconSvg}</span>
      <span class="flex-grow-1 min-w-0">
        <span class="sidebar-item-label d-block">${label}</span>
        ${subtitle ? `<span class="sidebar-item-sub d-block">${subtitle}</span>` : ''}
      </span>`;
    card.addEventListener('click', onClick);
    return card;
}

function highlightActiveCard(clicked) {
    document.querySelectorAll('.sidebar-item-card').forEach((c) => c.classList.remove('active-tool'));
    if (clicked) {
        clicked.classList.add('active-tool');
    }
}

function setHint(text) {
    const el = document.getElementById('sidebar-hint');
    if (!el) {
        return;
    }
    el.textContent = text;
    el.classList.toggle('d-none', !text);
}

function renderSelectPanel() {
    const root = document.createElement('div');
    root.className = 'd-flex flex-column h-100';
    const main = document.createElement('div');
    main.className = 'flex-grow-1 small text-secondary';
    main.innerHTML =
        '<p class="mb-2">Selection mode</p><p class="mb-0">Click objects to select and drag to move. Click and drag on empty floor to draw a selection rectangle (marquee) and select multiple rows or objects.</p>';
    root.appendChild(main);
    setHint('Select — drag on empty canvas for multi-select');
    return root;
}

function renderMarqueePanel() {
    const root = document.createElement('div');
    root.innerHTML =
        '<p class="small text-secondary mb-0">Drag a rectangle on the canvas to select the topmost object inside the area.</p>';
    setHint('Marquee — click and drag on canvas');
    return root;
}

function renderSeatingRowsPanel() {
    const root = document.createElement('div');
    const title = document.createElement('div');
    title.className = 'fw-semibold small mb-2';
    title.textContent = 'Seating Rows';
    root.appendChild(title);

    const addRow = (label, subtitle, tool, special, iconSvg) => {
        const card = makeItemCard({
            iconSvg: iconSvg || rowIconDots(tool.seats || 5),
            label,
            subtitle,
            onClick: () => {
                cancelMultiRowTool();
                cancelCustomRowTool();
                if (special === 'multi') {
                    store.activeTool = null;
                    highlightActiveCard(card);
                    startMultiRowTool();
                    updateCursor();
                    return;
                }
                if (special === 'custom') {
                    store.activeTool = null;
                    highlightActiveCard(card);
                    startCustomRowTool();
                    updateCursor();
                    return;
                }
                store.activeTool = tool;
                highlightActiveCard(card);
                updateCursor();
            },
        });
        root.appendChild(card);
    };

    addRow('Multi Row', 'Start, end, then perpendicular for rows', {}, 'multi', multiRowSvg);
    addRow('Custom Row', 'Click and drag to set length and angle', {}, 'custom', customRowSvg);
    addRow('Single Chair', 'Click to place freely', { type: 'chair', subtype: 'single' }, null, chairIcon);

    for (let n = 3; n <= 10; n++) {
        addRow(`Row of ${n}`, 'Click on the canvas to place', { type: 'row', subtype: `row-${n}`, seats: n });
    }

    setHint('');
    return root;
}

function tablePreviewSvg(kind) {
    if (kind === 'circle') {
        return '<svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="14" fill="#fbbf24" stroke="#d97706" stroke-width="1.5"/></svg>';
    }
    return '<svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true"><rect x="4" y="10" width="28" height="16" rx="3" fill="#fbbf24" stroke="#d97706" stroke-width="1.5"/></svg>';
}

function renderTablesPanel() {
    const root = document.createElement('div');
    const hdr = (t) => {
        const h = document.createElement('div');
        h.className = 'sidebar-section-header';
        h.textContent = t;
        root.appendChild(h);
    };

    hdr('Circle Tables');
    [
        { label: 'Small Circle', sub: "3' diameter", tool: { type: 'table', subtype: 'circle-small', tableDiameter: 3, tableType: 'circle' } },
        { label: 'Medium Circle', sub: "4' diameter", tool: { type: 'table', subtype: 'circle-medium', tableDiameter: 4, tableType: 'circle' } },
        { label: 'Large Circle', sub: "5' diameter", tool: { type: 'table', subtype: 'circle-large', tableDiameter: 5, tableType: 'circle' } },
        { label: 'XL Circle', sub: "6' diameter", tool: { type: 'table', subtype: 'circle-xl', tableDiameter: 6, tableType: 'circle' } },
    ].forEach(({ label, sub, tool }) => {
        const card = makeItemCard({
            iconSvg: tablePreviewSvg('circle'),
            label,
            subtitle: sub,
            onClick: () => {
                cancelMultiRowTool();
                cancelCustomRowTool();
                store.activeTool = tool;
                highlightActiveCard(card);
                updateCursor();
            },
        });
        root.appendChild(card);
    });

    hdr('Rectangle Tables');
    [
        { label: 'Small Rectangle', sub: "4' × 2'8\"", w: 4, h: 2 + 8 / 12 },
        { label: 'Medium Rectangle', sub: "6' × 3'", w: 6, h: 3 },
        { label: 'Large Rectangle', sub: "8' × 4'", w: 8, h: 4 },
        { label: 'Conference Table', sub: "10' × 3'", w: 10, h: 3 },
        { label: 'Square Table', sub: "4' × 4'", w: 4, h: 4 },
    ].forEach(({ label, sub, w, h }) => {
        const tool = { type: 'table', subtype: 'rect', tableType: 'rect', tableW: w, tableH: h };
        const card = makeItemCard({
            iconSvg: tablePreviewSvg('rect'),
            label,
            subtitle: sub,
            onClick: () => {
                cancelMultiRowTool();
                cancelCustomRowTool();
                store.activeTool = tool;
                highlightActiveCard(card);
                updateCursor();
            },
        });
        root.appendChild(card);
    });

    setHint('');
    return root;
}

function renderTextPanel() {
    const card = makeItemCard({
        iconSvg: ICON.text,
        label: 'Text Label',
        subtitle: 'Click on canvas to place a text label',
        onClick: () => {
            cancelMultiRowTool();
            cancelCustomRowTool();
            store.activeTool = { type: 'text', subtype: 'label' };
            highlightActiveCard(card);
            updateCursor();
        },
    });
    const root = document.createElement('div');
    root.appendChild(card);
    setHint('');
    return root;
}

function renderShapesPanel() {
    const root = document.createElement('div');
    const add = (label, subtype) => {
        const card = makeItemCard({
            iconSvg: ICON.shapes,
            label,
            subtitle: 'Drag on the floor to draw size, or click for default',
            onClick: () => {
                cancelMultiRowTool();
                cancelCustomRowTool();
                store.activeTool = { type: 'shape', subtype };
                highlightActiveCard(card);
                updateCursor();
            },
        });
        root.appendChild(card);
    };
    add('Circle', 'circle');
    add('Square', 'square');
    add('Triangle', 'triangle');
    setHint('');
    return root;
}

function renderTagsPanel() {
    const card = makeItemCard({
        iconSvg: ICON.tags,
        label: 'Tag',
        subtitle: 'Click to place a ticket type tag',
        onClick: () => {
            cancelMultiRowTool();
            cancelCustomRowTool();
            store.activeTool = { type: 'tag', subtype: 'tag' };
            highlightActiveCard(card);
            updateCursor();
        },
    });
    const root = document.createElement('div');
    root.appendChild(card);
    setHint('');
    return root;
}

const PANELS = {
    select: renderSelectPanel,
    marquee: renderMarqueePanel,
    rows: renderSeatingRowsPanel,
    tables: renderTablesPanel,
    text: renderTextPanel,
    shapes: renderShapesPanel,
    tags: renderTagsPanel,
};

export function switchSidebarTab(tabId) {
    const previousTab = store.activeSidebarTab;
    cancelShapeDraw();
    cancelMultiRowTool();
    cancelCustomRowTool();
    store.activeSidebarTab = tabId;

    if (tabId === 'select' || tabId === 'marquee') {
        store.activeTool = null;
    } else if (previousTab !== tabId) {
        // Avoid carrying a row/table/text tool onto Shapes (or vice versa).
        store.activeTool = null;
    }

    document.querySelectorAll('#sidebar-icons .sidebar-icon-btn').forEach((btn) => {
        const active = btn.dataset.tab === tabId;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    const panel = document.getElementById('sidebar-panel');
    if (!panel) {
        updateCursor();
        return;
    }
    panel.innerHTML = '';
    const render = PANELS[tabId];
    if (render) {
        panel.appendChild(render());
    }
    updateCursor();
}

export function initSidebar() {
    const icons = document.getElementById('sidebar-icons');
    icons?.addEventListener('click', (e) => {
        const btn = e.target.closest('.sidebar-icon-btn');
        if (!btn || !icons.contains(btn)) {
            return;
        }
        const tab = btn.dataset.tab;
        if (tab) {
            switchSidebarTab(tab);
        }
    });
    switchSidebarTab('rows');
}
