/**
 * CSS-transform canvas engine — replaces Konva for the v2 seat planner.
 *
 * World units = feet.  Screen units = pixels.
 * scale (px/ft) converts between them.
 *
 * The DOM tree inside #canvas-wrapper:
 *
 *   #sp-viewport          (absolute-positioned; receives translate for pan)
 *     #sp-room            (white room surface, sized roomW×roomH in px)
 *       .sp-item          (one per FurnitureItem)
 *   #sp-selection-overlay (pointer-events:none; absolute; rotation / extend handles)
 *   #sp-marquee           (marquee selection rectangle)
 *   #sp-placement-preview (placement preview ghost)
 */

import { store } from './store.js';
import { computeRowSeatPositions } from './arc-geometry.js';
import { formatLabel } from './label-format.js';
import { readSeatPlannerConfig } from './planner-config.js';

function colorHexForTicketTypeItem(item) {
    const id = item.ticket_type || item.category;
    if (!id) {
        return null;
    }
    const cfg = readSeatPlannerConfig();
    const types = Array.isArray(cfg?.ticketTypes) ? cfg.ticketTypes : [];
    const t = types.find((x) => x.id === id);

    return t?.color_hex || null;
}

// ─── constants ────────────────────────────────────────────────────────────────
const CHAIR_SIZE    = 1.67;   // feet
const GRID_SIZE     = 0.5;    // feet — snap grid
const MIN_SCALE     = 4;
const MAX_SCALE     = 100;
const ZOOM_STEP     = 6;
const CLICK_TOL_PX  = 4;

// ─── module-level camera state ────────────────────────────────────────────────
let scale   = 50;    // px / ft
let cameraX = 0;     // px
let cameraY = 0;     // px

// ─── dom refs ────────────────────────────────────────────────────────────────
let wrapperEl   = null;
let viewportEl  = null;
let roomEl      = null;
let overlayEl   = null;
let marqueeEl   = null;
let previewEl   = null;

// ─── interaction state ────────────────────────────────────────────────────────
let isPanning         = false;
let spaceDown         = false;
let panStart          = null;   // { x, y } screen
let panLast           = null;
let panMoved          = false;

let isDragging        = false;
let draggedGroupId    = null;   // group_id of items being dragged
let dragStartCursor   = null;   // world { x, y }
let dragStartPositions= new Map(); // id → { x, y }
let mouseDownPos      = null;   // screen { x, y }
let mouseMoved        = false;

let isMarquee         = false;
let marqueeStart      = null;   // screen { x, y }
let marqueeRect       = null;   // { x1, y1, x2, y2 } screen

let isRotating        = false;
let rotateGroupId     = null;
let rotateCenter      = null;   // screen { x, y }
let rotateStartAngle  = 0;
let rotateInitBase    = new Map(); // id → { x, y, rotation }

// ─── callbacks ────────────────────────────────────────────────────────────────
let onItemsChange   = () => {};   // called whenever store.items is mutated
let onSelectChange  = () => {};   // called when selection changes

// ─── exports ──────────────────────────────────────────────────────────────────

export function initCanvasV2(callbacks = {}) {
    onItemsChange  = callbacks.onItemsChange  || onItemsChange;
    onSelectChange = callbacks.onSelectChange || onSelectChange;

    wrapperEl  = document.getElementById('canvas-wrapper');
    viewportEl = document.getElementById('sp-viewport');
    roomEl     = document.getElementById('sp-room');
    overlayEl  = document.getElementById('sp-selection-overlay');
    marqueeEl  = document.getElementById('sp-marquee');
    previewEl  = document.getElementById('sp-placement-preview');

    if (!wrapperEl || !viewportEl || !roomEl) {
        console.error('[canvas-v2] required DOM elements not found');
        return;
    }

    bindCanvasEvents();
    bindZoomPanControls();
    fitToViewport();
    render();
}

// ─── coordinate helpers ───────────────────────────────────────────────────────

export function screenToWorld(sx, sy) {
    return {
        x: (sx - cameraX) / scale,
        y: (sy - cameraY) / scale,
    };
}

export function worldToScreen(wx, wy) {
    return {
        x: wx * scale + cameraX,
        y: wy * scale + cameraY,
    };
}

export function snapToGrid(v) {
    return Math.round(v / GRID_SIZE) * GRID_SIZE;
}

export function getScale()   { return scale; }
export function getCameraX() { return cameraX; }
export function getCameraY() { return cameraY; }

// ─── viewport fit ─────────────────────────────────────────────────────────────

export function fitToViewport() {
    if (!wrapperEl) return;
    const vw = wrapperEl.clientWidth;
    const vh = wrapperEl.clientHeight;
    const margin = 40;
    const sx = (vw - margin) / store.roomWidth;
    const sy = (vh - margin) / store.roomHeight;
    const next = Math.max(MIN_SCALE, Math.min(MAX_SCALE, Math.min(sx, sy)));
    scale   = next;
    cameraX = (vw - store.roomWidth  * scale) / 2;
    cameraY = (vh - store.roomHeight * scale) / 2;
    applyViewport();
}

function applyViewport() {
    if (!viewportEl) return;
    viewportEl.style.transform = `translate(${cameraX}px, ${cameraY}px)`;
    if (roomEl) {
        roomEl.style.width  = `${store.roomWidth  * scale}px`;
        roomEl.style.height = `${store.roomHeight * scale}px`;
    }
    updateZoomDisplay();
}

function updateZoomDisplay() {
    // Support both old #zoom-level and new #vn-zoom-pct
    const el1 = document.getElementById('zoom-level');
    const el2 = document.getElementById('vn-zoom-pct');
    const text = `${Math.round(scale)}%`;
    if (el1) el1.textContent = text;
    if (el2) el2.textContent = text;
}

// ─── render all furniture items ───────────────────────────────────────────────

export function render() {
    if (!roomEl) return;

    // Remove all existing item elements
    roomEl.querySelectorAll('.sp-item').forEach(el => el.remove());

    for (const item of store.items) {
        const el = createItemElement(item);
        if (el) roomEl.appendChild(el);
    }

    renderLabels();
    updateSelectionOverlay();
    updateCapacityBanner();
}

function createItemElement(item) {
    const isSelected   = store.selectedIds.includes(item.id);
    const isGroupSel   = store.selectedGroupId && item.group_id === store.selectedGroupId;
    const isMultiSel   = store.selectedGroupIds?.length > 0 &&
        (store.selectedGroupIds.includes(item.group_id) || store.selectedGroupIds.includes(item.id));
    const highlighted  = isSelected || isGroupSel || isMultiSel;

    const el = document.createElement('div');
    el.className = 'sp-item';
    el.dataset.id   = item.id;
    el.dataset.type = item.type;
    if (item.group_id) el.dataset.groupId = item.group_id;

    const px = item.x * scale;
    const py = item.y * scale;
    const pw = item.width  * scale;
    const ph = item.height * scale;

    el.style.cssText = `
        position: absolute;
        left: ${px}px;
        top: ${py}px;
        width: ${pw}px;
        height: ${ph}px;
        transform: rotate(${item.rotation || 0}deg);
        transform-origin: center center;
        pointer-events: auto;
        box-sizing: border-box;
    `;

    if (item.type === 'chair') {
        styleChair(el, item, highlighted);
    } else if (item.type === 'row') {
        // Row parent — invisible anchor, just for selection hit-test
        el.style.pointerEvents = 'none';
    } else if (item.type === 'table') {
        styleTable(el, item, highlighted);
    }

    if (item.type !== 'row') {
        bindItemMouseEvents(el, item);
    }

    return el;
}

function styleChair(el, item, highlighted) {
    const fill = colorHexForTicketTypeItem(item) || '#bae6fd'; // sky-200 default

    el.style.borderRadius = '50%';
    el.style.background   = fill;
    el.style.border       = highlighted
        ? '2px solid #2563eb'
        : '1.5px solid rgba(0,0,0,0.18)';
    el.style.boxSizing    = 'border-box';
    el.style.cursor       = store.readOnly ? 'default' : 'grab';
    el.style.transition   = 'border-color 0.15s, box-shadow 0.15s';
    if (highlighted) {
        el.style.boxShadow = '0 0 0 2px rgba(37,99,235,0.35)';
    }
}

function styleTable(el, item, highlighted) {
    const base = colorHexForTicketTypeItem(item);
    const fill = base ? `${base}33` : '#fef3c733'; // amber light

    const isCircle = Math.abs(item.width - item.height) < 0.01;
    el.style.borderRadius = isCircle ? '50%' : '8px';
    el.style.background   = fill;
    el.style.border       = highlighted ? '2px solid #2563eb' : '2px solid #92400e55';
    el.style.cursor       = store.readOnly ? 'default' : 'grab';
    el.style.boxSizing    = 'border-box';
    el.style.display      = 'flex';
    el.style.alignItems   = 'center';
    el.style.justifyContent = 'center';
    el.style.fontSize     = `${Math.max(10, Math.min(16, item.width * scale * 0.12))}px`;
    el.style.fontWeight   = '600';
    el.style.color        = '#78350f';
    el.style.userSelect   = 'none';

    if (item.table_label_visible !== false && item.table_label) {
        el.textContent = item.table_label;
    }
}

// ─── labels ───────────────────────────────────────────────────────────────────

function renderLabels() {
    if (!roomEl) return;
    roomEl.querySelectorAll('.sp-label').forEach(el => el.remove());

    // Group chairs by their parent row/table
    const chairsByGroup = new Map();
    for (const item of store.items) {
        if (item.type === 'chair' && item.group_id) {
            if (!chairsByGroup.has(item.group_id)) chairsByGroup.set(item.group_id, []);
            chairsByGroup.get(item.group_id).push(item);
        }
    }

    for (const item of store.items) {
        if (item.type !== 'row') continue;
        if (!item.row_label_enabled && item.row_label_enabled !== undefined) continue;

        const chairs = chairsByGroup.get(item.group_id) || [];
        if (chairs.length === 0) continue;

        // Sort chairs left-to-right in local space
        const rot = ((item.rotation || 0) * Math.PI) / 180;
        const cosR = Math.cos(-rot);
        const sinR = Math.sin(-rot);
        const cx = item.x + item.width / 2;
        const cy = item.y + item.height / 2;

        const sorted = [...chairs].sort((a, b) => {
            const ax = (a.x + a.width / 2) - cx;
            const ay = (a.y + a.height / 2) - cy;
            const bx = (b.x + b.width / 2) - cx;
            const by = (b.y + b.height / 2) - cy;
            return (ax * cosR - ay * sinR) - (bx * cosR - by * sinR);
        });

        const fmt       = item.row_label_format    || 'numbers';
        const startAt   = item.row_label_start_at  ?? 1;
        const direction = item.row_label_direction || 'ltr';
        const position  = item.row_label_position  || 'both';
        const labelText = item.row_label;

        // Compute row label string
        const rowLabel = labelText !== undefined && labelText !== null && labelText !== ''
            ? labelText
            : formatLabel(startAt, fmt);

        if (position === 'none') continue;

        const firstChair = direction === 'rtl' ? sorted[sorted.length - 1] : sorted[0];
        const lastChair  = direction === 'rtl' ? sorted[0] : sorted[sorted.length - 1];

        if (position === 'start' || position === 'both') {
            appendRowAxisLabel(rowLabel, firstChair, 'start', item.rotation || 0);
        }
        if ((position === 'end' || position === 'both') && sorted.length > 1) {
            appendRowAxisLabel(rowLabel, lastChair, 'end', item.rotation || 0);
        }

        // Seat labels
        if (item.seat_label_enabled) {
            const seatFmt  = item.seat_label_format    || 'numbers';
            const seatStart = item.seat_label_start_at ?? 1;
            const seatDir   = item.seat_label_dir      || 'ltr';
            const seatList  = seatDir === 'rtl' ? [...sorted].reverse() : sorted;
            seatList.forEach((chair, idx) => {
                appendSeatLabel(formatLabel(seatStart + idx, seatFmt), chair);
            });
        }
    }
}

function appendRowAxisLabel(text, chair, side, rotation) {
    if (!roomEl) return;
    const size = CHAIR_SIZE * scale;
    const px   = chair.x * scale - size * 0.2 + (side === 'start' ? -size * 0.8 : size * 1.0);
    const py   = chair.y * scale + size * 0.1;

    const el = document.createElement('div');
    el.className = 'sp-label sp-row-label';
    el.textContent = text;
    el.style.cssText = `
        position: absolute;
        left: ${px}px;
        top: ${py}px;
        font-size: ${Math.max(9, Math.min(13, size * 0.28))}px;
        font-weight: 700;
        color: #334155;
        pointer-events: none;
        user-select: none;
        white-space: nowrap;
        transform: rotate(${rotation}deg);
        transform-origin: left top;
    `;
    roomEl.appendChild(el);
}

function appendSeatLabel(text, chair) {
    if (!roomEl) return;
    const size = CHAIR_SIZE * scale;
    const el = document.createElement('div');
    el.className = 'sp-label sp-seat-label';
    el.textContent = text;
    el.style.cssText = `
        position: absolute;
        left: ${chair.x * scale}px;
        top: ${chair.y * scale}px;
        width: ${size}px;
        height: ${size}px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: ${Math.max(7, Math.min(11, size * 0.22))}px;
        font-weight: 600;
        color: #1e293b;
        pointer-events: none;
        user-select: none;
        transform: rotate(${chair.rotation || 0}deg);
        transform-origin: center center;
    `;
    roomEl.appendChild(el);
}

// ─── selection overlay (bounding box + rotation handle + extend handles) ──────

export function updateSelectionOverlay() {
    if (!overlayEl) return;
    overlayEl.innerHTML = '';

    // Multi-group selection: draw a bounding box for each group, no handles
    if (store.selectedGroupIds?.length > 0) {
        for (const gid of store.selectedGroupIds) {
            const chairs = store.items.filter(i => i.type === 'chair' && i.group_id === gid);
            if (chairs.length === 0) continue;
            drawGroupBox(chairs);
        }
        return;
    }

    const gid = store.selectedGroupId;
    if (!gid) return;

    // Find the row/table anchor
    const anchor = store.items.find(i => (i.group_id === gid || i.id === gid) && (i.type === 'row' || i.type === 'table'));
    if (!anchor) return;

    const chairs = store.items.filter(i => i.type === 'chair' && i.group_id === gid);
    if (chairs.length === 0) return;

    // Bounding box (screen coords)
    let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    for (const c of chairs) {
        const sx = c.x * scale + cameraX;
        const sy = c.y * scale + cameraY;
        const sw = c.width  * scale;
        const sh = c.height * scale;
        if (sx      < minX) minX = sx;
        if (sy      < minY) minY = sy;
        if (sx + sw > maxX) maxX = sx + sw;
        if (sy + sh > maxY) maxY = sy + sh;
    }

    const pad = 6;
    const bx = minX - pad;
    const by = minY - pad;
    const bw = maxX - minX + pad * 2;
    const bh = maxY - minY + pad * 2;

    // Bounding box div
    if (!store.readOnly) {
        const box = document.createElement('div');
        box.className = 'sp-selection-box';
        box.style.cssText = `
            position: absolute;
            left: ${bx}px; top: ${by}px;
            width: ${bw}px; height: ${bh}px;
            border: 1.5px dashed #3b82f6;
            border-radius: 6px;
            pointer-events: none;
        `;
        overlayEl.appendChild(box);

        // Rotation handle (top-centre)
        const rh = document.createElement('div');
        rh.className = 'sp-rotate-handle';
        rh.title = 'Drag to rotate';
        rh.dataset.groupId = gid;
        rh.style.cssText = `
            position: absolute;
            left: ${bx + bw / 2 - 8}px;
            top: ${by - 22}px;
            width: 16px; height: 16px;
            background: #2563eb;
            border: 2px solid #fff;
            border-radius: 50%;
            cursor: crosshair;
            pointer-events: auto;
            box-shadow: 0 2px 6px rgba(37,99,235,0.4);
        `;
        overlayEl.appendChild(rh);
        bindRotateHandle(rh, anchor, chairs);

        // Extend handles for rows (left / right)
        if (anchor.type === 'row') {
            addExtendHandle(overlayEl, 'left',  bx - 10, by + bh / 2 - 10, gid, anchor, chairs);
            addExtendHandle(overlayEl, 'right', bx + bw - 6, by + bh / 2 - 10, gid, anchor, chairs);
        }
    }
}

function drawGroupBox(chairs) {
    let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    for (const c of chairs) {
        const sx = c.x * scale + cameraX;
        const sy = c.y * scale + cameraY;
        const sw = c.width  * scale;
        const sh = c.height * scale;
        if (sx      < minX) minX = sx;
        if (sy      < minY) minY = sy;
        if (sx + sw > maxX) maxX = sx + sw;
        if (sy + sh > maxY) maxY = sy + sh;
    }
    const pad = 6;
    const box = document.createElement('div');
    box.style.cssText = `
        position: absolute;
        left: ${minX - pad}px; top: ${minY - pad}px;
        width: ${maxX - minX + pad * 2}px; height: ${maxY - minY + pad * 2}px;
        border: 1.5px dashed #3b82f6;
        border-radius: 6px;
        pointer-events: none;
    `;
    overlayEl.appendChild(box);
}

function addExtendHandle(parent, side, sx, sy, gid, anchor, chairs) {
    const btn = document.createElement('div');
    btn.className = `sp-extend-handle sp-extend-${side}`;
    btn.dataset.side    = side;
    btn.dataset.groupId = gid;
    btn.title = `Extend row (${side})`;
    btn.style.cssText = `
        position: absolute;
        left: ${sx}px; top: ${sy}px;
        width: 20px; height: 20px;
        background: #ffffff;
        border: 2px solid #2563eb;
        border-radius: 4px;
        cursor: ew-resize;
        pointer-events: auto;
        display: flex; align-items: center; justify-content: center;
        font-size: 12px; color: #2563eb; font-weight: 700;
        box-shadow: 0 2px 6px rgba(37,99,235,0.3);
    `;
    btn.textContent = side === 'left' ? '←' : '→';
    parent.appendChild(btn);
    bindExtendHandle(btn, side, anchor, chairs);
}

// ─── rotate handle drag ───────────────────────────────────────────────────────

function bindRotateHandle(handle, anchor, chairs) {
    handle.addEventListener('pointerdown', (e) => {
        if (store.readOnly) return;
        e.stopPropagation();
        e.preventDefault();
        handle.setPointerCapture(e.pointerId);

        isRotating       = true;
        rotateGroupId    = anchor.group_id || anchor.id;
        rotateCenter     = getGroupCenterScreen(chairs);
        rotateStartAngle = Math.atan2(
            e.clientY - rotateCenter.y,
            e.clientX - rotateCenter.x,
        );

        // Snapshot current positions + rotations
        rotateInitBase = new Map();
        for (const item of store.items) {
            if (item.group_id === rotateGroupId || item.id === rotateGroupId) {
                rotateInitBase.set(item.id, {
                    x: item.x, y: item.y,
                    rotation: item.rotation || 0,
                    cx: item.x + item.width / 2,
                    cy: item.y + item.height / 2,
                });
            }
        }

        const pivotW = (rotateCenter.x - cameraX) / scale;
        const pivotH = (rotateCenter.y - cameraY) / scale;

        const onMove = (me) => {
            const curAngle = Math.atan2(me.clientY - rotateCenter.y, me.clientX - rotateCenter.x);
            let delta = curAngle - rotateStartAngle;

            // Snap to 5° increments
            const snapDeg = 5;
            let deg = (delta * 180) / Math.PI;
            deg = Math.round(deg / snapDeg) * snapDeg;
            delta = (deg * Math.PI) / 180;

            for (const item of store.items) {
                const base = rotateInitBase.get(item.id);
                if (!base) continue;

                const relX = base.cx - pivotW;
                const relY = base.cy - pivotH;
                const cos  = Math.cos(delta);
                const sin  = Math.sin(delta);

                item.x        = pivotW + (relX * cos - relY * sin) - item.width / 2;
                item.y        = pivotH + (relX * sin + relY * cos) - item.height / 2;
                item.rotation = ((base.rotation + deg) % 360 + 360) % 360;
            }

            render();
            onItemsChange(store.items);
        };

        const onUp = () => {
            isRotating = false;
            handle.releasePointerCapture(e.pointerId);
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', onUp);
            onItemsChange(store.items);
        };

        document.addEventListener('pointermove', onMove);
        document.addEventListener('pointerup', onUp);
    });
}

function getGroupCenterScreen(chairs) {
    let sx = 0, sy = 0;
    for (const c of chairs) {
        sx += (c.x + c.width  / 2) * scale + cameraX;
        sy += (c.y + c.height / 2) * scale + cameraY;
    }
    return { x: sx / chairs.length, y: sy / chairs.length };
}

// ─── extend handle drag ───────────────────────────────────────────────────────

function bindExtendHandle(handle, side, anchor, chairs) {
    handle.addEventListener('pointerdown', (e) => {
        if (store.readOnly) return;
        e.stopPropagation();
        e.preventDefault();
        handle.setPointerCapture(e.pointerId);

        const startX = e.clientX;
        const gid    = anchor.group_id || anchor.id;

        const onMove = (me) => {
            const dx = me.clientX - startX;
            const sign = side === 'right' ? 1 : -1;
            const addCount = Math.max(0, Math.floor(Math.abs(dx) / (CHAIR_SIZE * scale) + 0.5)) * sign;
            if (addCount !== 0) {
                // Show preview count in handle
                handle.textContent = (side === 'left' ? '←' : '→') + Math.abs(addCount);
            }
        };

        const onUp = (me) => {
            const dx     = me.clientX - startX;
            const sign   = side === 'right' ? 1 : -1;
            const addCount = Math.floor((Math.abs(dx) / (CHAIR_SIZE * scale) + 0.4375)) * sign;

            handle.releasePointerCapture(e.pointerId);
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', onUp);

            if (addCount !== 0) {
                extendRow(gid, side, Math.abs(addCount), anchor, chairs);
            }

            handle.textContent = side === 'left' ? '←' : '→';
        };

        document.addEventListener('pointermove', onMove);
        document.addEventListener('pointerup', onUp);
    });
}

function extendRow(gid, side, count, anchor, chairs) {
    if (count <= 0) return;

    // Sort chairs left-to-right in local space
    const rot = ((anchor.rotation || 0) * Math.PI) / 180;
    const cosR = Math.cos(-rot);
    const sinR = Math.sin(-rot);
    const acx  = anchor.x + anchor.width  / 2;
    const acy  = anchor.y + anchor.height / 2;

    const sorted = [...chairs].sort((a, b) => {
        const ax = ((a.x + a.width/2) - acx) * cosR - ((a.y + a.height/2) - acy) * sinR;
        const bx = ((b.x + b.width/2) - acx) * cosR - ((b.y + b.height/2) - acy) * sinR;
        return ax - bx;
    });

    const refChair  = side === 'right' ? sorted[sorted.length - 1] : sorted[0];
    const spacing   = anchor.seat_spacing || CHAIR_SIZE;
    const dirAngle  = ((anchor.rotation || 0) * Math.PI) / 180;
    const dx        = Math.cos(dirAngle) * spacing;
    const dy        = Math.sin(dirAngle) * spacing;
    const sign      = side === 'right' ? 1 : -1;

    for (let i = 1; i <= count; i++) {
        const newChair = {
            id:       crypto.randomUUID(),
            type:     'chair',
            x:        refChair.x + sign * i * dx,
            y:        refChair.y + sign * i * dy,
            width:    CHAIR_SIZE,
            height:   CHAIR_SIZE,
            rotation: anchor.rotation || 0,
            group_id: gid,
        };
        store.items.push(newChair);
    }

    // Update anchor seat_count
    const anchorItem = store.items.find(i => i.id === anchor.id);
    if (anchorItem) anchorItem.seat_count = chairs.length + count;

    store.dirty = true;
    render();
    onItemsChange(store.items);
}

// ─── item mouse events (drag + select) ───────────────────────────────────────

function bindItemMouseEvents(el, item) {
    if (store.readOnly) return;

    el.addEventListener('mousedown', (e) => {
        if (e.button !== 0) return;
        e.stopPropagation();
        mouseDownPos = { x: e.clientX, y: e.clientY };
        mouseMoved   = false;

        // Determine the selection group
        const gid = item.group_id || item.id;
        if (store.placementMode) return;

        // Select (clears any multi-group selection)
        if (store.selectedGroupId !== gid || store.selectedGroupIds.length > 0) {
            store.selectedGroupId  = gid;
            store.selectedGroupIds = [];
            store.selectedIds = store.items
                .filter(i => i.group_id === gid || i.id === gid)
                .map(i => i.id);
            render();
            onSelectChange(gid);
        }

        // Prepare drag
        draggedGroupId     = gid;
        dragStartCursor    = screenToWorld(e.clientX, e.clientY);
        dragStartPositions = new Map();
        for (const i of store.items) {
            if (i.group_id === gid || i.id === gid) {
                dragStartPositions.set(i.id, { x: i.x, y: i.y });
            }
        }

        const onMove = (me) => {
            const dx = me.clientX - mouseDownPos.x;
            const dy = me.clientY - mouseDownPos.y;
            if (!mouseMoved && Math.hypot(dx, dy) < CLICK_TOL_PX) return;
            mouseMoved  = true;
            isDragging  = true;
            el.style.cursor = 'grabbing';

            const worldCur  = screenToWorld(me.clientX, me.clientY);
            const wdx = worldCur.x - dragStartCursor.x;
            const wdy = worldCur.y - dragStartCursor.y;

            for (const itm of store.items) {
                const base = dragStartPositions.get(itm.id);
                if (!base) continue;
                itm.x = snapToGrid(Math.max(0, Math.min(store.roomWidth  - itm.width,  base.x + wdx)));
                itm.y = snapToGrid(Math.max(0, Math.min(store.roomHeight - itm.height, base.y + wdy)));
            }

            render();
        };

        const onUp = () => {
            isDragging = false;
            el.style.cursor = 'grab';
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            if (mouseMoved) onItemsChange(store.items);
        };

        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });
}

// ─── canvas-level mouse events ────────────────────────────────────────────────

function bindCanvasEvents() {
    if (!wrapperEl) return;

    wrapperEl.addEventListener('mousedown', onCanvasMouseDown);
    wrapperEl.addEventListener('mousemove', onCanvasMouseMove);
    wrapperEl.addEventListener('mouseup',   onCanvasMouseUp);
    wrapperEl.addEventListener('wheel',     onCanvasWheel, { passive: false });
    wrapperEl.addEventListener('contextmenu', e => e.preventDefault());

    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('keyup',   onKeyUp);

    window.addEventListener('resize', () => {
        applyViewport();
        updateSelectionOverlay();
    });
}

function onCanvasMouseDown(e) {
    if (e.button === 1) { // middle-click pan
        e.preventDefault();
        startPan(e);
        return;
    }
    if (e.button !== 0) return;

    if (spaceDown) {
        startPan(e);
        return;
    }

    if (store.placementMode === 'marquee') {
        startMarquee(e);
        return;
    }

    // Click on empty canvas → deselect (single or multi)
    if (e.target === wrapperEl || e.target === viewportEl || e.target === roomEl) {
        if (!store.placementMode) {
            deselect();
        }
    }
}

function onCanvasMouseMove(e) {
    if (isPanning) {
        const dx = e.clientX - panLast.x;
        const dy = e.clientY - panLast.y;
        cameraX  += dx;
        cameraY  += dy;
        panLast   = { x: e.clientX, y: e.clientY };
        if (Math.hypot(e.clientX - panStart.x, e.clientY - panStart.y) > 2) panMoved = true;
        applyViewport();
        return;
    }

    if (isMarquee) {
        updateMarquee(e);
        return;
    }

    if (store.placementMode && store.placementMode !== 'marquee') {
        updatePlacementPreview(e);
    }
}

function onCanvasMouseUp(e) {
    if (isPanning) {
        endPan();
        return;
    }
    if (isMarquee) {
        endMarquee(e);
        return;
    }
}

function onCanvasWheel(e) {
    e.preventDefault();
    const rect   = wrapperEl.getBoundingClientRect();
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    const factor = e.deltaY < 0 ? 1.1 : 0.9;
    const newScale = Math.max(MIN_SCALE, Math.min(MAX_SCALE, scale * factor));

    cameraX = mouseX - (mouseX - cameraX) * (newScale / scale);
    cameraY = mouseY - (mouseY - cameraY) * (newScale / scale);
    scale   = newScale;

    applyViewport();
    updateSelectionOverlay();
    render();
}

function onKeyDown(e) {
    if (e.code === 'Space' && !e.target.matches('input, textarea, select')) {
        e.preventDefault();
        spaceDown = true;
        if (wrapperEl) wrapperEl.style.cursor = 'grab';
    }
    if ((e.key === 'Delete' || e.key === 'Backspace') && !e.target.matches('input, textarea, select')) {
        if (store.selectedGroupId && !store.readOnly) {
            deleteGroup(store.selectedGroupId);
        }
    }
    if (e.key === 'Escape') {
        store.placementMode = null;
        previewEl.innerHTML = '';
        document.dispatchEvent(new CustomEvent('sp:placement-mode-changed', { detail: null }));
    }
}

function onKeyUp(e) {
    if (e.code === 'Space') {
        spaceDown = false;
        if (wrapperEl) wrapperEl.style.cursor = '';
    }
}

// ─── pan helpers ─────────────────────────────────────────────────────────────

function startPan(e) {
    isPanning = true;
    panStart  = { x: e.clientX, y: e.clientY };
    panLast   = { x: e.clientX, y: e.clientY };
    panMoved  = false;
    if (wrapperEl) wrapperEl.style.cursor = 'grabbing';
}

function endPan() {
    isPanning = false;
    if (wrapperEl) wrapperEl.style.cursor = spaceDown ? 'grab' : '';
}

// ─── marquee select ───────────────────────────────────────────────────────────

function startMarquee(e) {
    isMarquee    = true;
    marqueeStart = { x: e.clientX, y: e.clientY };
    if (marqueeEl) {
        marqueeEl.style.display = 'block';
        marqueeEl.style.left    = `${e.clientX - wrapperEl.getBoundingClientRect().left}px`;
        marqueeEl.style.top     = `${e.clientY - wrapperEl.getBoundingClientRect().top}px`;
        marqueeEl.style.width   = '0';
        marqueeEl.style.height  = '0';
    }
}

function updateMarquee(e) {
    if (!marqueeEl || !marqueeStart) return;
    const rect = wrapperEl.getBoundingClientRect();
    const x1 = Math.min(marqueeStart.x, e.clientX) - rect.left;
    const y1 = Math.min(marqueeStart.y, e.clientY) - rect.top;
    const x2 = Math.max(marqueeStart.x, e.clientX) - rect.left;
    const y2 = Math.max(marqueeStart.y, e.clientY) - rect.top;
    marqueeEl.style.left   = `${x1}px`;
    marqueeEl.style.top    = `${y1}px`;
    marqueeEl.style.width  = `${x2 - x1}px`;
    marqueeEl.style.height = `${y2 - y1}px`;
    marqueeRect = { x1, y1, x2, y2 };
}

function endMarquee(e) {
    isMarquee = false;
    if (marqueeEl) marqueeEl.style.display = 'none';

    if (!marqueeRect) return;

    // Find all groups whose chairs fall within the marquee
    const rect   = wrapperEl.getBoundingClientRect();
    const mx1    = (marqueeRect.x1 + rect.left - cameraX) / scale;
    const my1    = (marqueeRect.y1 + rect.top  - cameraY) / scale;
    const mx2    = (marqueeRect.x2 + rect.left - cameraX) / scale;
    const my2    = (marqueeRect.y2 + rect.top  - cameraY) / scale;

    const hitGroups = new Set();
    for (const item of store.items) {
        if (item.type !== 'chair') continue;
        const cx = item.x + item.width  / 2;
        const cy = item.y + item.height / 2;
        if (cx >= mx1 && cx <= mx2 && cy >= my1 && cy <= my2) {
            if (item.group_id) hitGroups.add(item.group_id);
        }
    }

    if (hitGroups.size === 1) {
        // Single group — single-select
        store.selectedGroupId  = [...hitGroups][0];
        store.selectedGroupIds = [];
        store.selectedIds      = store.items
            .filter(i => i.group_id === store.selectedGroupId)
            .map(i => i.id);
        render();
        onSelectChange(store.selectedGroupId);
    } else if (hitGroups.size > 1) {
        // Multiple groups — multi-select
        const groupIds         = [...hitGroups];
        store.selectedGroupId  = null;
        store.selectedGroupIds = groupIds;
        store.selectedIds      = store.items
            .filter(i => groupIds.includes(i.group_id))
            .map(i => i.id);
        render();
        onSelectChange({ type: 'multi', groupIds });
    }

    marqueeRect = null;
}

// ─── placement preview ────────────────────────────────────────────────────────

function updatePlacementPreview(e) {
    if (!previewEl || !store.placementMode) return;
    const rect = wrapperEl.getBoundingClientRect();
    const wp   = screenToWorld(e.clientX - rect.left, e.clientY - rect.top);
    const wx   = snapToGrid(wp.x);
    const wy   = snapToGrid(wp.y);

    previewEl.innerHTML = '';

    if (store.placementMode === 'row' && store.activeTool?.type === 'row') {
        renderRowPreview(wx, wy, store.activeTool.seats || 5);
    } else if (store.placementMode === 'table') {
        renderTablePreview(wx, wy);
    }
}

function renderRowPreview(wx, wy, seatCount) {
    for (let i = 0; i < seatCount; i++) {
        const ghost = document.createElement('div');
        ghost.style.cssText = `
            position: absolute;
            left: ${(wx + i * CHAIR_SIZE) * scale + cameraX}px;
            top: ${wy * scale + cameraY}px;
            width: ${CHAIR_SIZE * scale}px;
            height: ${CHAIR_SIZE * scale}px;
            border-radius: 50%;
            background: rgba(59,130,246,0.3);
            border: 1.5px dashed #3b82f6;
            pointer-events: none;
        `;
        previewEl.appendChild(ghost);
    }
}

function renderTablePreview(wx, wy) {
    if (!store.activeTool) return;
    const tw = (store.activeTool.tableW || store.activeTool.tableDiameter || 4) * scale;
    const th = (store.activeTool.tableH || store.activeTool.tableDiameter || 4) * scale;
    const ghost = document.createElement('div');
    ghost.style.cssText = `
        position: absolute;
        left: ${wx * scale + cameraX}px;
        top: ${wy * scale + cameraY}px;
        width: ${tw}px;
        height: ${th}px;
        border-radius: ${store.activeTool.tableDiameter ? '50%' : '8px'};
        background: rgba(245,158,11,0.2);
        border: 1.5px dashed #f59e0b;
        pointer-events: none;
    `;
    previewEl.appendChild(ghost);
}

// ─── delete ───────────────────────────────────────────────────────────────────

export function deleteGroup(gid) {
    store.items            = store.items.filter(i => i.group_id !== gid && i.id !== gid);
    store.selectedGroupId  = null;
    store.selectedGroupIds = (store.selectedGroupIds || []).filter(id => id !== gid);
    store.selectedIds      = [];
    store.dirty            = true;
    render();
    // If still have multi-group selection, report it; otherwise deselect
    const remaining = store.selectedGroupIds;
    onSelectChange(remaining.length > 0 ? { type: 'multi', groupIds: remaining } : null);
    onItemsChange(store.items);
}

export function deselect() {
    store.selectedGroupId  = null;
    store.selectedGroupIds = [];
    store.selectedIds      = [];
    render();
    onSelectChange(null);
}

// ─── zoom/pan controls ────────────────────────────────────────────────────────

function bindZoomPanControls() {
    // Zoom buttons (viewport navigator + any legacy buttons)
    const zoomIn  = document.getElementById('zoom-in');
    const zoomOut = document.getElementById('zoom-out');
    if (zoomIn)  zoomIn.addEventListener('click',  (e) => { e.stopPropagation(); scale = Math.min(MAX_SCALE, scale + ZOOM_STEP); applyViewport(); render(); });
    if (zoomOut) zoomOut.addEventListener('click', (e) => { e.stopPropagation(); scale = Math.max(MIN_SCALE, scale - ZOOM_STEP); applyViewport(); render(); });

    const PAN_STEP = 60;
    const PAN_INTERVAL = 50;

    function bindPanBtn(id, dx, dy) {
        const btn = document.getElementById(id);
        if (!btn) return;
        let interval = null;
        const doPan = () => { cameraX += dx; cameraY += dy; applyViewport(); };
        btn.addEventListener('mousedown', (e) => {
            e.preventDefault(); e.stopPropagation();
            doPan();
            interval = setInterval(doPan, PAN_INTERVAL);
        });
        btn.addEventListener('mouseup',   () => { clearInterval(interval); interval = null; });
        btn.addEventListener('mouseleave',() => { clearInterval(interval); interval = null; });
    }

    bindPanBtn('vn-up',    0,       PAN_STEP);
    bindPanBtn('vn-down',  0,      -PAN_STEP);
    bindPanBtn('vn-left',  PAN_STEP, 0);
    bindPanBtn('vn-right',-PAN_STEP, 0);

    // Jog-dial center drag
    const jogCenter = document.getElementById('vn-center');
    if (jogCenter) {
        let jogOrigin = null;
        let jogAnim = null;
        let mousePos = { x: 0, y: 0 };

        jogCenter.addEventListener('mousedown', (e) => {
            e.preventDefault(); e.stopPropagation();
            const rect = jogCenter.getBoundingClientRect();
            jogOrigin = { x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 };
            mousePos  = { x: e.clientX, y: e.clientY };
            const run = () => {
                const dx = mousePos.x - jogOrigin.x;
                const dy = mousePos.y - jogOrigin.y;
                const dist = Math.sqrt(dx*dx + dy*dy);
                if (dist > 2) {
                    const f = dist * 0.15;
                    cameraX += (dx / dist) * f;
                    cameraY += (dy / dist) * f;
                    applyViewport();
                }
                jogAnim = requestAnimationFrame(run);
            };
            jogAnim = requestAnimationFrame(run);
        });

        document.addEventListener('mousemove', (e) => {
            if (jogOrigin) mousePos = { x: e.clientX, y: e.clientY };
        });

        document.addEventListener('mouseup', () => {
            if (jogAnim) { cancelAnimationFrame(jogAnim); jogAnim = null; }
            jogOrigin = null;
        });
    }

    // Legacy pan buttons (if any remain)
    document.querySelector('.pan-up')?.addEventListener('click',    () => { cameraY += PAN_STEP; applyViewport(); });
    document.querySelector('.pan-down')?.addEventListener('click',  () => { cameraY -= PAN_STEP; applyViewport(); });
    document.querySelector('.pan-left')?.addEventListener('click',  () => { cameraX += PAN_STEP; applyViewport(); });
    document.querySelector('.pan-right')?.addEventListener('click', () => { cameraX -= PAN_STEP; applyViewport(); });
    document.querySelector('.pan-center')?.addEventListener('click', fitToViewport);
}

// ─── capacity banner ──────────────────────────────────────────────────────────

function updateCapacityBanner() {
    const banner = document.getElementById('seat-capacity-banner');
    const text   = document.getElementById('seat-capacity-banner-text');
    if (!banner || !text) return;

    const chairCount = store.items.filter(i => i.type === 'chair').length;
    const cap        = store.eventCapacity;

    if (cap == null || cap < 1) {
        text.textContent =
            chairCount < 1
                ? 'Add seats to the map. Capacity is set from seat count when you publish.'
                : `${chairCount} seat(s) on the map — overall capacity updates to this count when you publish.`;
        text.style.color = chairCount >= 1 ? '#166534' : '#92400e';
        return;
    }

    text.textContent = `${chairCount} / ${cap} seats placed (capacity updates on publish if different)`;
    text.style.color = '#166534';
}
