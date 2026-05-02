/**
 * Placement engine — handles all placement modes:
 *   row, custom-row, multi-row, table, single-chair
 *
 * When a placement tool is active, canvas clicks land here.
 */

import { store } from './store.js';
import { snapToGrid, screenToWorld, render, getScale, getCameraX, getCameraY, deselect } from './canvas-v2.js';
import { computeRowSeatPositions } from './arc-geometry.js';

const CHAIR_SIZE = 1.67;

let onItemsChange  = () => {};
let onSelectChange = () => {};
let customRowStart = null;   // world { x, y }
let multiRowStart  = null;
let multiRowEnd    = null;
let multiRowCount  = 3;

export function initPlacementV2(callbacks = {}) {
    onItemsChange  = callbacks.onItemsChange  || onItemsChange;
    onSelectChange = callbacks.onSelectChange || onSelectChange;

    const wrapper = document.getElementById('canvas-wrapper');
    if (!wrapper) return;

    wrapper.addEventListener('click', onCanvasClick);
    wrapper.addEventListener('mousemove', onCanvasMouseMoveForMulti);

    // Listen for multi-row count changes from sidebar
    document.addEventListener('sp:multi-row-count', (e) => {
        multiRowCount = e.detail || 3;
    });
}

function onCanvasClick(e) {
    if (!store.placementMode) return;
    if (store.readOnly) return;
    if (e.target.closest('.sp-item, .sp-rotate-handle, .sp-extend-handle')) return;

    const wrapper  = document.getElementById('canvas-wrapper');
    const rect     = wrapper.getBoundingClientRect();
    const wp       = screenToWorld(e.clientX - rect.left, e.clientY - rect.top);
    const wx       = snapToGrid(wp.x);
    const wy       = snapToGrid(wp.y);

    switch (store.placementMode) {
        case 'row':        placeRow(wx, wy);       break;
        case 'custom-row': handleCustomRowClick(wx, wy); break;
        case 'multi-row':  handleMultiRowClick(wx, wy);  break;
        case 'table':      placeTable(wx, wy);     break;
        case 'chair':      placeChair(wx, wy);     break;
    }
}

// ─── place a standard row ─────────────────────────────────────────────────────

/**
 * @param {number} wx
 * @param {number} wy
 * @param {number|null} seatCount
 * @param {number} angle
 * @param {{ noSelect?: boolean, noRender?: boolean }} [opts]
 * @returns {string} groupId
 */
export function placeRow(wx, wy, seatCount = null, angle = 0, opts = {}) {
    const { noSelect = false, noRender = false } = opts;
    const count  = seatCount || (store.activeTool?.seats ?? 5);
    const groupId = crypto.randomUUID();
    const rowId   = crypto.randomUUID();

    const rowItem = {
        id:          rowId,
        type:        'row',
        x:           wx,
        y:           wy,
        width:       count * CHAIR_SIZE,
        height:      CHAIR_SIZE,
        rotation:    angle,
        group_id:    groupId,
        seat_count:  count,
        seat_spacing: CHAIR_SIZE,
        curve:       0,
        row_label_enabled: true,
        row_label_format:  'numbers',
        row_label_start_at: 1,
        row_label_direction: 'ltr',
        row_label_position: 'both',
        row_displayed_type: 'Row',
        seat_label_enabled: false,
        seat_label_format: 'numbers',
        seat_label_start_at: 1,
        seat_label_dir: 'ltr',
        seat_displayed_type: 'Seat',
    };

    const chairs = buildRowChairs(rowItem);
    store.items.push(rowItem, ...chairs);
    store.dirty = true;

    if (!noSelect) {
        // Auto-select the new group
        store.selectedGroupId  = groupId;
        store.selectedGroupIds = [];
        store.selectedIds      = [rowId, ...chairs.map(c => c.id)];
    }

    if (!noRender) {
        render();
        onItemsChange(store.items);
    }
    return groupId;
}

function buildRowChairs(rowItem) {
    const positions = computeRowSeatPositions({
        seat_count:  rowItem.seat_count,
        seat_spacing: rowItem.seat_spacing,
        curve:       rowItem.curve,
    });

    const cx  = rowItem.x + rowItem.width  / 2;
    const cy  = rowItem.y + rowItem.height / 2;
    const rot = ((rowItem.rotation || 0) * Math.PI) / 180;
    const cos = Math.cos(rot);
    const sin = Math.sin(rot);

    return positions.map((pos) => ({
        id:       crypto.randomUUID(),
        type:     'chair',
        x:        cx + (pos.x * cos - pos.y * sin) - CHAIR_SIZE / 2,
        y:        cy + (pos.x * sin + pos.y * cos) - CHAIR_SIZE / 2,
        width:    CHAIR_SIZE,
        height:   CHAIR_SIZE,
        rotation: rowItem.rotation + (pos.angle * 180) / Math.PI,
        group_id: rowItem.group_id,
    }));
}

// Rebuild chairs for a row after curve/spacing/count changes
export function rebuildRowChairs(groupId) {
    const anchor = store.items.find(i => i.group_id === groupId && i.type === 'row');
    if (!anchor) return;

    // Remove old chairs
    store.items = store.items.filter(i => !(i.type === 'chair' && i.group_id === groupId));

    // Rebuild
    const newChairs = buildRowChairs(anchor);
    store.items.push(...newChairs);

    render();
    onItemsChange(store.items);
}

// ─── custom row (click-drag to define length) ─────────────────────────────────

function handleCustomRowClick(wx, wy) {
    if (!customRowStart) {
        customRowStart = { x: wx, y: wy };
        // Update sidebar hint
        document.dispatchEvent(new CustomEvent('sp:placement-hint', {
            detail: 'Click to set the end of the row.',
        }));
        return;
    }

    const dx    = wx - customRowStart.x;
    const dy    = wy - customRowStart.y;
    const dist  = Math.sqrt(dx * dx + dy * dy);
    const count = Math.max(1, Math.round(dist / CHAIR_SIZE));
    const angle = (Math.atan2(dy, dx) * 180) / Math.PI;

    placeRow(customRowStart.x, customRowStart.y, count, angle);
    customRowStart = null;

    document.dispatchEvent(new CustomEvent('sp:placement-hint', {
        detail: 'Click to place the start of the row.',
    }));
}

function onCanvasMouseMoveForMulti(e) {
    if (store.placementMode === 'custom-row' && customRowStart) {
        const wrapper = document.getElementById('canvas-wrapper');
        const rect    = wrapper.getBoundingClientRect();
        const wp      = screenToWorld(e.clientX - rect.left, e.clientY - rect.top);
        const wx      = snapToGrid(wp.x);
        const wy      = snapToGrid(wp.y);

        const dx    = wx - customRowStart.x;
        const dy    = wy - customRowStart.y;
        const dist  = Math.sqrt(dx * dx + dy * dy);
        const count = Math.max(1, Math.round(dist / CHAIR_SIZE));

        document.dispatchEvent(new CustomEvent('sp:placement-hint', {
            detail: `${count} seats — click to place.`,
        }));
    }

    if (store.placementMode === 'multi-row' && multiRowStart) {
        const wrapper = document.getElementById('canvas-wrapper');
        const rect    = wrapper.getBoundingClientRect();
        const wp      = screenToWorld(e.clientX - rect.left, e.clientY - rect.top);
        multiRowEnd = { x: snapToGrid(wp.x), y: snapToGrid(wp.y) };
    }
}

// ─── multi-row placement ──────────────────────────────────────────────────────

function handleMultiRowClick(wx, wy) {
    if (!multiRowStart) {
        multiRowStart = { x: wx, y: wy };
        document.dispatchEvent(new CustomEvent('sp:placement-hint', {
            detail: 'Click again to set row spacing direction.',
        }));
        return;
    }

    if (!multiRowEnd) multiRowEnd = { x: wx, y: wy };

    const dx    = multiRowEnd.x - multiRowStart.x;
    const dy    = multiRowEnd.y - multiRowStart.y;
    const seats = store.activeTool?.seats ?? 8;

    // Place all rows, collecting their group IDs
    const placedGroupIds = [];
    for (let r = 0; r < multiRowCount; r++) {
        const t  = multiRowCount > 1 ? r / (multiRowCount - 1) : 0;
        const rx = multiRowStart.x + t * dx;
        const ry = multiRowStart.y + t * dy;
        const gid = placeRow(rx, ry, seats, 0, { noSelect: true, noRender: true });
        placedGroupIds.push(gid);
    }

    multiRowStart = null;
    multiRowEnd   = null;

    // Select ALL placed rows as a batch
    store.selectedGroupId  = null;
    store.selectedGroupIds = placedGroupIds;
    store.selectedIds      = store.items
        .filter(i => placedGroupIds.includes(i.group_id) || placedGroupIds.includes(i.id))
        .map(i => i.id);

    // Exit multi-row placement mode
    store.placementMode = null;
    document.dispatchEvent(new CustomEvent('sp:placement-mode-changed', { detail: null }));
    document.dispatchEvent(new CustomEvent('sp:placement-hint', { detail: null }));

    render();
    onItemsChange(store.items);
    onSelectChange({ type: 'multi', groupIds: placedGroupIds });
}

// ─── place table ──────────────────────────────────────────────────────────────

export function placeTable(wx, wy) {
    const tool      = store.activeTool;
    if (!tool) return;

    const isCircle  = !!tool.tableDiameter;
    const tw        = tool.tableW || tool.tableDiameter || 4;
    const th        = tool.tableH || tool.tableDiameter || 4;
    const numChairs = tool.chairs || (isCircle ? circleChairCount(tw) : 4);
    const groupId   = crypto.randomUUID();
    const tableId   = crypto.randomUUID();

    const tableItem = {
        id:          tableId,
        type:        'table',
        x:           wx,
        y:           wy,
        width:       tw,
        height:      th,
        rotation:    0,
        group_id:    groupId,
        chair_count: numChairs,
        open_spaces: 0,
        automatic_radius: true,
        table_label: '',
        table_label_visible: true,
        seat_label_start: 1,
        seat_label_direction: 'clockwise',
    };

    const chairs = isCircle
        ? buildCircleTableChairs(tableItem)
        : buildRectTableChairs(tableItem);

    store.items.push(tableItem, ...chairs);
    store.dirty = true;

    store.selectedGroupId = groupId;
    store.selectedIds = [tableId, ...chairs.map(c => c.id)];

    render();
    onItemsChange(store.items);
}

function circleChairCount(diameter) {
    if (diameter >= 6) return 10;
    if (diameter >= 5) return 8;
    if (diameter >= 4) return 6;
    return 4;
}

function buildCircleTableChairs(table) {
    const n         = table.chair_count;
    const radius    = table.width / 2;
    const offset    = radius + CHAIR_SIZE * 0.7;
    const cx        = table.x + table.width  / 2;
    const cy        = table.y + table.height / 2;

    return Array.from({ length: n }, (_, i) => {
        const angle = (i * 2 * Math.PI) / n - Math.PI / 2;
        return {
            id:       crypto.randomUUID(),
            type:     'chair',
            x:        cx + offset * Math.cos(angle) - CHAIR_SIZE / 2,
            y:        cy + offset * Math.sin(angle) - CHAIR_SIZE / 2,
            width:    CHAIR_SIZE,
            height:   CHAIR_SIZE,
            rotation: (angle * 180) / Math.PI + 90,
            group_id: table.group_id,
        };
    });
}

function buildRectTableChairs(table) {
    const n  = table.chair_count;
    const tw = table.width;
    const th = table.height;
    const d  = CHAIR_SIZE * 0.7;

    // Evenly spaced around perimeter
    const perimeter = 2 * (tw + 2 * d) + 2 * (th + 2 * d);
    const step      = perimeter / n;

    const cx = table.x + tw / 2;
    const cy = table.y + th / 2;

    const chairs = [];
    for (let i = 0; i < n; i++) {
        let s = i * step;
        let px, py, rot;

        const top    = tw + 2 * d;
        const right  = th + 2 * d;
        const bottom = tw + 2 * d;
        const left   = th + 2 * d;

        if (s < top) {
            px = -tw / 2 - d + s;
            py = -th / 2 - d - CHAIR_SIZE / 2;
            rot = 0;
        } else if (s < top + right) {
            s -= top;
            px = tw / 2 + d + CHAIR_SIZE / 2;
            py = -th / 2 - d + s;
            rot = 90;
        } else if (s < top + right + bottom) {
            s -= top + right;
            px = tw / 2 + d - s;
            py = th / 2 + d + CHAIR_SIZE / 2;
            rot = 180;
        } else {
            s -= top + right + bottom;
            px = -tw / 2 - d - CHAIR_SIZE / 2;
            py = th / 2 + d - s;
            rot = 270;
        }

        chairs.push({
            id:       crypto.randomUUID(),
            type:     'chair',
            x:        cx + px - CHAIR_SIZE / 2,
            y:        cy + py - CHAIR_SIZE / 2,
            width:    CHAIR_SIZE,
            height:   CHAIR_SIZE,
            rotation: rot,
            group_id: table.group_id,
        });
    }
    return chairs;
}

// ─── single chair ─────────────────────────────────────────────────────────────

export function placeChair(wx, wy) {
    const id = crypto.randomUUID();
    store.items.push({
        id,
        type:     'chair',
        x:        wx,
        y:        wy,
        width:    CHAIR_SIZE,
        height:   CHAIR_SIZE,
        rotation: 0,
        group_id: id,  // its own group
    });
    store.dirty = true;
    render();
    onItemsChange(store.items);
}

// ─── rebuild table chairs (called from properties panel) ─────────────────────

export function rebuildTableChairs(groupId) {
    const anchor = store.items.find(i => i.group_id === groupId && i.type === 'table');
    if (!anchor) return;

    store.items = store.items.filter(i => !(i.type === 'chair' && i.group_id === groupId));

    const isCircle = Math.abs(anchor.width - anchor.height) < 0.01;
    const newChairs = isCircle
        ? buildCircleTableChairs(anchor)
        : buildRectTableChairs(anchor);

    store.items.push(...newChairs);
    render();
    onItemsChange(store.items);
}
