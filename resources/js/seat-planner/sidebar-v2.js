/**
 * Left sidebar tool palette (v2) — matches SeatingPlanSoftware FurniturePalette.tsx UI.
 */

import { store } from './store.js';

// ─── SVG icons ────────────────────────────────────────────────────────────────

const SVG = {
    select:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><path d="M4.5 3.5L20 13.75l-7.25.85L9.25 20.5 4.5 3.5z" stroke-linejoin="round"/></svg>`,
    marquee: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><rect x="3.5" y="3.5" width="17" height="17" rx="2" stroke-dasharray="3.5 3.5"/></svg>`,
    rows:    `<svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><circle cx="6" cy="8" r="1.75"/><circle cx="10" cy="8" r="1.75"/><circle cx="14" cy="8" r="1.75"/><circle cx="18" cy="8" r="1.75"/><circle cx="6" cy="12" r="1.75"/><circle cx="10" cy="12" r="1.75"/><circle cx="14" cy="12" r="1.75"/><circle cx="18" cy="12" r="1.75"/></svg>`,
    tables:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/></svg>`,
    shapes:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><circle cx="8.5" cy="15" r="5"/><rect x="14" y="5" width="8" height="8" rx="1.5"/></svg>`,
    text:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><path d="M6 5h12M12 5v14" stroke-linecap="round"/></svg>`,
    // icons used inside panel cards
    multirow:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><rect x="3" y="3" width="18" height="6" rx="1.5"/><rect x="3" y="12" width="18" height="6" rx="1.5"/></svg>`,
    customrow:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><path d="M3 12h18M12 3l3 9H9l3-9zM9 21l3-9 3 9" stroke-linecap="round"/></svg>`,
    armchair:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><path d="M6 20v-6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v6"/><path d="M4 14a2 2 0 0 1 2-2V8a4 4 0 0 1 8 0v4a2 2 0 0 1 2 2"/><line x1="6" y1="16" x2="18" y2="16"/></svg>`,
    circle:  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><circle cx="12" cy="12" r="8"/></svg>`,
    rect:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" width="20" height="20"><rect x="3" y="6" width="18" height="12" rx="2"/></svg>`,
    chevron: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><path d="M9 18l6-6-6-6"/></svg>`,
};

const TOOLS = [
    { id: 'select',  icon: SVG.select,  label: 'Select',        hasPanel: false },
    { id: 'marquee', icon: SVG.marquee, label: 'Marquee Select', hasPanel: false },
    { id: 'rows',    icon: SVG.rows,    label: 'Seating Rows',   hasPanel: true  },
    { id: 'tables',  icon: SVG.tables,  label: 'Tables',         hasPanel: true  },
    { id: 'shapes',  icon: SVG.shapes,  label: 'Shapes',         hasPanel: true  },
    { id: 'text',    icon: SVG.text,    label: 'Text',           hasPanel: false },
];

const ROW_TEMPLATES = [
    { seats: null, mode: 'multi-row',  label: 'Multi Row',    sub: 'Click start, click end, drag for rows', iconKey: 'multirow',  iconColor: 'purple' },
    { seats: null, mode: 'custom-row', label: 'Custom Row',   sub: 'Click to start, drag to set length',    iconKey: 'customrow', iconColor: 'emerald' },
    { seats: 1,    mode: 'single',     label: 'Single Chair', sub: 'Click to place freely',                 iconKey: 'armchair',  iconColor: 'sky-circle' },
    { seats: 3,    mode: 'row',        label: 'Row of 3',     sub: 'Click to start, drag to set angle',     iconKey: 'rows',      iconColor: 'sky' },
    { seats: 4,    mode: 'row',        label: 'Row of 4',     sub: 'Click to start, drag to set angle',     iconKey: 'rows',      iconColor: 'sky' },
    { seats: 5,    mode: 'row',        label: 'Row of 5',     sub: 'Click to start, drag to set angle',     iconKey: 'rows',      iconColor: 'sky' },
    { seats: 6,    mode: 'row',        label: 'Row of 6',     sub: 'Click to start, drag to set angle',     iconKey: 'rows',      iconColor: 'sky' },
    { seats: 8,    mode: 'row',        label: 'Row of 8',     sub: 'Click to start, drag to set angle',     iconKey: 'rows',      iconColor: 'sky' },
    { seats: 10,   mode: 'row',        label: 'Row of 10',    sub: 'Click to start, drag to set angle',     iconKey: 'rows',      iconColor: 'sky' },
];

function fmtFt(ft) {
    const w = Math.floor(ft);
    const i = Math.round((ft - w) * 12);
    return i === 0 ? `${w}'` : `${w}'${i}"`;
}

const CIRCLE_TABLES = [
    { label: 'Small Circle',  w: 3, h: 3, sub: `${fmtFt(3)} diameter`,  iconColor: 'amber-circle' },
    { label: 'Medium Circle', w: 4, h: 4, sub: `${fmtFt(4)} diameter`,  iconColor: 'amber-circle' },
    { label: 'Large Circle',  w: 5, h: 5, sub: `${fmtFt(5)} diameter`,  iconColor: 'amber-circle' },
    { label: 'XL Circle',     w: 6, h: 6, sub: `${fmtFt(6)} diameter`,  iconColor: 'amber-circle' },
];

const RECT_TABLES = [
    { label: 'Small Rectangle',  w: 4,  h: 2.67, sub: `${fmtFt(4)} × ${fmtFt(2.67)}` },
    { label: 'Medium Rectangle', w: 6,  h: 3,    sub: `${fmtFt(6)} × ${fmtFt(3)}`    },
    { label: 'Large Rectangle',  w: 8,  h: 4,    sub: `${fmtFt(8)} × ${fmtFt(4)}`    },
    { label: 'Conference Table', w: 10, h: 3,    sub: `${fmtFt(10)} × ${fmtFt(3)}`   },
    { label: 'Square Table',     w: 4,  h: 4,    sub: `${fmtFt(4)} × ${fmtFt(4)}`    },
];

// ─── state ────────────────────────────────────────────────────────────────────

let activeTool    = 'select';
let expandedPanel = null; // 'rows' | 'tables' | 'shapes' | null

// ─── init ─────────────────────────────────────────────────────────────────────

export function initSidebarV2() {
    const iconsEl = document.getElementById('sidebar-icons');
    const panelEl = document.getElementById('sidebar-panel');
    const hintEl  = document.getElementById('sidebar-hint');

    if (!iconsEl || !panelEl) return;

    // Build icon strip
    buildIconStrip(iconsEl);

    // Open rows panel by default
    setActiveTool('rows', iconsEl, panelEl);

    // Hint area
    document.addEventListener('sp:placement-hint', (e) => {
        if (!hintEl) return;
        if (e.detail) {
            hintEl.textContent = e.detail;
            hintEl.classList.remove('d-none');
        } else {
            hintEl.classList.add('d-none');
        }
    });

    document.addEventListener('sp:placement-mode-changed', (e) => {
        if (!e.detail && hintEl) hintEl.classList.add('d-none');
        updateActiveCard(null);
    });
}

function buildIconStrip(iconsEl) {
    iconsEl.innerHTML = '';

    for (const tool of TOOLS) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sidebar-icon-btn';
        btn.dataset.tab = tool.id;
        btn.title = tool.label;
        btn.setAttribute('aria-label', tool.label);
        btn.innerHTML = tool.hasPanel
            ? `${tool.icon}<span style="position:absolute;right:2px;bottom:2px;line-height:0">${SVG.chevron}</span>`
            : tool.icon;
        btn.addEventListener('click', () => {
            const iconsEl = document.getElementById('sidebar-icons');
            const panelEl = document.getElementById('sidebar-panel');
            setActiveTool(tool.id, iconsEl, panelEl);
        });
        iconsEl.appendChild(btn);
    }

    // Bottom hint
    const spacer = document.createElement('div');
    spacer.style.flex = '1';
    iconsEl.appendChild(spacer);

    const hint = document.createElement('div');
    hint.style.cssText = 'font-size:10px;color:#9ca3af;text-align:center;padding:8px 4px;line-height:1.3;';
    hint.id = 'sidebar-bottom-hint';
    iconsEl.appendChild(hint);
    updateBottomHint('select');
}

function updateBottomHint(toolId) {
    const el = document.getElementById('sidebar-bottom-hint');
    if (!el) return;
    if (toolId === 'marquee') {
        el.innerHTML = '<div style="font-weight:500">Marquee</div><div style="font-size:9px;margin-top:2px">Drag to select</div>';
    } else {
        el.innerHTML = '<div style="font-weight:500">Select</div><div style="font-size:9px;margin-top:2px">Click & drag</div>';
    }
}

function setActiveTool(toolId, iconsEl, panelEl) {
    activeTool = toolId;
    const tool = TOOLS.find(t => t.id === toolId);

    // Update active state on buttons
    iconsEl.querySelectorAll('.sidebar-icon-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === toolId);
    });

    updateBottomHint(toolId);

    // Determine if panel should open
    if (tool && tool.hasPanel) {
        expandedPanel = (expandedPanel === toolId) ? toolId : toolId; // always open
        panelEl.classList.add('is-open');
        buildPanel(toolId, panelEl);
    } else {
        expandedPanel = null;
        panelEl.classList.remove('is-open');
        panelEl.innerHTML = '';

        // Trigger modes for non-panel tools
        if (toolId === 'select') {
            store.placementMode = null;
            document.dispatchEvent(new CustomEvent('sp:placement-mode-changed', { detail: null }));
        } else if (toolId === 'marquee') {
            store.placementMode = 'marquee';
            document.dispatchEvent(new CustomEvent('sp:placement-mode-changed', { detail: 'marquee' }));
        }
    }

    store.activeSidebarTab = toolId;
}

function buildPanel(toolId, panelEl) {
    panelEl.innerHTML = '';
    if (toolId === 'rows')   buildRowsPanel(panelEl);
    else if (toolId === 'tables') buildTablesPanel(panelEl);
    else if (toolId === 'shapes') buildShapesPanel(panelEl);
}

// ─── panel builders ───────────────────────────────────────────────────────────

function buildRowsPanel(panelEl) {
    // Section header
    const hdr = document.createElement('h3');
    hdr.className = 'sp-panel-section-title';
    hdr.textContent = 'Seating Rows';
    panelEl.appendChild(hdr);

    // Multi-row count input (small utility row)
    const countRow = document.createElement('div');
    countRow.className = 'sp-panel-count-row';
    countRow.innerHTML = `
        <label for="multi-row-count" style="flex:1">Multi-row count</label>
        <input type="number" id="multi-row-count" value="3" min="2" max="20"
               style="width:52px;padding:3px 6px;border:1px solid #d1d5db;border-radius:6px;font-size:12px">
    `;
    panelEl.appendChild(countRow);
    countRow.querySelector('input')?.addEventListener('input', (e) => {
        document.dispatchEvent(new CustomEvent('sp:multi-row-count', { detail: parseInt(e.target.value) || 3 }));
    });

    // Row cards
    for (const tpl of ROW_TEMPLATES) {
        const cardId = `card-row-${tpl.mode}-${tpl.seats ?? 'c'}`;
        const card = makeCard(cardId, SVG[tpl.iconKey], tpl.iconColor, tpl.label, tpl.sub, () => activateRowTool(tpl));
        panelEl.appendChild(card);
    }
}

function buildTablesPanel(panelEl) {
    // Circle tables section
    const hdr1 = document.createElement('h4');
    hdr1.className = 'sp-panel-subsection-title';
    hdr1.innerHTML = `${SVG.circle} Circle Tables`;
    panelEl.appendChild(hdr1);

    for (const tpl of CIRCLE_TABLES) {
        const card = makeCard('', SVG.circle, 'amber-circle', tpl.label, tpl.sub, () => activateTableTool(tpl), true);
        panelEl.appendChild(card);
    }

    // Rect tables section
    const hdr2 = document.createElement('h4');
    hdr2.className = 'sp-panel-subsection-title';
    hdr2.innerHTML = `${SVG.rect} Rectangle Tables`;
    panelEl.appendChild(hdr2);

    for (const tpl of RECT_TABLES) {
        const card = makeCard('', SVG.rect, 'amber', tpl.label, tpl.sub, () => activateTableTool(tpl), true);
        panelEl.appendChild(card);
    }
}

function buildShapesPanel(panelEl) {
    const hdr = document.createElement('h3');
    hdr.className = 'sp-panel-section-title';
    hdr.textContent = 'Shapes';
    panelEl.appendChild(hdr);

    for (const [icon, label] of [[SVG.circle,'Circle'],[SVG.rect,'Rectangle']]) {
        const card = makeCard('', icon, 'sky', label, 'Decorative shape', () => {});
        card.style.opacity = '0.5';
        card.style.cursor = 'not-allowed';
        const note = document.createElement('div');
        note.style.cssText = 'font-size:11px;color:#9ca3af;margin-top:4px;text-align:center';
        note.textContent = 'Coming soon';
        panelEl.appendChild(card);
        panelEl.appendChild(note);
    }
}

// ─── card factory ─────────────────────────────────────────────────────────────

function makeCard(id, iconSvg, iconColor, label, sub, onClick, isDraggable = false) {
    const card = document.createElement('div');
    card.className = 'sp-card';
    if (id) card.id = id;
    if (isDraggable) card.setAttribute('draggable', 'true');
    card.setAttribute('tabindex', '0');

    card.innerHTML = `
        <div class="sp-card-icon ${iconColor}">${iconSvg}</div>
        <div class="sp-card-body">
            <div class="sp-card-label">${label}</div>
            ${sub ? `<div class="sp-card-sub">${sub}</div>` : ''}
        </div>
    `;

    card.addEventListener('click', onClick);
    card.addEventListener('keydown', e => { if (e.key === 'Enter') onClick(); });
    return card;
}

// ─── tool activation ──────────────────────────────────────────────────────────

function activateRowTool(tpl) {
    if (store.readOnly) return;
    store.activeTool    = { type: 'row', seats: tpl.seats, mode: tpl.mode };
    store.placementMode = tpl.mode;
    document.dispatchEvent(new CustomEvent('sp:placement-mode-changed', { detail: tpl.mode }));
    updateActiveCard(`card-row-${tpl.mode}-${tpl.seats ?? 'c'}`);

    const hints = {
        'custom-row': 'Click to set the start of the row.',
        'multi-row':  'Click to set the first row position.',
        'single':     'Click on the canvas to place a chair.',
    };
    document.dispatchEvent(new CustomEvent('sp:placement-hint', {
        detail: hints[tpl.mode] || 'Click on the canvas to place the row.',
    }));
}

function activateTableTool(tpl) {
    if (store.readOnly) return;
    store.activeTool = {
        type: 'table',
        tableDiameter: (tpl.w === tpl.h) ? tpl.w : undefined,
        tableW: tpl.w,
        tableH: tpl.h,
    };
    store.placementMode = 'table';
    document.dispatchEvent(new CustomEvent('sp:placement-mode-changed', { detail: 'table' }));
    document.dispatchEvent(new CustomEvent('sp:placement-hint', {
        detail: 'Click on the canvas to place the table.',
    }));
}

function updateActiveCard(activeId) {
    document.querySelectorAll('.sp-card').forEach(el => {
        el.classList.toggle('active-tool', !!(activeId && el.id === activeId));
    });
}

// ─── public helpers ───────────────────────────────────────────────────────────

export function switchToTab(tabId) {
    const iconsEl = document.getElementById('sidebar-icons');
    const panelEl = document.getElementById('sidebar-panel');
    if (iconsEl && panelEl) setActiveTool(tabId, iconsEl, panelEl);
}
