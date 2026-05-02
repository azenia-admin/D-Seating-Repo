import Konva from 'konva';
import { applyPlannerLayout } from '../seat-planner/layout-snapshot.js';
import { buildKonvaChildrenFromReactFurniture } from '../seat-planner-react/react-furniture-konva-bridge';
import { store } from '../seat-planner/store.js';
import { FOOT_TO_PX, ZOOM_MAX, ZOOM_MIN, ZOOM_STEP } from '../seat-planner/constants.js';
import { showToast } from '../toast.js';

// ── Selection state ──────────────────────────────────────────────────────────
const selectedSeatIds  = new Set();   // venue_seat UUIDs
const selectedSeatsMap = new Map();   // id → seat data object
const maxPerOrder      = {};          // ticketTypeId → max|null
const selectedCounts   = {};          // ticketTypeId → count
const circleNodes      = new Map();   // id → Konva.Circle (for deselect refresh)
const seatRowLabelBySeatId = new Map(); // id → row label like "E"
const seatSectionLabelBySeatId = new Map(); // id → section label like "VIP"
const seatGroupLabelMetaByGroupKey = new Map(); // group key -> { label, x, y }
const configuredSeatLabelBySeatId = new Map(); // seat id -> configured seat label (e.g. A, B, C)

// GA selection state (ticketTypeId → qty)
const gaQuantities = {};
window.__seatMapTicketTypes = [];

/** Last seat hovered (so tooltip text can refresh after click without moving the mouse). */
let lastTooltipSeatKey = '';
let lastTooltipClient  = { x: 0, y: 0 };

/** Konva often fires both `tap` and `click` for one gesture (touch laptops, hybrid browsers). */
const SEAT_TOGGLE_DEBOUNCE_MS = 140;
const lastSeatToggleAt        = new Map();

/** Prevents duplicate POST / hold requests (stacked error toasts, race conditions). */
let checkoutHoldInFlight = false;

// ── Price helpers ────────────────────────────────────────────────────────────
function formatPrice(cents) {
    if (cents === null || cents === undefined) return 'TBD';
    if (cents === 0) return 'Free';
    return '$' + (cents / 100).toFixed(2);
}

function seatRefGroupKey(seat) {
    const ref = String(seat?.seat_ref ?? '').trim();
    if (!ref) return '';
    const m = /^(.*)-(\d+)$/.exec(ref);
    return m ? String(m[1] ?? '').trim() : ref;
}

/**
 * Match applyPlannerLayout: row-axis-label nodes exist on synthesized children from reactFurniture,
 * not necessarily on raw payload.layout.children.
 */
function layoutChildrenForRowLabels(layout) {
    if (!layout || typeof layout !== 'object') return [];
    if (Array.isArray(layout.reactFurniture) && layout.reactFurniture.length > 0) {
        const rw = Number(layout.roomWidth);
        const rh = Number(layout.roomHeight);
        return buildKonvaChildrenFromReactFurniture(
            layout.reactFurniture,
            Number.isFinite(rw) && rw >= 10 ? rw : 90,
            Number.isFinite(rh) && rh >= 10 ? rh : 90,
        );
    }
    return Array.isArray(layout.children) ? layout.children : [];
}

function extractSeatLabelText(node) {
    if (!node || typeof node !== 'object') return '';
    const children = Array.isArray(node.children) ? node.children : [];
    for (const child of children) {
        if (!child || typeof child !== 'object') continue;
        const attrs = child.attrs || {};
        const nm = attrs.name ?? child.name ?? '';
        if (nm !== 'seat-label') continue;
        const text = String(attrs.text ?? '').trim();
        if (text) return text;
    }
    return '';
}

function buildSeatLabelTextByRef(layout) {
    const out = new Map();
    const groups = layoutChildrenForRowLabels(layout);
    for (const group of groups) {
        if (!group || typeof group !== 'object') continue;
        const attrs = group.attrs || {};
        const objectType = attrs.objectType;
        const groupId = String(attrs.id ?? '').trim();
        if (!groupId) continue;

        const groupChildren = Array.isArray(group.children) ? group.children : [];
        if (objectType === 'row') {
            const seatUnits = groupChildren.filter((child) => {
                if (!child || typeof child !== 'object') return false;
                const childAttrs = child.attrs || {};
                const nm = childAttrs.name ?? child.name ?? '';
                return nm === 'seat-unit';
            });
            seatUnits.forEach((seatUnit, position) => {
                const text = extractSeatLabelText(seatUnit);
                if (!text) return;
                out.set(`${groupId}-${position}`, text);
            });
            continue;
        }

        if (objectType === 'table') {
            let chairNodes = groupChildren;
            const chairsGroup = groupChildren.find((child) => {
                if (!child || typeof child !== 'object') return false;
                const childAttrs = child.attrs || {};
                const nm = childAttrs.name ?? child.name ?? '';
                return nm === 'table-chairs';
            });
            if (chairsGroup && Array.isArray(chairsGroup.children)) {
                chairNodes = chairsGroup.children;
            }
            chairNodes.forEach((chairNode, position) => {
                const text = extractSeatLabelText(chairNode);
                if (!text) return;
                out.set(`${groupId}-${position}`, text);
            });
        }
    }
    return out;
}

function extractRowNameByGroupId(layout) {
    const out = new Map();
    const groups = layoutChildrenForRowLabels(layout);
    for (const group of groups) {
        if (!group || typeof group !== 'object') continue;
        const attrs = group.attrs || {};
        if (attrs.objectType !== 'row') continue;
        const gid = String(attrs.id ?? '').trim();
        if (!gid) continue;
        const children = Array.isArray(group.children) ? group.children : [];
        for (const node of children) {
            if (!node || typeof node !== 'object') continue;
            const nodeAttrs = node.attrs || {};
            const nm = nodeAttrs.name ?? node.name ?? '';
            if (nm !== 'row-axis-label') continue;
            const text = String(nodeAttrs.text ?? '').trim();
            if (text) {
                out.set(gid, text);
            }
            break;
        }
    }
    return out;
}

function extractSectionNameByGroupId(layout) {
    const out = new Map();
    if (!layout || typeof layout !== 'object') return out;

    if (Array.isArray(layout.reactFurniture)) {
        for (const item of layout.reactFurniture) {
            if (!item || typeof item !== 'object') continue;
            const type = item.type;
            if (type !== 'row' && type !== 'table') continue;
            const id = String(item.id ?? '').trim();
            if (!id) continue;
            const raw = item.section_label ?? item.sectionLabel;
            const label = String(raw ?? '').trim();
            if (label) out.set(id, label);
        }
        return out;
    }

    const groups = Array.isArray(layout.children) ? layout.children : [];
    for (const group of groups) {
        if (!group || typeof group !== 'object') continue;
        const attrs = group.attrs || {};
        const objectType = attrs.objectType;
        if (objectType !== 'row' && objectType !== 'table') continue;
        const gid = String(attrs.id ?? '').trim();
        if (!gid) continue;
        const raw = attrs.section_label ?? attrs.sectionLabel;
        const label = String(raw ?? '').trim();
        if (label) out.set(gid, label);
    }
    return out;
}

function buildSeatRowLabelMap(seats, layout) {
    seatRowLabelBySeatId.clear();
    seatSectionLabelBySeatId.clear();
    seatGroupLabelMetaByGroupKey.clear();
    if (!Array.isArray(seats) || seats.length === 0) return;
    const rowNameByGroupId = extractRowNameByGroupId(layout);
    const sectionNameByGroupId = extractSectionNameByGroupId(layout);

    const groups = new Map(); // key -> { sumX, sumY, count, seatIds[] }
    for (const s of seats) {
        const key = seatRefGroupKey(s);
        if (!key) continue;
        const x = Number(s?.x_pos);
        const y = Number(s?.y_pos);
        const id = seatKey(s?.id);
        if (!id || !Number.isFinite(x) || !Number.isFinite(y)) continue;
        const g = groups.get(key) || { sumX: 0, sumY: 0, count: 0, seatIds: [] };
        g.sumX += x;
        g.sumY += y;
        g.count += 1;
        g.seatIds.push(id);
        groups.set(key, g);
    }

    const sorted = [...groups.entries()].sort((a, b) => {
        const ga = a[1];
        const gb = b[1];
        const ay = ga.sumY / Math.max(1, ga.count);
        const by = gb.sumY / Math.max(1, gb.count);
        if (Math.abs(ay - by) > 0.5) return ay - by;
        const ax = ga.sumX / Math.max(1, ga.count);
        const bx = gb.sumX / Math.max(1, gb.count);
        return ax - bx;
    });

    sorted.forEach(([groupKey, g], i) => {
        const sectionLabel = sectionNameByGroupId.get(groupKey) || '';
        const explicitRowLabel = rowNameByGroupId.get(groupKey) || '';
        const rowLabel = explicitRowLabel || (sectionLabel ? '' : `Row ${i + 1}`);
        const displayLabel = sectionLabel || rowLabel;
        const avgX = g.sumX / Math.max(1, g.count);
        const avgY = g.sumY / Math.max(1, g.count);
        seatGroupLabelMetaByGroupKey.set(groupKey, {
            label: displayLabel,
            x: avgX,
            y: avgY,
        });
        g.seatIds.forEach((id) => {
            if (rowLabel) {
                seatRowLabelBySeatId.set(id, rowLabel);
            }
            if (sectionLabel) {
                seatSectionLabelBySeatId.set(id, sectionLabel);
            }
        });
    });
}

/** Buyer-facing title from API `label`; never show raw `seat_ref` (e.g. obj-2-0). */
function seatDisplayName(seat) {
    const rowLabel = seatRowLabelBySeatId.get(seatKey(seat?.id));
    const sectionLabel = seatSectionLabelBySeatId.get(seatKey(seat?.id));
    const sectionLooksLikeRow = typeof sectionLabel === 'string' && /^row\s+\d+$/i.test(sectionLabel.trim());
    const rowLooksOrdinal = typeof rowLabel === 'string' && /^([a-z]+|\d+)$/i.test(rowLabel.trim());
    const effectiveRowLabel = sectionLooksLikeRow && rowLooksOrdinal ? '' : rowLabel;
    const areaPrefix = [sectionLabel, effectiveRowLabel].filter(Boolean).join(' · ');
    const seatRef = String(seat?.seat_ref ?? '').trim();
    const seatRefMatch = /-(\d+)$/.exec(seatRef);
    const seatNumberFromRef = seatRefMatch && seatRefMatch[1] !== undefined
        ? String((Number(seatRefMatch[1]) || 0) + 1)
        : '';
    const configured = configuredSeatLabelBySeatId.get(seatKey(seat?.id));
    const l = (typeof configured === 'string' && configured.trim() !== '')
        ? configured.trim()
        : seat?.label;
    if (typeof l === 'string' && l.trim() !== '') {
        const clean = l.trim();
        const compactClean = clean.replace(/\s+/g, ' ');
        const noisyNumericPrefix = /^(?:\d+\.\s*){2,}(?:Seat\s+)?\d+$/i.test(compactClean);
        if (noisyNumericPrefix && areaPrefix && seatNumberFromRef) {
            return `${areaPrefix}. Seat ${seatNumberFromRef}`;
        }

        if (areaPrefix && seatNumberFromRef) {
            // Prefer deterministic "Area. Seat N" to avoid duplicated fragments like "2. 2. Seat 6".
            return `${areaPrefix}. Seat ${seatNumberFromRef}`;
        }

        // Normalize historical "A · 8" snapshots to compact "A.8" when they represent alpha rows.
        if (clean.includes('·')) {
            const parts = clean.split('·').map((p) => String(p).trim()).filter(Boolean);
            if (parts.length >= 2) {
                const area = parts[0];
                const seatPart = parts.slice(1).join(' ');
                const m = /^Seat\s+(\d+)$/i.exec(seatPart) || /^(\d+)$/.exec(seatPart);
                if (/^[A-Z]+$/.test(area) && m && m[1]) {
                    return `${area}.${m[1]}`;
                }
            }
            if (!areaPrefix) return clean;
            const lowArea = areaPrefix.toLowerCase();
            if (clean.toLowerCase().startsWith(lowArea)) return clean;
            return `${areaPrefix}. ${clean}`;
        }

        // Convert compact labels like "D" or "14" into explicit "Seat D"/"Seat 14" when area is known.
        if (areaPrefix) {
            const isCompactSeatToken = /^[A-Za-z0-9]+$/.test(clean);
            const explicitSeatWord = /^seat\s+/i.test(clean);
            if (isCompactSeatToken && !explicitSeatWord) {
                return `${areaPrefix}. Seat ${clean}`;
            }
        }

        // If seat.label is already a composed label ("A.8", "Row 1. Seat 1", etc.), keep it.
        if (!areaPrefix) return clean;
        const lowArea = areaPrefix.toLowerCase();
        if (clean.toLowerCase().startsWith(lowArea)) return clean;
        return `${areaPrefix}. ${clean}`;
    }
    if (areaPrefix) {
        if (seatNumberFromRef) {
            return `${areaPrefix}. Seat ${seatNumberFromRef}`;
        }
        return `${areaPrefix}. Seat`;
    }
    return String(seat?.seat_ref ?? 'Seat');
}

// ── Seat colour ──────────────────────────────────────────────────────────────
function seatFillColor(seat) {
    switch (seat.status) {
        case 'sold':         return '#b91c1c';
        case 'held_online':
        case 'held_offline': return '#c2410c';
        case 'blocked':      return '#64748b';
        case 'sales_closed': return '#a16207';
        default:             return seat.display_fill || seat.category_color || '#15803d';
    }
}

function isSelectable(seat) {
    const orgTt = window.__seatMapOrganizerPickerTicketTypeId;
    if (window.__seatMapOrganizerSeatBlockMode) {
        return seat.status === 'available' || seat.status === 'blocked';
    }
    if (orgTt) {
        return seat.status === 'available' && String(seat.ticket_type_id ?? '') === String(orgTt);
    }
    return seat.status === 'available';
}

/** Buyer-facing status line (legend removed — shown in hover tooltip). */
function seatStatusLabel(seat) {
    const key = seatKey(seat.id);
    if (selectedSeatIds.has(key)) {
        return 'Selected';
    }
    switch (seat.status) {
        case 'available':
            return 'Available';
        case 'sold':
            return 'Sold';
        case 'held_online':
        case 'held_offline':
            return 'Reserved / Held';
        case 'blocked':
            return 'Blocked';
        case 'sales_closed':
            return seat.sales_note || 'Not on sale';
        default:
            return 'Unavailable';
    }
}

// ── Hover tooltip (name, category, price, status) ────────────────────────────
const tooltipEl = document.getElementById('seat-tooltip');

function showSeatTooltip(seat, clientX, clientY) {
    if (!tooltipEl) return;
    const lines = [
        `<strong>${seatDisplayName(seat)}</strong>`,
        seat.category_name ? seat.category_name : null,
        seat.price_cents !== null && seat.price_cents !== undefined
            ? formatPrice(seat.price_cents)
            : null,
        `<span class="text-app-muted">${seatStatusLabel(seat)}</span>`,
    ].filter(Boolean);
    tooltipEl.innerHTML = lines.join('<br>');
    tooltipEl.style.left = `${clientX}px`;
    tooltipEl.style.top = `${clientY}px`;
    tooltipEl.classList.remove('hidden');
}

function hideSeatTooltip() {
    tooltipEl?.classList.add('hidden');
}

function refreshSeatTooltipIfHovered(seat) {
    if (!seat || lastTooltipSeatKey !== seatKey(seat.id)) return;
    showSeatTooltip(seat, lastTooltipClient.x, lastTooltipClient.y);
}

// ── Selection panel ──────────────────────────────────────────────────────────
function updateSelectionPanel() {
    const list        = document.getElementById('selected-seats-list');
    const emptyMsg    = document.getElementById('panel-empty-msg');
    const totalPanel  = document.getElementById('panel-total');
    const totalEl     = document.getElementById('total-price');
    const checkoutBtn = document.getElementById('btn-checkout');
    if (!list || !emptyMsg || !totalPanel || !totalEl || !checkoutBtn) return;

    list.innerHTML = '';

    let totalCents = 0;
    selectedSeatsMap.forEach((seat) => {
        totalCents += seat.price_cents ?? 0;

        const li = document.createElement('li');
        li.className = 'flex items-center justify-between py-2 text-sm';

        const left = document.createElement('div');
        left.innerHTML = `
            <p class="font-medium text-app-ink">${seatDisplayName(seat)}</p>
            ${seat.category_name ? `<p class="text-xs text-app-muted">${seat.category_name}</p>` : ''}
        `;

        const right = document.createElement('div');
        right.className = 'flex items-center gap-2';
        right.innerHTML = `<span class="tabular-nums text-app-ink">${formatPrice(seat.price_cents)}</span>`;

        const removeBtn = document.createElement('button');
        removeBtn.className = 'text-app-muted transition-colors hover:text-[var(--color-danger-text)]';
        removeBtn.innerHTML = `<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>`;
        removeBtn.title = 'Remove';
        removeBtn.addEventListener('click', () => {
            const circle = circleNodes.get(seatKey(seat.id));
            if (circle) {
                deselectSeat(seat, circle);
            }
        });
        right.appendChild(removeBtn);

        li.appendChild(left);
        li.appendChild(right);
        list.appendChild(li);
    });

    // GA summary rows (grouped)
    const byId = new Map((window.__seatMapTicketTypes ?? []).map((t) => [String(t.id), t]));
    Object.entries(gaQuantities).forEach(([id, qty]) => {
        const q = Math.max(0, Math.floor(Number(qty || 0)));
        if (!q) return;
        const tt = byId.get(String(id));
        if (!tt) return;

        totalCents += (tt.price_cents ?? 0) * q;

        const li = document.createElement('li');
        li.className = 'flex items-center justify-between py-2 text-sm';

        const left = document.createElement('div');
        left.innerHTML = `
            <p class="font-medium text-app-ink">General admission × ${q}</p>
            <p class="text-xs text-app-muted">${tt.name}</p>
        `;

        const right = document.createElement('div');
        right.className = 'flex items-center gap-2';
        right.innerHTML = `<span class="tabular-nums text-app-ink">${formatPrice((tt.price_cents ?? 0) * q)}</span>`;

        const removeBtn = document.createElement('button');
        removeBtn.className = 'text-app-muted transition-colors hover:text-[var(--color-danger-text)]';
        removeBtn.innerHTML = `<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>`;
        removeBtn.title = 'Remove one';
        removeBtn.addEventListener('click', () => decrementGa(id));
        right.appendChild(removeBtn);

        li.appendChild(left);
        li.appendChild(right);
        list.appendChild(li);
    });

    const hasSelection = selectedSeatIds.size > 0 || Object.values(gaQuantities).some((v) => Number(v || 0) > 0);

    const rootApp = document.getElementById('seat-map-viewer-app');
    const manualCap = Number.parseInt(String(rootApp?.dataset.manualSeatCap || '0'), 10);
    const hasGa = Object.values(gaQuantities).some((v) => Number(v || 0) > 0);

    emptyMsg.classList.toggle('hidden', hasSelection);
    list.classList.toggle('hidden', !hasSelection);

    if (rootApp?.dataset.hidePricingPanel === '1') {
        totalPanel.classList.add('hidden');
    } else {
        totalPanel.classList.toggle('hidden', !hasSelection);
    }

    if (manualCap > 0) {
        checkoutBtn.disabled = selectedSeatIds.size !== manualCap || hasGa;
    } else {
        checkoutBtn.disabled = !hasSelection;
    }

    if (rootApp?.dataset.hidePricingPanel !== '1') {
        totalEl.textContent = formatPrice(totalCents);
    }
}

function calcGaTotalCents() {
    const byId = new Map((window.__seatMapTicketTypes ?? []).map((t) => [String(t.id), t]));
    let cents = 0;
    Object.entries(gaQuantities).forEach(([id, qty]) => {
        const q = Number(qty || 0);
        if (!q || q <= 0) return;
        const tt = byId.get(String(id));
        cents += (tt?.price_cents ?? 0) * q;
    });
    return cents;
}

function renderGaTicketSelectors(payload) {
    const panel = document.getElementById('ga-ticket-panel');
    const list = document.getElementById('ga-ticket-list');
    if (!panel || !list) return;

    const all = payload?.ticket_types ?? [];
    window.__seatMapTicketTypes = all;
    const types = all.filter((t) => !t.seat_enabled);

    if (!types.length) {
        panel.classList.add('hidden');
        return;
    }

    panel.classList.remove('hidden');
    list.innerHTML = '';

    types.forEach((t) => {
        const id = String(t.id);
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-3 rounded-xl border border-app-border bg-white px-4 py-3';

        const left = document.createElement('div');
        left.className = 'min-w-0';
        left.innerHTML = `<div class="text-sm font-semibold text-app-ink">${t.name}</div>
<div class="text-xs text-app-muted">${formatPrice(t.price_cents)}</div>`;

        const right = document.createElement('div');
        right.className = 'flex items-center gap-2';

        const input = document.createElement('input');
        input.type = 'number';
        input.min = '0';
        input.max = String(t.max_per_order ?? 20);
        input.value = String(gaQuantities[id] ?? 0);
        input.setAttribute('data-tt-id', id);
        input.className = 'public-flow-input';
        input.style.maxWidth = '92px';
        input.addEventListener('input', () => {
            const v = Math.max(0, Math.floor(Number(input.value || 0)));
            gaQuantities[id] = v;
            updateSelectionPanel();
        });

        right.appendChild(input);
        row.appendChild(left);
        row.appendChild(right);
        list.appendChild(row);
    });
}

// ── Seat selection / deselection ─────────────────────────────────────────────
function deselectSeat(seat, circle) {
    const key = seatKey(seat.id);
    selectedSeatIds.delete(key);
    selectedSeatsMap.delete(key);
    const ttId = seat.ticket_type_id;
    if (ttId && selectedCounts[ttId]) {
        selectedCounts[ttId] = Math.max(0, (selectedCounts[ttId] ?? 1) - 1);
    }
    circle.stroke(null);
    circle.strokeWidth(0);
    circle.fill(seatFillColor(seat));
    circle.getLayer()?.batchDraw();
    updateSelectionPanel();
    refreshSeatTooltipIfHovered(seat);
}

function decrementGa(id) {
    const key = String(id);
    const curr = Number(gaQuantities[key] || 0);
    gaQuantities[key] = Math.max(0, curr - 1);
    updateSelectionPanel();
    // Refresh GA inputs to reflect the updated count
    const input = document.querySelector(`#ga-ticket-list input[data-tt-id="${CSS.escape(key)}"]`);
    if (input) {
        input.value = String(gaQuantities[key] || 0);
    }
}

function toggleSeatSelection(seat, circle) {
    if (window.__seatMapOrganizerSeatBlockMode) {
        toggleSeatBlockedStatus(seat, circle);
        return;
    }
    const key = seatKey(seat.id);
    if (selectedSeatIds.has(key)) {
        deselectSeat(seat, circle);
        return;
    }

    // Check max_per_order limit
    const ttId   = seat.ticket_type_id;
    const max    = ttId ? (maxPerOrder[ttId] ?? Infinity) : Infinity;
    const current = ttId ? (selectedCounts[ttId] ?? 0) : 0;
    if (current >= max) {
        showToast(`Maximum ${max} seat(s) of this type allowed.`, 'warning');
        return;
    }

    // Select
    selectedSeatIds.add(key);
    selectedSeatsMap.set(key, seat);
    if (ttId) {
        selectedCounts[ttId] = (selectedCounts[ttId] ?? 0) + 1;
    }

    circle.fill('#3b82f6');
    circle.stroke('#1d4ed8');
    circle.strokeWidth(2);
    circle.getLayer()?.batchDraw();
    updateSelectionPanel();
    refreshSeatTooltipIfHovered(seat);
}

function seatKey(id) {
    return id == null ? '' : String(id);
}

async function toggleSeatBlockedStatus(seat, circle) {
    if (!seat || !circle) return;
    const current = String(seat.status || '');
    if (current !== 'available' && current !== 'blocked') {
        showToast('This seat cannot be changed.', 'warning');
        return;
    }

    const rootApp = document.getElementById('seat-map-viewer-app');
    const toggleUrl = String(rootApp?.dataset.organizerSeatBlockToggleUrl || '').trim();
    if (!toggleUrl) {
        showToast('Seat blocking endpoint is missing.', 'error');
        return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    try {
        const res = await fetch(toggleUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
            },
            body: JSON.stringify({ seat_id: seat.id }),
        });
        const payload = await res.json().catch(() => ({}));
        if (!res.ok || payload?.ok !== true) {
            const msg = payload?.message || 'Unable to update seat.';
            showToast(msg, 'error');
            return;
        }

        const nextStatus = String(payload?.status || '');
        seat.status = nextStatus;

        const fresh = { ...(circle.getAttr('seatData') || {}), ...seat, status: nextStatus };
        circle.setAttr('seatData', fresh);
        circle.fill(seatFillColor(fresh));
        circle.stroke(null);
        circle.strokeWidth(0);
        circle.getLayer()?.batchDraw();
        refreshSeatTooltipIfHovered(fresh);

        showToast(nextStatus === 'blocked' ? 'Seat blocked.' : 'Seat unblocked.', 'success');
    } catch (_) {
        showToast('Network error while updating seat.', 'error');
    }
}

function toggleSeatSelectionDebounced(seat, circle) {
    const key = seatKey(seat.id);
    const now = performance.now();
    const prev = lastSeatToggleAt.get(key);
    if (prev !== undefined && now - prev < SEAT_TOGGLE_DEBOUNCE_MS) {
        return;
    }
    lastSeatToggleAt.set(key, now);
    toggleSeatSelection(seat, circle);
}

// ── Refresh seat statuses after a 422 race-condition response ─────────────────
async function refreshSeatStatuses(dataUrl) {
    try {
        const res = await fetch(dataUrl, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const payload = await res.json();
        const freshSeats = payload?.seats ?? [];

        for (const s of freshSeats) {
            const circle = circleNodes.get(seatKey(s.id));
            if (!circle) continue;

            // If a seat we selected is no longer available, force-deselect it
            if (selectedSeatIds.has(seatKey(s.id)) && s.status !== 'available') {
                const cachedSeat = selectedSeatsMap.get(seatKey(s.id));
                if (cachedSeat) {
                    // Update status for colour
                    cachedSeat.status = s.status;
                    deselectSeat(cachedSeat, circle);
                }
            }

            // Update circle fill based on fresh status (merge API row so display_fill stays in sync)
            if (!selectedSeatIds.has(seatKey(s.id))) {
                const prev  = circle.getAttr('seatData') || {};
                const fresh = { ...prev, ...s, status: s.status };
                circle.fill(seatFillColor(fresh));
                circle.stroke(null);
                circle.strokeWidth(0);
                circle.setAttr('seatData', fresh);
            }
        }
        store.mainLayer?.batchDraw();
    } catch (_) {
        // Silently ignore
    }
}

/** Layer-space radius for buyer map dots (larger than planner for visibility). */
const VIEWER_SEAT_RADIUS = 10;

function clientToMainLayerLocal(stage, mainLayer, clientX, clientY) {
    const rect = stage.container().getBoundingClientRect();
    const x    = clientX - rect.left;
    const y    = clientY - rect.top;
    return mainLayer.getAbsoluteTransform().copy().invert().point({ x, y });
}

/** Pick radius in layer space: scales with zoom but capped so one click cannot “reach” far across the map. */
function seatPickRadiusLayer(mainLayer) {
    const scale = Math.max(1e-6, Math.abs(mainLayer.scaleX()));
    const fromZoom = 36 / scale;
    return Math.min(Math.max(VIEWER_SEAT_RADIUS + 10, fromZoom), 80);
}

/** When distances tie (or nearly tie), prefer left/top seat so row index 0 wins over overlapping pick disks. */
function compareSeatPickOrder(a, b) {
    const ax = Number(a.x_pos);
    const ay = Number(a.y_pos);
    const bx = Number(b.x_pos);
    const by = Number(b.y_pos);
    if (Number.isFinite(ax) && Number.isFinite(bx) && ax !== bx) {
        return ax - bx;
    }
    if (Number.isFinite(ay) && Number.isFinite(by) && ay !== by) {
        return ay - by;
    }
    return String(a.seat_ref ?? '').localeCompare(String(b.seat_ref ?? ''));
}

function isBetterSeatPick(d2, s, bestD2, bestSeat) {
    if (d2 < bestD2 - 1e-8) {
        return true;
    }
    if (Math.abs(d2 - bestD2) > 1e-8 || !bestSeat) {
        return false;
    }
    return compareSeatPickOrder(s, bestSeat) < 0;
}

/**
 * Closest seat center within pick radius (nearest-neighbor).
 * Uses all `.seat-dot` nodes on the layer (not only circleNodes) so none are skipped.
 */
function findClosestSeatAtLayerPoint(mainLayer, pt) {
    const pickR  = seatPickRadiusLayer(mainLayer);
    const pickR2 = pickR * pickR;
    let best       = null;
    let bestD2     = Infinity;

    const dots = mainLayer.find('.seat-dot');
    for (let i = 0; i < dots.length; i++) {
        const circle = dots[i];
        const s      = circle.getAttr('seatData');
        if (!s) continue;
        const cx = Number(s.x_pos);
        const cy = Number(s.y_pos);
        if (!Number.isFinite(cx) || !Number.isFinite(cy)) continue;
        const dx = pt.x - cx;
        const dy = pt.y - cy;
        const d2 = dx * dx + dy * dy;
        if (d2 > pickR2) continue;
        if (isBetterSeatPick(d2, s, bestD2, best?.seat)) {
            bestD2 = d2;
            best   = { seat: s, circle };
        }
    }
    return best;
}

/** Stage + container listeners: distance-based hit so overlapping seats resolve to the nearest center. */
function pointerToMainLayerPoint(stage, mainLayer, evt) {
    const dom = evt?.evt;
    if (dom && Number.isFinite(dom.clientX) && Number.isFinite(dom.clientY)) {
        return clientToMainLayerLocal(stage, mainLayer, dom.clientX, dom.clientY);
    }
    const pos = stage.getPointerPosition();
    if (pos && Number.isFinite(pos.x) && Number.isFinite(pos.y)) {
        return mainLayer.getAbsoluteTransform().copy().invert().point(pos);
    }
    return null;
}

function attachSeatMapPointerInteraction(stage, mainLayer, container) {
    stage.on('click tap', (evt) => {
        const dom = evt.evt;
        if (dom && typeof dom.button === 'number' && dom.button !== 0) return;

        const pt = pointerToMainLayerPoint(stage, mainLayer, evt);
        if (!pt) return;

        const hit = findClosestSeatAtLayerPoint(mainLayer, pt);
        if (!hit) return;
        if (!isSelectable(hit.seat)) return;

        toggleSeatSelectionDebounced(hit.seat, hit.circle);
    });

    container.addEventListener('mousemove', (e) => {
        const pt  =
            Number.isFinite(e.clientX) && Number.isFinite(e.clientY)
                ? clientToMainLayerLocal(stage, mainLayer, e.clientX, e.clientY)
                : null;
        if (!pt) return;
        const hit = findClosestSeatAtLayerPoint(mainLayer, pt);
        const el  = stage.container();

        if (!hit) {
            el.style.cursor = 'default';
            lastTooltipSeatKey = '';
            hideSeatTooltip();
            return;
        }
        if (isSelectable(hit.seat)) {
            el.style.cursor = 'pointer';
        } else {
            el.style.cursor = 'not-allowed';
        }
        lastTooltipSeatKey = seatKey(hit.seat.id);
        lastTooltipClient = { x: e.clientX, y: e.clientY };
        showSeatTooltip(hit.seat, e.clientX, e.clientY);
    });

    container.addEventListener('mouseleave', () => {
        stage.container().style.cursor = 'default';
        hideSeatTooltip();
    });
}

// ── Konva seat overlay ────────────────────────────────────────────────────────
// Circles are added to mainLayer so they share its transform (scale + position).
// A separate stage-level layer would place circles in STAGE coordinates, causing
// them to render at wrong positions once fitMainLayerToStage() applies its transform.
// listening=false: selection uses nearest-neighbor from pointer (see attachSeatMapPointerInteraction).
function renderSeatOverlay(seats, stage, mainLayer) {
    if (!seats?.length || !stage || !mainLayer) return;

    for (const s of seats) {
        const circle = new Konva.Circle({
            x:           Number(s.x_pos),
            y:           Number(s.y_pos),
            radius:      VIEWER_SEAT_RADIUS,
            fill:        seatFillColor(s),
            stroke:      null,
            strokeWidth: 0,
            opacity:     0.92,
            name:        'seat-dot',
            listening:   false,
        });
        circle.setAttr('seatData', s);
        circleNodes.set(seatKey(s.id), circle);

        mainLayer.add(circle);
    }

    mainLayer.batchDraw();
}

function renderConfiguredSeatLabelOverlay(seats, layout, mainLayer) {
    if (!mainLayer || !Array.isArray(seats) || seats.length === 0) return;
    configuredSeatLabelBySeatId.clear();
    const labelsByRef = buildSeatLabelTextByRef(layout);
    if (!labelsByRef || labelsByRef.size === 0) return;

    for (const s of seats) {
        const ref = String(s?.seat_ref ?? '').trim();
        if (!ref) continue;
        const labelText = labelsByRef.get(ref);
        if (!labelText) continue;
        configuredSeatLabelBySeatId.set(seatKey(s?.id), labelText);

        const textNode = new Konva.Text({
            x: Number(s.x_pos),
            y: Number(s.y_pos),
            text: labelText,
            fontSize: 14,
            fontStyle: '800',
            fontFamily: 'Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif',
            fill: '#000000',
            opacity: 1,
            strokeWidth: 0,
            align: 'center',
            verticalAlign: 'middle',
            listening: false,
            name: 'seat-configured-label-overlay',
        });
        textNode.offsetX(textNode.width() / 2);
        textNode.offsetY(textNode.height() / 2);
        mainLayer.add(textNode);
    }
}

function renderGroupHeaders(mainLayer) {
    if (!mainLayer) return;
    const byLabel = new Map();
    for (const [, meta] of seatGroupLabelMetaByGroupKey) {
        if (!meta || !meta.label) continue;
        const key = String(meta.label).trim();
        if (!key) continue;
        const current = byLabel.get(key);
        if (!current) {
            byLabel.set(key, {
                label: key,
                minX: Number(meta.x),
                maxX: Number(meta.x),
                minY: Number(meta.y),
            });
            continue;
        }
        current.minX = Math.min(current.minX, Number(meta.x));
        current.maxX = Math.max(current.maxX, Number(meta.x));
        current.minY = Math.min(current.minY, Number(meta.y));
    }

    for (const [, section] of byLabel) {
        const headerFontSize = 15;
        const headerY = section.minY - 30;
        const header = new Konva.Text({
            x: (section.minX + section.maxX) / 2,
            y: headerY,
            text: section.label,
            fontSize: headerFontSize,
            fontStyle: '700',
            fontFamily: 'Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif',
            fill: '#000000',
            opacity: 1,
            strokeWidth: 0,
            align: 'center',
            listening: false,
            name: 'seat-group-header',
        });
        header.offsetX(header.width() / 2);
        mainLayer.add(header);
    }
}

function enhanceSeatLabelContrast(mainLayer) {
    if (!mainLayer) return;
    const labels = mainLayer.find('.seat-label');
    for (const node of labels) {
        if (!node || typeof node.fill !== 'function') continue;
        node.fill('#000000');
        if (typeof node.opacity === 'function') {
            node.opacity(1);
        }
        if (typeof node.fontStyle === 'function') {
            node.fontStyle('700');
        }
        if (typeof node.stroke === 'function') {
            node.stroke('#ffffff');
        }
        if (typeof node.strokeWidth === 'function') {
            node.strokeWidth(0.6);
        }
    }
    // Some legacy snapshots use different seat label node names.
    // Ensure any numeric text inside seats is readable.
    const textNodes = mainLayer.find('Text');
    for (const node of textNodes) {
        if (!node || typeof node.text !== 'function') continue;
        const textValue = String(node.text() ?? '').trim();
        if (!/^\d+$/.test(textValue)) continue;
        if (typeof node.fill === 'function') {
            node.fill('#000000');
        }
        if (typeof node.opacity === 'function') {
            node.opacity(1);
        }
        if (typeof node.fontStyle === 'function') {
            node.fontStyle('700');
        }
        if (typeof node.fontSize === 'function') {
            const current = Number(node.fontSize());
            if (!Number.isFinite(current) || current < 14) {
                node.fontSize(14);
            }
        }
        if (typeof node.stroke === 'function') {
            node.stroke('#ffffff');
        }
        if (typeof node.strokeWidth === 'function') {
            node.strokeWidth(0.8);
        }
    }
    const rowAxisLabels = mainLayer.find('.row-axis-label');
    for (const node of rowAxisLabels) {
        if (!node || typeof node.fill !== 'function') continue;
        node.fill('#000000');
        if (typeof node.opacity === 'function') {
            node.opacity(1);
        }
        if (typeof node.visible === 'function') {
            node.visible(true);
        }
        if (typeof node.fontStyle === 'function') {
            node.fontStyle('700');
        }
    }
}

// ── Layout fit + zoom/pan ─────────────────────────────────────────────────────
function fitMainLayerToStage() {
    const { stage, mainLayer, roomWidth, roomHeight } = store;
    if (!stage || !mainLayer) return;
    const roomPxW = roomWidth * FOOT_TO_PX;
    const roomPxH = roomHeight * FOOT_TO_PX;
    const scaleX  = (stage.width() * 0.85) / roomPxW;
    const scaleY  = (stage.height() * 0.85) / roomPxH;
    const scale   = Math.min(scaleX, scaleY);
    mainLayer.scale({ x: scale, y: scale });
    const offsetX = (stage.width() - roomPxW * scale) / 2;
    const offsetY = (stage.height() - roomPxH * scale) / 2;
    mainLayer.position({ x: offsetX, y: offsetY });
    mainLayer.batchDraw();
}

/**
 * Zoom/pan the main layer so seat markers fill the stage (same layer coords as x_pos/y_pos).
 * Avoids a huge empty room with a tiny row of dots along one edge.
 */
function fitMainLayerToSeatBounds(seats) {
    const { stage, mainLayer } = store;
    if (!stage || !mainLayer || !seats?.length) return false;

    const sw = stage.width();
    const sh = stage.height();
    if (sw < 32 || sh < 32) return false;

    const padLayer = VIEWER_SEAT_RADIUS + 40;
    let minX = Infinity;
    let minY = Infinity;
    let maxX = -Infinity;
    let maxY = -Infinity;

    for (const s of seats) {
        const x = Number(s.x_pos);
        const y = Number(s.y_pos);
        if (!Number.isFinite(x) || !Number.isFinite(y)) continue;
        minX = Math.min(minX, x);
        minY = Math.min(minY, y);
        maxX = Math.max(maxX, x);
        maxY = Math.max(maxY, y);
    }

    if (!Number.isFinite(minX) || minX === Infinity) return false;

    minX -= padLayer;
    minY -= padLayer;
    maxX += padLayer;
    maxY += padLayer;

    const minSpan = 120;
    const bw      = Math.max(maxX - minX, minSpan);
    const bh      = Math.max(maxY - minY, minSpan);
    const cx      = (minX + maxX) / 2;
    const cy      = (minY + maxY) / 2;

    const margin = 0.9;
    let scale    = Math.min(
        (sw * margin) / bw,
        (sh * margin) / bh,
    );
    scale = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, scale));

    mainLayer.scale({ x: scale, y: scale });
    mainLayer.position({
        x: sw / 2 - cx * scale,
        y: sh / 2 - cy * scale,
    });
    mainLayer.batchDraw();
    return true;
}

function fitMainLayerToViewer(seats) {
    if (!fitMainLayerToSeatBounds(seats)) {
        fitMainLayerToStage();
    }
}

function attachZoomPan(container, opts = {}) {
    const { stage, mainLayer } = store;
    if (!stage || !mainLayer) return;

    const wheelZoomToCenter = opts.wheelZoomToCenter === true;

    function zoomToPoint(factor, pointer) {
        const oldScale = mainLayer.scaleX();
        const newScale = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, oldScale * factor));
        const oldPos   = mainLayer.position();
        const ratio    = newScale / oldScale;
        mainLayer.scale({ x: newScale, y: newScale });
        mainLayer.position({
            x: pointer.x - (pointer.x - oldPos.x) * ratio,
            y: pointer.y - (pointer.y - oldPos.y) * ratio,
        });
        mainLayer.batchDraw();
    }

    container.addEventListener('wheel', (e) => {
        e.preventDefault();
        const factor = e.deltaY < 0 ? ZOOM_STEP : 1 / ZOOM_STEP;
        const rect   = container.getBoundingClientRect();
        const pointer = wheelZoomToCenter
            ? { x: stage.width() / 2, y: stage.height() / 2 }
            : { x: e.clientX - rect.left, y: e.clientY - rect.top };
        zoomToPoint(factor, pointer);
    }, { passive: false });

    let isPanning = false;
    let last = { x: 0, y: 0 };
    container.addEventListener('mousedown', (e) => {
        if (e.button === 1 || (e.button === 0 && e.shiftKey)) {
            isPanning = true;
            last = { x: e.clientX, y: e.clientY };
            e.preventDefault();
        }
    });
    window.addEventListener('mousemove', (e) => {
        if (!isPanning) return;
        const dx  = e.clientX - last.x;
        const dy  = e.clientY - last.y;
        const pos = mainLayer.position();
        mainLayer.position({ x: pos.x + dx, y: pos.y + dy });
        mainLayer.batchDraw();
        last = { x: e.clientX, y: e.clientY };
    });
    window.addEventListener('mouseup', () => { isPanning = false; });
}

// ── Checkout button handler ───────────────────────────────────────────────────
function attachCheckoutButton(dataUrl) {
    const checkoutBtn = document.getElementById('btn-checkout');
    const appEl       = document.getElementById('seat-map-viewer-app');
    if (!checkoutBtn || !appEl) return;

    checkoutBtn.addEventListener('click', async () => {
        if (checkoutHoldInFlight) {
            return;
        }
        const checkoutUrl = appEl.dataset.checkoutUrl;
        const seatIds     = [...selectedSeatIds];
        const seatTitles  = {};
        for (const id of seatIds) {
            const s = selectedSeatsMap.get(id);
            if (s) {
                seatTitles[id] = seatDisplayName(s);
            }
        }
        const hasGa = Object.values(gaQuantities).some((v) => Number(v || 0) > 0);
        if ((!seatIds.length && !hasGa) || !checkoutUrl) return;

        checkoutHoldInFlight    = true;
        checkoutBtn.disabled    = true;
        checkoutBtn.textContent = 'Reserving seats…';

        try {
            const res = await fetch(checkoutUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    Accept:         'application/json',
                },
                body: JSON.stringify({
                    seat_ids: seatIds,
                    seat_titles: seatTitles,
                    ga_quantities: gaQuantities,
                    attendee_type: (appEl.dataset.holdAttendeeType || 'in_person').trim() || 'in_person',
                }),
            });

            const data = await res.json();

            if (res.status === 422 && data.unavailable_refs?.length) {
                showToast('Some seats were just taken. Please reselect.', 'error');
                await refreshSeatStatuses(dataUrl);
                checkoutBtn.disabled    = false;
                checkoutBtn.textContent = 'Proceed to Checkout';
                checkoutHoldInFlight    = false;
                return;
            }

            if (!res.ok) {
                showToast(data.message || 'Could not reserve seats. Please try again.', 'error');
                checkoutBtn.disabled    = false;
                checkoutBtn.textContent = 'Proceed to Checkout';
                checkoutHoldInFlight    = false;
                return;
            }

            window.location.href = data.review_url || data.checkout_url || data.attendee_details_url;
        } catch (err) {
            showToast('Network error. Please try again.', 'error');
            checkoutBtn.disabled    = false;
            checkoutBtn.textContent = 'Proceed to Checkout';
            checkoutHoldInFlight    = false;
        }
    });
}

function attachManualApplyButton(requiredCount) {
    const checkoutBtn = document.getElementById('btn-checkout');
    const root        = document.getElementById('seat-map-viewer-app');
    if (!checkoutBtn || !root) return;

    checkoutBtn.addEventListener('click', () => {
        const seatIds = [...selectedSeatIds];
        const hasGa = Object.values(gaQuantities).some((v) => Number(v || 0) > 0);
        if (hasGa || seatIds.length !== requiredCount) {
            showToast(`Select exactly ${requiredCount} seat(s) on the map.`, 'warning');
            return;
        }

        const seats = seatIds.map((id) => {
            const s = selectedSeatsMap.get(id);
            return { id, label: s ? seatDisplayName(s) : id };
        });

        if (window.parent && window.parent !== window) {
            window.parent.postMessage({
                source: 'seating-organizer-seat-picker',
                seat_ids: seatIds,
                seats,
            }, window.location.origin);
        }
    });
}

// ── Main ──────────────────────────────────────────────────────────────────────
async function main() {
    const root      = document.getElementById('seat-map-viewer-app');
    const container = document.getElementById('seat-map-canvas');
    const emptyEl   = document.getElementById('seat-map-empty');
    const errEl     = document.getElementById('seat-map-error');
    const loadingEl = document.getElementById('seat-map-loading');
    const resetZoomBtn = document.getElementById('btn-reset-zoom');
    if (!root || !container) return;

    const finishLoading = () => {
        if (loadingEl) loadingEl.classList.add('hidden');
    };

    window.__seatMapOrganizerSeatBlockMode = root.dataset.organizerSeatBlockMode === '1';

    const orgTt = root.dataset.organizerTicketTypeId || '';
    if (orgTt) {
        window.__seatMapOrganizerPickerTicketTypeId = orgTt;
    }

    const url = root.dataset.mapDataUrl;
    if (!url) return;

    let payload;
    try {
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) {
            const msg = (body && body.message) ? String(body.message) : `HTTP ${res.status}`;
            throw new Error(msg);
        }
        payload = body;
    } catch (e) {
        if (errEl) {
            errEl.textContent = e instanceof Error ? e.message : 'Could not load seat map.';
            errEl.classList.remove('hidden');
        }
        container.classList.add('hidden');
        finishLoading();
        return;
    }

    // Build max_per_order map (used for GA inputs and seat selection caps)
    for (const tt of (payload.ticket_types ?? [])) {
        maxPerOrder[tt.id] = tt.max_per_order ?? null;
    }

    renderGaTicketSelectors(payload);

    const layout = payload?.layout;
    const gaTypeCount = (payload.ticket_types ?? []).filter((t) => !t.seat_enabled).length;
    if (!layout) {
        emptyEl?.classList.remove('hidden');
        if (emptyEl) {
            emptyEl.textContent =
                gaTypeCount > 0
                    ? 'There is no published seat map for this event. You can still choose general admission quantities below, then proceed to checkout.'
                    : 'No published seat map yet. The organizer must save and publish the layout first.';
        }
        container.classList.add('hidden');
        attachCheckoutButton(url);
        finishLoading();
        return;
    }

    const rect = container.getBoundingClientRect();
    const w    = Math.max(1, Math.floor(rect.width));
    const h    = Math.max(1, Math.floor(rect.height));

    const stage     = new Konva.Stage({ container, width: w, height: h, draggable: false });
    const mainLayer = new Konva.Layer({ name: 'main' });
    stage.add(mainLayer);
    store.stage     = stage;
    store.mainLayer = mainLayer;

    applyPlannerLayout(store, JSON.stringify(layout), {}, { resetView: true });
    // Ensure mainLayer responds to pointer events (applyPlannerLayout may have left it set)
    mainLayer.listening(true);
    stage.listening(true);

    const seatsPayload = payload.seats ?? [];
    buildSeatRowLabelMap(seatsPayload, layout);
    renderGroupHeaders(mainLayer);
    enhanceSeatLabelContrast(mainLayer);
    renderSeatOverlay(seatsPayload, stage, mainLayer);
    renderConfiguredSeatLabelOverlay(seatsPayload, layout, mainLayer);
    fitMainLayerToViewer(seatsPayload);
    requestAnimationFrame(() => {
        fitMainLayerToViewer(seatsPayload);
    });

    attachSeatMapPointerInteraction(stage, mainLayer, container);
    attachZoomPan(container, { wheelZoomToCenter: true });
    resetZoomBtn?.addEventListener('click', () => {
        fitMainLayerToViewer(seatsPayload);
    });
    finishLoading();

    const manualCap = Number.parseInt(String(root.dataset.manualSeatCap || '0'), 10);
    const checkoutUrl = (root.dataset.checkoutUrl || '').trim();
    if (manualCap > 0 && !checkoutUrl) {
        attachManualApplyButton(manualCap);
    } else {
        attachCheckoutButton(url);
    }

    const ro = new ResizeObserver(() => {
        const r = container.getBoundingClientRect();
        stage.width(Math.max(1, Math.floor(r.width)));
        stage.height(Math.max(1, Math.floor(r.height)));
        fitMainLayerToViewer(seatsPayload);
        stage.batchDraw();
    });
    ro.observe(container);
}

document.addEventListener('DOMContentLoaded', () => { main(); });
