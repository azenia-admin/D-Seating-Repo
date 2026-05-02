/**
 * Right panel UI for seating rows (chairs): geometry, styling, row & seat labeling.
 */

import {
    formatIndexedLabel,
    normalizeLabelType,
    labelFormatOptionsHtml,
    isAlphaLabelType,
    formatStartAtInputValue,
    parseStartAtInputValue,
} from './seat-label-formats.js';
import { fillTicketTypeSelect } from './ticket-type-select.js';

function labelPreview(type, start) {
    const t = normalizeLabelType(type);
    const s = Math.trunc(Number(start));
    const base = Number.isFinite(s) ? s : 0;
    const a = formatIndexedLabel(t, base, 0);
    const b = formatIndexedLabel(t, base, 1);
    return `${a}, ${b}…`;
}

function startAtInputHtml(group, attrName, formatKey, id, ariaLabel) {
    const fmt = normalizeLabelType(group.getAttr(formatKey));
    const rawStart = group.getAttr(attrName);
    if (isAlphaLabelType(fmt)) {
        const val = formatStartAtInputValue(fmt, rawStart);
        return `<input type="text" id="${id}" class="form-control form-control-sm rp-start-input rp-start-alpha" data-rp-start-field="${attrName}" data-rp-start-fmt="${formatKey}" value="${escapeHtml(val)}" inputmode="text" autocomplete="off" spellcheck="false" aria-label="${ariaLabel}" />`;
    }
    const num = Math.trunc(Number(rawStart));
    const v = Number.isFinite(num) ? Math.max(0, Math.min(9999, num)) : 0;
    return `<input type="number" id="${id}" class="rp-input-num rp-start-input" data-rp-start-field="${attrName}" data-rp-start-fmt="${formatKey}" min="0" max="9999" step="1" value="${v}" aria-label="${ariaLabel}" />`;
}

function bindClose(root, onDeselect) {
    root.querySelector('[data-rp-close]')?.addEventListener('click', () => onDeselect());
}

function escapeHtml(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/"/g, '&quot;');
}

/**
 * @param {import('konva').Group} group
 * @param {*} api
 * @param {import('konva').Group[] | null} bulkTargets When set, property changes apply to every group (multi-select rows).
 */
export function buildRowPanel(group, api, bulkTargets = null) {
    const targets = bulkTargets?.length ? bulkTargets : [group];
    const primary = targets[0];
    const bulk = targets.length > 1;

    const applyAttr = (key, val) => {
        targets.forEach((tg) => api.onUpdateGroupAttr(tg, key, val));
    };

    const wrap = document.createElement('div');
    const seats = primary.getAttr('seats') || 1;
    const wFt = Number(primary.getAttr('chairWidthFt') ?? 1.6);
    const dFt = Number(primary.getAttr('chairDepthFt') ?? 1.6);
    const shape = primary.getAttr('seatShape') || 'circle';
    const fill = primary.getAttr('seatFill') || '#e0f2fe';
    const stroke = primary.getAttr('seatStroke') || '#3b82f6';
    const sw = Number(primary.getAttr('seatStrokeWidth') ?? 1.5);
    const seatRot = Number(primary.getAttr('seatRotationDeg') ?? 0);

    const rowLabelOn = !!primary.getAttr('rowLabelEnabled');
    const rowLabelType = primary.getAttr('rowLabelType') || 'numeric';
    const rowStart = Number(primary.getAttr('rowStart') ?? 1);
    const rowRev = !!primary.getAttr('rowLabelReverse');
    const rowPos = Math.max(0, Math.min(8, Number(primary.getAttr('rowLabelPosition') ?? 4)));
    const rowDisp = primary.getAttr('rowDisplayedType') || 'row';

    const seatLabelOn = !!primary.getAttr('seatLabelEnabled');
    const seatLabelType = primary.getAttr('seatLabelType') || 'numeric';
    const seatStart = Number(primary.getAttr('seatStart') ?? 1);
    const seatRev = !!primary.getAttr('seatLabelReverse');
    const seatDisp = primary.getAttr('seatDisplayedType') || 'seat';

    const section = primary.getAttr('sectionLabel') ?? '';

    const ttFirst = primary.getAttr('ticket_type') || primary.getAttr('category');
    const ticketTypeMixed =
        bulk &&
        targets.some((t) => (t.getAttr('ticket_type') || t.getAttr('category')) !== ttFirst);

    const posButtons = [0, 1, 2, 3, 4, 5, 6, 7, 8]
        .map(
            (p) =>
                `<button type="button" class="rp-dot${p === rowPos ? ' active' : ''}${p === 0 || p === 8 ? ' rp-dot-end' : ''}" data-rp-pos="${p}" aria-label="Label position ${p + 1} of 9">${p === 0 || p === 8 ? '1' : ''}</button>`,
        )
        .join('');

    const titleRow = bulk ? `ROWS (${targets.length})` : 'ROW';

    wrap.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">${titleRow}</span>
      <button type="button" class="rp-close" data-rp-close aria-label="Close panel">×</button>
    </div>
    ${
        bulk
            ? `<p class="small text-secondary mb-2">Bulk edit: values shown are from the first selected row; changes apply to all ${targets.length} rows.</p>`
            : ''
    }

    <div class="rp-section">
      <div class="rp-section-title">Ticket type</div>
      ${
          ticketTypeMixed
              ? '<p class="small text-warning mb-2">Ticket types differ; choose one to assign to every selected row.</p>'
              : ''
      }
      <select class="rp-select-full" data-rp-field="ticket_type" aria-label="Ticket type">
        <option value="">No ticket type assigned</option>
      </select>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Row</div>
      <div class="rp-row">
        <label for="rp-seat-count">Number of seats</label>
        <input type="number" id="rp-seat-count" class="rp-input-num" min="1" max="80" step="1" value="${seats}" />
      </div>
      <div class="rp-row">
        <label for="rp-curve">Curve</label>
        <input type="number" id="rp-curve" data-rp-field="curve" step="0.1" class="rp-input-num"
          value="${Number(primary.getAttr('curve') ?? 0)}" />
      </div>
      <div class="rp-row">
        <label for="rp-spacing">Seat spacing</label>
        <div class="rp-inline">
          <input type="number" id="rp-spacing" data-rp-field="seatSpacing" step="0.1" class="rp-input-num"
            value="${Number(primary.getAttr('seatSpacing') ?? 1)}" />
          <span class="rp-muted">pt</span>
        </div>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Chairs (seats)</div>
      <div class="rp-row">
        <label for="rp-chair-w">Width</label>
        <div class="rp-inline">
          <input type="number" id="rp-chair-w" data-rp-field="chairWidthFt" step="0.1" min="0.3" max="6" class="rp-input-num" value="${wFt}" />
          <span class="rp-muted">'</span>
        </div>
      </div>
      <div class="rp-row">
        <label for="rp-chair-d">Depth</label>
        <div class="rp-inline">
          <input type="number" id="rp-chair-d" data-rp-field="chairDepthFt" step="0.1" min="0.3" max="6" class="rp-input-num" value="${dFt}" />
          <span class="rp-muted">'</span>
        </div>
      </div>
      <div class="rp-row">
        <label for="rp-seat-shape">Style</label>
        <select id="rp-seat-shape" data-rp-field="seatShape" class="rp-input-num rp-select-compact">
          <option value="circle" ${shape === 'circle' ? 'selected' : ''}>Circle</option>
          <option value="square" ${shape === 'square' ? 'selected' : ''}>Square</option>
        </select>
      </div>
      <div class="rp-row">
        <label for="rp-seat-fill">Fill</label>
        <input type="color" id="rp-seat-fill" data-rp-field="seatFill" value="${hexColor(fill)}" class="rp-color-input" />
      </div>
      <div class="rp-row">
        <label for="rp-seat-stroke">Stroke</label>
        <input type="color" id="rp-seat-stroke" data-rp-field="seatStroke" value="${hexColor(stroke)}" class="rp-color-input" />
      </div>
      <div class="rp-row">
        <label for="rp-seat-sw">Stroke width</label>
        <input type="number" id="rp-seat-sw" data-rp-field="seatStrokeWidth" step="0.25" min="0.25" max="6" class="rp-input-num" value="${sw}" />
      </div>
      <div class="rp-row">
        <label for="rp-seat-rot">Seat rotation</label>
        <div class="rp-inline">
          <input type="number" id="rp-seat-rot" data-rp-field="seatRotationDeg" step="1" class="rp-input-num" value="${seatRot}" />
          <span class="rp-muted">°</span>
        </div>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Section labeling</div>
      <input type="text" class="rp-input-full" data-rp-field="sectionLabel" placeholder="Section label"
        value="${escapeHtml(section)}" />
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Row labeling</div>
      <div class="rp-row">
        <label for="rp-row-lbl-on">Enabled</label>
        <input type="checkbox" id="rp-row-lbl-on" data-rp-bool="rowLabelEnabled" ${rowLabelOn ? 'checked' : ''} />
      </div>
      <div class="rp-row rp-row-controls">
        <label for="rp-row-lbl-type" class="rp-label-fixed">Labels</label>
        <select id="rp-row-lbl-type" data-rp-field="rowLabelType" class="rp-select-full rp-select-labels" aria-describedby="rp-row-lbl-preview">
          ${labelFormatOptionsHtml(rowLabelType)}
        </select>
      </div>
      <p class="rp-label-preview" id="rp-row-lbl-preview" aria-live="polite">${escapeHtml(labelPreview(rowLabelType, rowStart))}</p>
      <div class="rp-row">
        <label for="rp-row-start" class="rp-label-fixed">Start at</label>
        <div class="rp-stepper rp-stepper-start">
          <button type="button" class="rp-step-btn" data-rp-step-target="rowStart" data-rp-step-delta="-1" aria-label="Decrease start">‹</button>
          ${startAtInputHtml(primary, 'rowStart', 'rowLabelType', 'rp-row-start', 'Row label start')}
          <button type="button" class="rp-step-btn" data-rp-step-target="rowStart" data-rp-step-delta="1" aria-label="Increase start">›</button>
        </div>
      </div>
      <div class="rp-row">
        <label>Direction</label>
        <button type="button" class="rp-dir-btn" data-rp-toggle="rowLabelReverse" aria-pressed="${rowRev}" title="Reverse label order">${rowRev ? '⇄ on' : '⇄'}</button>
      </div>
      <div class="rp-row rp-row-wrap">
        <label class="w-100 mb-1">Position</label>
        <div class="rp-position-dots" role="group" aria-label="Row label position">${posButtons}</div>
      </div>
      <div class="rp-row">
        <label for="rp-row-disp">Displayed type</label>
        <select id="rp-row-disp" data-rp-field="rowDisplayedType" class="rp-input-num rp-select-compact">
          <option value="row" ${rowDisp === 'row' ? 'selected' : ''}>Row</option>
          <option value="section" ${rowDisp === 'section' ? 'selected' : ''}>Section</option>
        </select>
      </div>
    </div>

    <div class="rp-section">
      <div class="rp-section-title">Seat labeling</div>
      <div class="rp-row">
        <label for="rp-seat-lbl-on">Enabled</label>
        <input type="checkbox" id="rp-seat-lbl-on" data-rp-bool="seatLabelEnabled" ${seatLabelOn ? 'checked' : ''} />
      </div>
      <div class="rp-row rp-row-controls">
        <label for="rp-seat-lbl-type" class="rp-label-fixed">Labels</label>
        <select id="rp-seat-lbl-type" data-rp-field="seatLabelType" class="rp-select-full rp-select-labels" aria-describedby="rp-seat-lbl-preview">
          ${labelFormatOptionsHtml(seatLabelType)}
        </select>
      </div>
      <p class="rp-label-preview" id="rp-seat-lbl-preview" aria-live="polite">${escapeHtml(labelPreview(seatLabelType, seatStart))}</p>
      <div class="rp-row">
        <label for="rp-seat-start" class="rp-label-fixed">Start at</label>
        <div class="rp-stepper rp-stepper-start">
          <button type="button" class="rp-step-btn" data-rp-step-target="seatStart" data-rp-step-delta="-1" aria-label="Decrease start">‹</button>
          ${startAtInputHtml(primary, 'seatStart', 'seatLabelType', 'rp-seat-start', 'Seat label start')}
          <button type="button" class="rp-step-btn" data-rp-step-target="seatStart" data-rp-step-delta="1" aria-label="Increase start">›</button>
        </div>
      </div>
      <div class="rp-row">
        <label>Direction</label>
        <button type="button" class="rp-dir-btn" data-rp-toggle="seatLabelReverse" aria-pressed="${seatRev}" title="Reverse seat label order">${seatRev ? '⇄ on' : '⇄'}</button>
      </div>
      <div class="rp-row">
        <label for="rp-seat-disp">Displayed type</label>
        <select id="rp-seat-disp" data-rp-field="seatDisplayedType" class="rp-input-num rp-select-compact">
          <option value="seat" ${seatDisp === 'seat' ? 'selected' : ''}>Seat</option>
          <option value="row" ${seatDisp === 'row' ? 'selected' : ''}>Row</option>
        </select>
      </div>
    </div>`;

    bindClose(wrap, api.onDeselect);

    fillTicketTypeSelect(
        wrap.querySelector('[data-rp-field="ticket_type"]'),
        ticketTypeMixed ? null : ttFirst,
    );

    wrap.querySelector('#rp-seat-count')?.addEventListener('change', (e) => {
        const el = e.target;
        let v = parseInt(el.value, 10);
        if (!Number.isFinite(v)) {
            return;
        }
        v = Math.max(1, Math.min(80, v));
        el.value = String(v);
        applyAttr('seats', v);
        api.refreshRowPanel();
    });

    wrap.querySelectorAll('[data-rp-field]').forEach((el) => {
        const ev = el.type === 'color' || el.tagName === 'SELECT' ? 'change' : 'change';
        el.addEventListener(ev, () => {
            const key = el.dataset.rpField;
            let val;
            if (el.type === 'number') {
                val = Number(el.value);
                if (key === 'chairWidthFt' || key === 'chairDepthFt') {
                    val = Math.min(6, Math.max(0.3, val));
                }
            } else {
                val = el.value;
            }
            applyAttr(key, val);
            if (
                key === 'sectionLabel' ||
                key === 'rowDisplayedType' ||
                key === 'rowLabelType' ||
                key === 'seatLabelType'
            ) {
                api.refreshRowPanel();
            }
        });
    });

    wrap.querySelectorAll('[data-rp-bool]').forEach((el) => {
        el.addEventListener('change', () => {
            applyAttr(el.dataset.rpBool, el.checked);
            api.refreshRowPanel();
        });
    });

    wrap.querySelectorAll('[data-rp-step-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const field = btn.dataset.rpStepTarget;
            const delta = Number(btn.dataset.rpStepDelta);
            const input = wrap.querySelector(`[data-rp-start-field="${field}"]`);
            const fmtKey = input?.dataset?.rpStartFmt;
            targets.forEach((tg) => {
                const fmt = normalizeLabelType(tg.getAttr(fmtKey));
                let v = Math.floor(Number(tg.getAttr(field) ?? 0));
                if (!Number.isFinite(v)) {
                    v = isAlphaLabelType(fmt) ? 1 : 0;
                }
                if (isAlphaLabelType(fmt)) {
                    v = Math.max(1, Math.min(9999, v + delta));
                } else {
                    v = Math.max(0, Math.min(9999, v + delta));
                }
                api.onUpdateGroupAttr(tg, field, v);
            });
            api.refreshRowPanel();
        });
    });

    wrap.querySelectorAll('[data-rp-start-field]').forEach((input) => {
        const commit = () => {
            const field = input.dataset.rpStartField;
            const fmtKey = input.dataset.rpStartFmt;
            const fmt0 = normalizeLabelType(primary.getAttr(fmtKey));
            const parsed = parseStartAtInputValue(fmt0, input.value);
            if (parsed === null) {
                input.value = formatStartAtInputValue(fmt0, primary.getAttr(field));
                return;
            }
            applyAttr(field, parsed);
            api.refreshRowPanel();
        };
        input.addEventListener('change', commit);
    });

    wrap.querySelectorAll('[data-rp-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const attr = btn.dataset.rpToggle;
            targets.forEach((tg) => {
                const next = !tg.getAttr(attr);
                api.onUpdateGroupAttr(tg, attr, next);
            });
            api.refreshRowPanel();
        });
    });

    wrap.querySelectorAll('[data-rp-pos]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = Number(btn.dataset.rpPos);
            applyAttr('rowLabelPosition', p);
            api.refreshRowPanel();
        });
    });

    return wrap;
}

function hexColor(cssColor) {
    if (!cssColor || typeof cssColor !== 'string') {
        return '#e0f2fe';
    }
    if (cssColor.startsWith('#')) {
        if (cssColor.length === 4) {
            const r = cssColor[1];
            const g = cssColor[2];
            const b = cssColor[3];
            return `#${r}${r}${g}${g}${b}${b}`;
        }
        return cssColor.slice(0, 7);
    }
    const m = cssColor.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
    if (m) {
        const h = (n) => Number(n).toString(16).padStart(2, '0');
        return `#${h(m[1])}${h(m[2])}${h(m[3])}`;
    }
    return '#e0f2fe';
}
