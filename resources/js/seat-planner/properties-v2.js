/**
 * Right-panel properties sidebar (v2).
 * Matches SeatingPlanSoftware PropertiesSidebar.tsx UI exactly.
 */

import { store } from './store.js';
import { readSeatPlannerConfig } from './planner-config.js';
import { render, deselect, deleteGroup } from './canvas-v2.js';
import { rebuildRowChairs, rebuildTableChairs } from './placement-v2.js';
import { formatLabel, getMaxForFormat } from './label-format.js';

let onItemsChange = () => {};

const PANEL_EL = () => document.getElementById('right-panel');
const CONTENT_EL = () => document.getElementById('right-panel-content');

export function initPropertiesV2(callbacks = {}) {
    onItemsChange = callbacks.onItemsChange || onItemsChange;

    document.addEventListener('sp:selection-changed', (e) => {
        const info = e.detail;
        if (!info) {
            clearPanel();
        } else if (typeof info === 'string') {
            showSinglePanel(info);
        } else if (info?.type === 'multi') {
            showMultiPanel(info.groupIds);
        }
    });
}

function clearPanel() {
    const empty   = document.getElementById('right-panel-empty');
    const content = CONTENT_EL();
    if (empty)   empty.style.display   = '';
    if (content) { content.classList.add('d-none'); content.innerHTML = ''; }
}

function openContent() {
    const empty   = document.getElementById('right-panel-empty');
    const content = CONTENT_EL();
    if (empty)   empty.style.display = 'none';
    if (content) content.classList.remove('d-none');
}

function showSinglePanel(gid) {
    const anchor = store.items.find(i =>
        (i.group_id === gid || i.id === gid) && (i.type === 'row' || i.type === 'table')
    );
    if (!anchor) { clearPanel(); return; }
    openContent();
    if (anchor.type === 'row') buildRowPanel(anchor);
    else                       buildTablePanel(anchor);
}

// ─── Multi-selection panel ────────────────────────────────────────────────────

function showMultiPanel(groupIds) {
    if (!groupIds?.length) { clearPanel(); return; }
    openContent();

    const content = CONTENT_EL();
    if (!content) return;
    content.innerHTML = '';

    const rowAnchors = store.items.filter(
        i => i.type === 'row' && groupIds.includes(i.group_id)
    );
    const tableAnchors = store.items.filter(
        i => i.type === 'table' && groupIds.includes(i.group_id)
    );
    const chairCount = store.items.filter(
        i => i.type === 'chair' && groupIds.includes(i.group_id)
    ).length;
    const total = rowAnchors.length + tableAnchors.length;

    // ── header
    const header = document.createElement('div');
    header.className = 'rp-header';
    const title = document.createElement('span');
    title.className = 'rp-title';
    title.textContent = `${total} Row${total !== 1 ? 's' : ''} Selected`;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'rp-close';
    closeBtn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round"/></svg>`;
    closeBtn.addEventListener('click', () => deselect());
    header.appendChild(title);
    header.appendChild(closeBtn);
    content.appendChild(header);

    const body = document.createElement('div');
    body.className = 'rp-body';
    content.appendChild(body);

    // ── info
    const infoSection = document.createElement('div');
    infoSection.className = 'rp-section';
    infoSection.innerHTML = `
        <div class="rp-kv"><span class="rp-kv-label">Rows</span><span class="rp-kv-value">${total}</span></div>
        <div class="rp-kv"><span class="rp-kv-label">Total seats</span><span class="rp-kv-value">${chairCount}</span></div>
    `;
    body.appendChild(infoSection);

    // ── ticket type
    const catSection = document.createElement('div');
    catSection.className = 'rp-section';
    const catTitle = document.createElement('label');
    catTitle.className = 'rp-section-title';
    catTitle.textContent = 'Ticket type';
    catSection.appendChild(catTitle);

    // Determine current shared ticket type (if all anchors have same → pre-select it)
    const allAnchors = [...rowAnchors, ...tableAnchors];
    const ttSet = new Set(allAnchors.map(a => a.ticket_type || a.category || ''));
    const sharedTt = ttSet.size === 1 ? [...ttSet][0] : null;

    const catSel = makeTicketTypeSelect(sharedTt || null, (val) => {
        for (const gid of groupIds) {
            const anchor = store.items.find(
                i => (i.type === 'row' || i.type === 'table') && i.group_id === gid
            );
            if (anchor) updateAnchor(anchor, 'ticket_type', val);
            updateGroupChairs(gid, 'ticket_type', val);
        }
        render();
        onItemsChange(store.items);
    });
    catSection.appendChild(catSel);
    body.appendChild(catSection);

    // ── delete all
    if (!store.readOnly) {
        const delSection = document.createElement('div');
        delSection.className = 'rp-section rp-delete-section';
        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn btn-sm btn-outline-danger w-100';
        delBtn.textContent = `Delete ${total} row${total !== 1 ? 's' : ''}`;
        delBtn.addEventListener('click', () => {
            for (const gid of groupIds) {
                store.items = store.items.filter(i => i.group_id !== gid && i.id !== gid);
            }
            store.selectedGroupIds = [];
            store.selectedIds      = [];
            store.dirty            = true;
            render();
            deselect();
            onItemsChange(store.items);
        });
        delSection.appendChild(delBtn);
        body.appendChild(delSection);
    }
}

function showPanel(gid) {
    showSinglePanel(gid);
}

// ─── ScrubInput (draggable number) ───────────────────────────────────────────

function makeScrubInput(value, min, max, step, suffix, onChange) {
    const precision = step < 1 ? Math.max(0, -Math.floor(Math.log10(step))) : 0;

    const wrapper = document.createElement('span');
    wrapper.className = 'sp-scrub-wrap';

    const display = document.createElement('span');
    display.className = 'sp-scrub-display';
    display.textContent = Number(value).toFixed(precision);
    display.style.touchAction = 'none';

    const input = document.createElement('input');
    input.type = 'text';
    input.inputMode = 'decimal';
    input.className = 'sp-scrub-edit';
    input.style.display = 'none';

    let isScrubbing = false;
    let startX = 0;
    let startVal = value;
    let currentVal = value;

    function clamp(v) {
        return parseFloat(Math.min(max, Math.max(min, v)).toFixed(precision));
    }

    display.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        e.preventDefault();
        display.setPointerCapture(e.pointerId);
        startX = e.clientX;
        startVal = currentVal;
        isScrubbing = true;
        display.classList.add('scrubbing');
        document.body.style.cursor = 'ew-resize';
    });

    display.addEventListener('pointermove', (e) => {
        if (!isScrubbing) return;
        const dx = e.clientX - startX;
        let sensitivity = step;
        if (e.shiftKey) sensitivity = step * 0.1;
        if (e.altKey)   sensitivity = step * 10;
        const snapped = Math.round((startVal + dx * sensitivity) / step) * step;
        const v = clamp(snapped);
        currentVal = v;
        display.textContent = v.toFixed(precision);
        onChange(v);
    });

    display.addEventListener('pointerup', (e) => {
        if (!isScrubbing) return;
        display.releasePointerCapture(e.pointerId);
        isScrubbing = false;
        display.classList.remove('scrubbing');
        document.body.style.cursor = '';

        const dx = Math.abs(e.clientX - startX);
        if (dx < 3) {
            display.style.display = 'none';
            input.style.display = 'inline-block';
            input.value = currentVal.toFixed(precision);
            input.focus();
            input.select();
        }
    });

    function commitEdit() {
        const parsed = parseFloat(input.value);
        if (!isNaN(parsed)) {
            const v = clamp(parsed);
            currentVal = v;
            display.textContent = v.toFixed(precision);
            onChange(v);
        }
        input.style.display = 'none';
        display.style.display = '';
    }

    input.addEventListener('blur', commitEdit);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter')  commitEdit();
        if (e.key === 'Escape') { input.style.display = 'none'; display.style.display = ''; }
    });

    wrapper.appendChild(display);
    wrapper.appendChild(input);

    if (suffix) {
        const s = document.createElement('span');
        s.className = 'sp-scrub-suffix';
        s.textContent = suffix;
        wrapper.appendChild(s);
    }

    return wrapper;
}

// ─── Start-at stepper ─────────────────────────────────────────────────────────

function makeStartAtStepper(value, format, onChange) {
    const max = getMaxForFormat(format);
    let current = value;

    const wrap = document.createElement('div');
    wrap.className = 'rp-stepper';

    const prev = document.createElement('button');
    prev.type = 'button';
    prev.className = 'rp-step-btn';
    prev.textContent = '<';

    // For numbers format: editable input; for others: display span
    let valueEl;
    if (format === 'numbers') {
        valueEl = document.createElement('input');
        valueEl.type = 'number';
        valueEl.className = 'rp-step-input';
        valueEl.value = current;
        valueEl.min = 1;
        valueEl.addEventListener('change', (e) => {
            const v = Math.max(1, Math.min(max, parseInt(e.target.value) || 1));
            current = v;
            valueEl.value = v;
            onChange(v);
        });
    } else {
        valueEl = document.createElement('span');
        valueEl.className = 'rp-step-display';
        valueEl.textContent = formatLabel(current, format);
    }

    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'rp-step-btn';
    next.textContent = '>';

    prev.addEventListener('click', () => {
        current = Math.max(1, current - 1);
        if (format === 'numbers') valueEl.value = current;
        else valueEl.textContent = formatLabel(current, format);
        onChange(current);
    });

    next.addEventListener('click', () => {
        current = Math.min(max, current + 1);
        if (format === 'numbers') valueEl.value = current;
        else valueEl.textContent = formatLabel(current, format);
        onChange(current);
    });

    wrap.appendChild(prev);
    wrap.appendChild(valueEl);
    wrap.appendChild(next);

    return { el: wrap, setValue: (v, fmt) => {
        current = v;
        if (fmt !== undefined) format = fmt;
        if (format === 'numbers') valueEl.value = v;
        else valueEl.textContent = formatLabel(v, format || 'numbers');
    }};
}

// ─── Direction SVG button ─────────────────────────────────────────────────────

const ARROW_SVG = `<svg width="20" height="16" viewBox="0 0 20 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8h16M14 3l4 5-4 5"/><line x1="6" y1="3" x2="2" y2="8"/><line x1="2" y1="8" x2="6" y2="13"/></svg>`;

function makeDirButton(currentDir, onChange) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'rp-dir-btn';
    let dir = currentDir;

    function updateIcon() {
        btn.innerHTML = `<span style="display:inline-flex;${dir === 'rtl' ? 'transform:scaleX(-1)' : ''}">${ARROW_SVG}</span>`;
        btn.title = dir === 'ltr' ? 'Left to right' : 'Right to left';
    }

    btn.addEventListener('click', () => {
        dir = dir === 'ltr' ? 'rtl' : 'ltr';
        updateIcon();
        onChange(dir);
    });

    updateIcon();
    return btn;
}

// ─── Position toggles ─────────────────────────────────────────────────────────

function makePosToggle(currentPos, labelFormat, onChange) {
    let pos = currentPos;

    const wrap = document.createElement('div');
    wrap.className = 'rp-position-wrap';

    const labelChar = { numbers:'1', LETTERS:'A', letters:'a', ROMAN:'I', roman:'i' }[labelFormat] || '1';

    const leftBtn = document.createElement('button');
    leftBtn.type = 'button';
    leftBtn.className = 'rp-pos-btn';
    leftBtn.textContent = labelChar;

    const dots = document.createElement('div');
    dots.className = 'rp-pos-dots';
    for (let i = 0; i < 5; i++) {
        const d = document.createElement('div');
        d.className = 'rp-pos-dot';
        dots.appendChild(d);
    }

    const rightBtn = document.createElement('button');
    rightBtn.type = 'button';
    rightBtn.className = 'rp-pos-btn';
    rightBtn.textContent = labelChar;

    function updateButtons() {
        const hasLeft  = pos === 'start' || pos === 'both';
        const hasRight = pos === 'end'   || pos === 'both';
        leftBtn.classList.toggle('active', hasLeft);
        rightBtn.classList.toggle('active', hasRight);
    }

    leftBtn.addEventListener('click', () => {
        const hasLeft  = pos === 'start' || pos === 'both';
        const hasRight = pos === 'end'   || pos === 'both';
        pos = hasLeft ? (hasRight ? 'end' : 'none') : (hasRight ? 'both' : 'start');
        updateButtons();
        onChange(pos);
    });

    rightBtn.addEventListener('click', () => {
        const hasLeft  = pos === 'start' || pos === 'both';
        const hasRight = pos === 'end'   || pos === 'both';
        pos = hasRight ? (hasLeft ? 'start' : 'none') : (hasLeft ? 'both' : 'end');
        updateButtons();
        onChange(pos);
    });

    updateButtons();
    wrap.appendChild(leftBtn);
    wrap.appendChild(dots);
    wrap.appendChild(rightBtn);
    return wrap;
}

// ─── helper: labeled section box (border-1 with divide-y rows) ────────────────

function makeLabeledSection() {
    const section = document.createElement('div');
    section.className = 'rp-labeled-section';
    return section;
}

function addLabeledRow(section, labelText, controlEl) {
    const row = document.createElement('div');
    row.className = 'rp-labeled-row';
    const lbl = document.createElement('span');
    lbl.className = 'rp-labeled-row-label';
    lbl.textContent = labelText;
    row.appendChild(lbl);
    if (controlEl) row.appendChild(controlEl);
    section.appendChild(row);
    return row;
}

// ─── ticket type select ───────────────────────────────────────────────────────

function makeTicketTypeSelect(currentId, onChange) {
    const sel = document.createElement('select');
    sel.className = 'rp-select-full';

    const none = document.createElement('option');
    none.value = '';
    none.textContent = 'No ticket type assigned';
    sel.appendChild(none);

    const cfg = readSeatPlannerConfig();
    const types = Array.isArray(cfg?.ticketTypes) ? cfg.ticketTypes : [];
    for (const t of types) {
        const opt = document.createElement('option');
        opt.value = t.id;
        opt.textContent = t.name;
        if (t.id === currentId) opt.selected = true;
        sel.appendChild(opt);
    }

    sel.addEventListener('change', () => onChange(sel.value || null));
    return sel;
}

// ─── Row panel ────────────────────────────────────────────────────────────────

function buildRowPanel(anchor) {
    const content = CONTENT_EL();
    if (!content) return;
    content.innerHTML = '';

    const chairs = store.items.filter(i => i.type === 'chair' && i.group_id === anchor.group_id);

    // ── header
    const header = document.createElement('div');
    header.className = 'rp-header';
    header.innerHTML = `<span class="rp-title">Row</span>`;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'rp-close';
    closeBtn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round"/></svg>`;
    closeBtn.addEventListener('click', () => deselect());
    header.appendChild(closeBtn);
    content.appendChild(header);

    // ── body
    const body = document.createElement('div');
    body.className = 'rp-body';
    content.appendChild(body);

    // ── Ticket type
    const catSection = document.createElement('div');
    catSection.className = 'rp-section';
    const catLabel = document.createElement('label');
    catLabel.className = 'rp-section-title';
    catLabel.textContent = 'Ticket type';
    catSection.appendChild(catLabel);
    const catSel = makeTicketTypeSelect(anchor.ticket_type || anchor.category, (val) => {
        updateAnchor(anchor, 'ticket_type', val);
        updateGroupChairs(anchor.group_id, 'ticket_type', val);
        render(); onItemsChange(store.items);
    });
    catSection.appendChild(catSel);
    body.appendChild(catSection);

    // ── Row info
    const infoSection = document.createElement('div');
    infoSection.className = 'rp-section';
    const infoTitle = document.createElement('h3');
    infoTitle.className = 'rp-section-title';
    infoTitle.textContent = 'Row';
    infoSection.appendChild(infoTitle);

    // Number of seats (read-only)
    const seatCountRow = document.createElement('div');
    seatCountRow.className = 'rp-kv';
    seatCountRow.innerHTML = `<span class="rp-kv-label">Number of seats</span><span class="rp-kv-value">${chairs.length}</span>`;
    infoSection.appendChild(seatCountRow);

    // Curve ScrubInput
    const curveRow = document.createElement('div');
    curveRow.className = 'rp-kv';
    curveRow.innerHTML = `<span class="rp-kv-label">Curve</span>`;
    let curveTimer;
    const curveScrub = makeScrubInput(anchor.curve ?? 0, 0, 30, 0.1, '', (v) => {
        updateAnchor(anchor, 'curve', v);
        clearTimeout(curveTimer);
        curveTimer = setTimeout(() => rebuildRowChairs(anchor.group_id), 250);
    });
    curveRow.appendChild(curveScrub);
    infoSection.appendChild(curveRow);

    // Seat spacing ScrubInput
    const spacingRow = document.createElement('div');
    spacingRow.className = 'rp-kv';
    spacingRow.innerHTML = `<span class="rp-kv-label">Seat spacing</span>`;
    const spacingScrub = makeScrubInput(anchor.seat_spacing ?? 1.67, 0.1, 10, 0.1, 'pt', (v) => {
        updateAnchor(anchor, 'seat_spacing', v);
        rebuildRowChairs(anchor.group_id);
    });
    spacingRow.appendChild(spacingScrub);
    infoSection.appendChild(spacingRow);

    body.appendChild(infoSection);

    // ── Section label
    const sectionLabelDiv = document.createElement('div');
    sectionLabelDiv.className = 'rp-section';
    const slTitle = document.createElement('h3');
    slTitle.className = 'rp-section-title';
    slTitle.textContent = 'Section labeling';
    sectionLabelDiv.appendChild(slTitle);
    const slInput = document.createElement('input');
    slInput.type = 'text';
    slInput.className = 'rp-input-full';
    slInput.placeholder = 'Section label';
    slInput.value = anchor.row_label || '';
    let slTimer;
    slInput.addEventListener('input', (e) => {
        clearTimeout(slTimer);
        slTimer = setTimeout(() => {
            updateAnchor(anchor, 'row_label', e.target.value);
            render(); onItemsChange(store.items);
        }, 300);
    });
    sectionLabelDiv.appendChild(slInput);
    body.appendChild(sectionLabelDiv);

    // ── Row labeling (bordered section)
    const rowLabelDiv = document.createElement('div');
    rowLabelDiv.className = 'rp-section';
    const rlTitle = document.createElement('h3');
    rlTitle.className = 'rp-section-title';
    rlTitle.textContent = 'Row labeling';
    rowLabelDiv.appendChild(rlTitle);

    const rlSection = makeLabeledSection();

    // Enabled
    const rlEnabledRow = document.createElement('div');
    rlEnabledRow.className = 'rp-labeled-row';
    rlEnabledRow.innerHTML = `<span class="rp-labeled-row-label">Enabled</span>`;
    const rlCheck = document.createElement('input');
    rlCheck.type = 'checkbox';
    rlCheck.checked = anchor.row_label_enabled !== false;
    rlCheck.style.cssText = 'width:16px;height:16px;accent-color:#2563eb;cursor:pointer';
    rlCheck.addEventListener('change', () => {
        updateAnchor(anchor, 'row_label_enabled', rlCheck.checked);
        render(); onItemsChange(store.items);
    });
    rlEnabledRow.appendChild(rlCheck);
    rlSection.appendChild(rlEnabledRow);

    // Labels format
    let rowFmt = anchor.row_label_format || 'numbers';
    const rlFmtRow = document.createElement('div');
    rlFmtRow.className = 'rp-labeled-row';
    rlFmtRow.innerHTML = `<span class="rp-labeled-row-label">Labels</span>`;
    const rlFmtSel = document.createElement('select');
    rlFmtSel.className = 'rp-select-compact';
    [['numbers','1, 2, 3...'],['LETTERS','A, B, C...'],['letters','a, b, c...'],['ROMAN','I, II, III...'],['roman','i, ii, iii...']].forEach(([v,t]) => {
        const opt = document.createElement('option');
        opt.value = v; opt.textContent = t;
        if (v === rowFmt) opt.selected = true;
        rlFmtSel.appendChild(opt);
    });
    rlFmtSel.addEventListener('change', () => {
        rowFmt = rlFmtSel.value;
        updateAnchor(anchor, 'row_label_format', rowFmt);
        render(); onItemsChange(store.items);
    });
    rlFmtRow.appendChild(rlFmtSel);
    rlSection.appendChild(rlFmtRow);

    // Start at
    const rlStartRow = document.createElement('div');
    rlStartRow.className = 'rp-labeled-row';
    rlStartRow.innerHTML = `<span class="rp-labeled-row-label">Start at</span>`;
    const rlStepper = makeStartAtStepper(anchor.row_label_start_at ?? 1, rowFmt, (v) => {
        updateAnchor(anchor, 'row_label_start_at', v);
        render(); onItemsChange(store.items);
    });
    rlStartRow.appendChild(rlStepper.el);
    rlSection.appendChild(rlStartRow);

    // Direction
    const rlDirRow = document.createElement('div');
    rlDirRow.className = 'rp-labeled-row';
    rlDirRow.innerHTML = `<span class="rp-labeled-row-label">Direction</span>`;
    const rlDirBtn = makeDirButton(anchor.row_label_direction || 'ltr', (dir) => {
        updateAnchor(anchor, 'row_label_direction', dir);
        render(); onItemsChange(store.items);
    });
    rlDirRow.appendChild(rlDirBtn);
    rlSection.appendChild(rlDirRow);

    // Position
    const rlPosRow = document.createElement('div');
    rlPosRow.className = 'rp-labeled-row';
    rlPosRow.innerHTML = `<span class="rp-labeled-row-label">Position</span>`;
    const rlPosTgl = makePosToggle(anchor.row_label_position || 'both', rowFmt, (pos) => {
        updateAnchor(anchor, 'row_label_position', pos);
        render(); onItemsChange(store.items);
    });
    rlPosRow.appendChild(rlPosTgl);
    rlSection.appendChild(rlPosRow);

    // Displayed type
    const rlTypeRow = document.createElement('div');
    rlTypeRow.className = 'rp-labeled-row';
    rlTypeRow.innerHTML = `<span class="rp-labeled-row-label">Displayed type</span>`;
    const rlTypeInput = document.createElement('input');
    rlTypeInput.type = 'text';
    rlTypeInput.className = 'rp-input-compact';
    rlTypeInput.value = anchor.row_displayed_type || 'Row';
    rlTypeInput.addEventListener('change', () => {
        updateAnchor(anchor, 'row_displayed_type', rlTypeInput.value || 'Row');
        render(); onItemsChange(store.items);
    });
    rlTypeRow.appendChild(rlTypeInput);
    rlSection.appendChild(rlTypeRow);

    rowLabelDiv.appendChild(rlSection);
    body.appendChild(rowLabelDiv);

    // ── Seat labeling (bordered section)
    const seatLabelDiv = document.createElement('div');
    seatLabelDiv.className = 'rp-section';
    const slLabelTitle = document.createElement('h3');
    slLabelTitle.className = 'rp-section-title';
    slLabelTitle.textContent = 'Seat labeling';
    seatLabelDiv.appendChild(slLabelTitle);

    const slSection = makeLabeledSection();

    // Enabled
    const slEnabledRow = document.createElement('div');
    slEnabledRow.className = 'rp-labeled-row';
    slEnabledRow.innerHTML = `<span class="rp-labeled-row-label">Enabled</span>`;
    const slCheck = document.createElement('input');
    slCheck.type = 'checkbox';
    slCheck.checked = !!anchor.seat_label_enabled;
    slCheck.style.cssText = 'width:16px;height:16px;accent-color:#2563eb;cursor:pointer';
    slCheck.addEventListener('change', () => {
        updateAnchor(anchor, 'seat_label_enabled', slCheck.checked);
        render(); onItemsChange(store.items);
    });
    slEnabledRow.appendChild(slCheck);
    slSection.appendChild(slEnabledRow);

    // Labels format
    let seatFmt = anchor.seat_label_format || 'numbers';
    const slFmtRow = document.createElement('div');
    slFmtRow.className = 'rp-labeled-row';
    slFmtRow.innerHTML = `<span class="rp-labeled-row-label">Labels</span>`;
    const slFmtSel = document.createElement('select');
    slFmtSel.className = 'rp-select-compact';
    [['numbers','1, 2, 3...'],['LETTERS','A, B, C...'],['letters','a, b, c...'],['ROMAN','I, II, III...'],['roman','i, ii, iii...']].forEach(([v,t]) => {
        const opt = document.createElement('option');
        opt.value = v; opt.textContent = t;
        if (v === seatFmt) opt.selected = true;
        slFmtSel.appendChild(opt);
    });
    slFmtSel.addEventListener('change', () => {
        seatFmt = slFmtSel.value;
        updateAnchor(anchor, 'seat_label_format', seatFmt);
        render(); onItemsChange(store.items);
    });
    slFmtRow.appendChild(slFmtSel);
    slSection.appendChild(slFmtRow);

    // Start at
    const slStartRow = document.createElement('div');
    slStartRow.className = 'rp-labeled-row';
    slStartRow.innerHTML = `<span class="rp-labeled-row-label">Start at</span>`;
    const slStepper = makeStartAtStepper(anchor.seat_label_start_at ?? 1, seatFmt, (v) => {
        updateAnchor(anchor, 'seat_label_start_at', v);
        render(); onItemsChange(store.items);
    });
    slStartRow.appendChild(slStepper.el);
    slSection.appendChild(slStartRow);

    // Direction
    const slDirRow = document.createElement('div');
    slDirRow.className = 'rp-labeled-row';
    slDirRow.innerHTML = `<span class="rp-labeled-row-label">Direction</span>`;
    const slDirBtn = makeDirButton(anchor.seat_label_dir || 'ltr', (dir) => {
        updateAnchor(anchor, 'seat_label_dir', dir);
        render(); onItemsChange(store.items);
    });
    slDirRow.appendChild(slDirBtn);
    slSection.appendChild(slDirRow);

    // Displayed type
    const slTypeRow = document.createElement('div');
    slTypeRow.className = 'rp-labeled-row';
    slTypeRow.innerHTML = `<span class="rp-labeled-row-label">Displayed type</span>`;
    const slTypeInput = document.createElement('input');
    slTypeInput.type = 'text';
    slTypeInput.className = 'rp-input-compact';
    slTypeInput.value = anchor.seat_displayed_type || 'Seat';
    slTypeInput.addEventListener('change', () => {
        updateAnchor(anchor, 'seat_displayed_type', slTypeInput.value || 'Seat');
        render(); onItemsChange(store.items);
    });
    slTypeRow.appendChild(slTypeInput);
    slSection.appendChild(slTypeRow);

    seatLabelDiv.appendChild(slSection);
    body.appendChild(seatLabelDiv);

    // ── Delete
    if (!store.readOnly) {
        const delSection = document.createElement('div');
        delSection.className = 'rp-section rp-delete-section';
        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn btn-sm btn-outline-danger w-100';
        delBtn.textContent = 'Delete row';
        delBtn.addEventListener('click', () => deleteGroup(anchor.group_id));
        delSection.appendChild(delBtn);
        body.appendChild(delSection);
    }
}

// ─── Table panel ──────────────────────────────────────────────────────────────

function buildTablePanel(anchor) {
    const content = CONTENT_EL();
    if (!content) return;
    content.innerHTML = '';

    const chairs = store.items.filter(i => i.type === 'chair' && i.group_id === anchor.group_id);
    const isCircle = Math.abs(anchor.width - anchor.height) < 0.01;

    // ── header
    const header = document.createElement('div');
    header.className = 'rp-header';
    header.innerHTML = `<span class="rp-title">Table</span>`;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'rp-close';
    closeBtn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round"/></svg>`;
    closeBtn.addEventListener('click', () => deselect());
    header.appendChild(closeBtn);
    content.appendChild(header);

    // ── body
    const body = document.createElement('div');
    body.className = 'rp-body';
    content.appendChild(body);

    // ── Ticket type
    const catSection = document.createElement('div');
    catSection.className = 'rp-section';
    const catLabel = document.createElement('label');
    catLabel.className = 'rp-section-title';
    catLabel.textContent = 'Ticket type';
    catSection.appendChild(catLabel);
    const catSel = makeTicketTypeSelect(anchor.ticket_type || anchor.category, (val) => {
        updateAnchor(anchor, 'ticket_type', val);
        updateGroupChairs(anchor.group_id, 'ticket_type', val);
        render(); onItemsChange(store.items);
    });
    catSection.appendChild(catSel);
    body.appendChild(catSection);

    // ── Table info
    const tableSection = document.createElement('div');
    tableSection.className = 'rp-section';
    const tableTitle = document.createElement('h3');
    tableTitle.className = 'rp-section-title';
    tableTitle.textContent = isCircle ? 'Round Table' : 'Table';
    tableSection.appendChild(tableTitle);

    // Chairs (read-only)
    const chairsRow = document.createElement('div');
    chairsRow.className = 'rp-kv';
    chairsRow.innerHTML = `<span class="rp-kv-label">Chairs</span><span class="rp-kv-value">${chairs.length} chairs</span>`;
    tableSection.appendChild(chairsRow);

    // Open spaces ScrubInput
    const openRow = document.createElement('div');
    openRow.className = 'rp-kv';
    openRow.innerHTML = `<span class="rp-kv-label">Open spaces</span>`;
    const openScrub = makeScrubInput(anchor.open_spaces ?? 0, 0, 20, 1, '', (v) => {
        updateAnchor(anchor, 'open_spaces', Math.round(v));
        onItemsChange(store.items);
    });
    openRow.appendChild(openScrub);
    tableSection.appendChild(openRow);

    // Automatic radius checkbox
    const autoRow = document.createElement('label');
    autoRow.className = 'rp-check-row';
    const autoCheck = document.createElement('input');
    autoCheck.type = 'checkbox';
    autoCheck.checked = anchor.automatic_radius !== false;
    autoCheck.addEventListener('change', () => {
        updateAnchor(anchor, 'automatic_radius', autoCheck.checked);
        onItemsChange(store.items);
    });
    autoRow.appendChild(autoCheck);
    autoRow.appendChild(document.createTextNode('Automatic radius'));
    tableSection.appendChild(autoRow);

    body.appendChild(tableSection);

    // ── Shape
    const shapeSection = document.createElement('div');
    shapeSection.className = 'rp-section';
    const shapeTitle = document.createElement('h3');
    shapeTitle.className = 'rp-section-title';
    shapeTitle.textContent = 'Shape';
    shapeSection.appendChild(shapeTitle);

    const rotRow = document.createElement('div');
    rotRow.className = 'rp-kv';
    rotRow.innerHTML = `<span class="rp-kv-label">Rotation</span>`;
    const rotScrub = makeScrubInput(anchor.rotation ?? 0, -360, 360, 1, '°', (v) => {
        updateAnchor(anchor, 'rotation', v);
        for (const item of store.items) {
            if (item.group_id === anchor.group_id || item.id === anchor.id) item.rotation = v;
        }
        render(); onItemsChange(store.items);
    });
    rotRow.appendChild(rotScrub);
    shapeSection.appendChild(rotRow);
    body.appendChild(shapeSection);

    // ── Section labeling
    const sectionLabelDiv = document.createElement('div');
    sectionLabelDiv.className = 'rp-section';
    const slTitle = document.createElement('h3');
    slTitle.className = 'rp-section-title';
    slTitle.textContent = 'Section labeling';
    sectionLabelDiv.appendChild(slTitle);
    const slInput = document.createElement('input');
    slInput.type = 'text';
    slInput.className = 'rp-input-full';
    slInput.placeholder = 'Section label';
    slInput.value = anchor.section_label || '';
    let slTimer;
    slInput.addEventListener('input', (e) => {
        clearTimeout(slTimer);
        slTimer = setTimeout(() => {
            updateAnchor(anchor, 'section_label', e.target.value || null);
            render(); onItemsChange(store.items);
        }, 300);
    });
    sectionLabelDiv.appendChild(slInput);
    body.appendChild(sectionLabelDiv);

    // ── Table labeling
    const tableLabelDiv = document.createElement('div');
    tableLabelDiv.className = 'rp-section';
    const tlTitle = document.createElement('h3');
    tlTitle.className = 'rp-section-title';
    tlTitle.textContent = 'Table labeling';
    tableLabelDiv.appendChild(tlTitle);

    const tlLabelRow = document.createElement('div');
    tlLabelRow.style.marginBottom = '10px';
    const tlLabelLbl = document.createElement('label');
    tlLabelLbl.style.cssText = 'display:block;font-size:12px;color:#6b7280;margin-bottom:4px';
    tlLabelLbl.textContent = 'Label';
    const tlLabelInput = document.createElement('input');
    tlLabelInput.type = 'text';
    tlLabelInput.className = 'rp-input-full';
    tlLabelInput.placeholder = 'Table label';
    tlLabelInput.value = anchor.table_label || '';
    let tlTimer;
    tlLabelInput.addEventListener('input', (e) => {
        clearTimeout(tlTimer);
        tlTimer = setTimeout(() => {
            updateAnchor(anchor, 'table_label', e.target.value || null);
            render(); onItemsChange(store.items);
        }, 300);
    });
    tlLabelRow.appendChild(tlLabelLbl);
    tlLabelRow.appendChild(tlLabelInput);
    tableLabelDiv.appendChild(tlLabelRow);

    const tlVisRow = document.createElement('label');
    tlVisRow.className = 'rp-check-row';
    const tlVisCheck = document.createElement('input');
    tlVisCheck.type = 'checkbox';
    tlVisCheck.checked = anchor.table_label_visible !== false;
    tlVisCheck.addEventListener('change', () => {
        updateAnchor(anchor, 'table_label_visible', tlVisCheck.checked);
        render(); onItemsChange(store.items);
    });
    tlVisRow.appendChild(tlVisCheck);
    tlVisRow.appendChild(document.createTextNode('Visible'));
    tableLabelDiv.appendChild(tlVisRow);
    body.appendChild(tableLabelDiv);

    // ── Seat labeling
    const seatLabelDiv = document.createElement('div');
    seatLabelDiv.className = 'rp-section';
    const sltTitle = document.createElement('h3');
    sltTitle.className = 'rp-section-title';
    sltTitle.textContent = 'Seat labeling';
    seatLabelDiv.appendChild(sltTitle);

    // Start at
    const sltStartRow = document.createElement('div');
    sltStartRow.style.marginBottom = '10px';
    const sltStartLbl = document.createElement('label');
    sltStartLbl.style.cssText = 'display:block;font-size:12px;color:#6b7280;margin-bottom:4px';
    sltStartLbl.textContent = 'Start at';
    const sltStartScrub = makeScrubInput(anchor.seat_label_start ?? 1, 1, 999, 1, '', (v) => {
        updateAnchor(anchor, 'seat_label_start', Math.round(v));
        onItemsChange(store.items);
    });
    sltStartRow.appendChild(sltStartLbl);
    sltStartRow.appendChild(sltStartScrub);
    seatLabelDiv.appendChild(sltStartRow);

    // Direction
    const sltDirRow = document.createElement('div');
    const sltDirLbl = document.createElement('label');
    sltDirLbl.style.cssText = 'display:block;font-size:12px;color:#6b7280;margin-bottom:4px';
    sltDirLbl.textContent = 'Direction';
    const sltDirSel = document.createElement('select');
    sltDirSel.className = 'rp-select-full';
    [['clockwise','Clockwise'],['counterclockwise','Counterclockwise']].forEach(([v,t]) => {
        const opt = document.createElement('option');
        opt.value = v; opt.textContent = t;
        if (v === (anchor.seat_label_direction || 'clockwise')) opt.selected = true;
        sltDirSel.appendChild(opt);
    });
    sltDirSel.addEventListener('change', () => {
        updateAnchor(anchor, 'seat_label_direction', sltDirSel.value);
        onItemsChange(store.items);
    });
    sltDirRow.appendChild(sltDirLbl);
    sltDirRow.appendChild(sltDirSel);
    seatLabelDiv.appendChild(sltDirRow);
    body.appendChild(seatLabelDiv);

    // ── Delete
    if (!store.readOnly) {
        const delSection = document.createElement('div');
        delSection.className = 'rp-section rp-delete-section';
        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn btn-sm btn-outline-danger w-100';
        delBtn.textContent = 'Delete table';
        delBtn.addEventListener('click', () => deleteGroup(anchor.group_id));
        delSection.appendChild(delBtn);
        body.appendChild(delSection);
    }
}

// ─── helpers ──────────────────────────────────────────────────────────────────

function updateAnchor(anchor, field, value) {
    const item = store.items.find(i => i.id === anchor.id);
    if (item) {
        item[field] = value;
        if (field === 'ticket_type') {
            delete item.category;
        }
    }
    anchor[field] = value;
    if (field === 'ticket_type') {
        delete anchor.category;
    }
    store.dirty = true;
}

function updateGroupChairs(groupId, field, value) {
    for (const item of store.items) {
        if (item.type === 'chair' && item.group_id === groupId) {
            item[field] = value;
            if (field === 'ticket_type') {
                delete item.category;
            }
        }
    }
}
