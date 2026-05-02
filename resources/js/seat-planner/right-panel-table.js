/**
 * Right panel for tables: ticket type, open spaces (chair count), round-table options, labeling.
 */

import { applyDefaultTableAttrs } from './placement.js';
import { fillTicketTypeSelect } from './ticket-type-select.js';

function escapeHtml(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/"/g, '&quot;');
}

function bindClose(root, onDeselect) {
    root.querySelector('[data-rp-close]')?.addEventListener('click', () => onDeselect());
}

/**
 * @param {import('konva').Group} group
 * @param {*} api
 */
export function buildTablePanel(group, api) {
    applyDefaultTableAttrs(group);

    const wrap = document.createElement('div');
    const tType = group.getAttr('tableType') || 'rect';
    const isCircle = tType === 'circle';
    const chairs = Math.max(0, Math.min(99, Math.round(Number(group.getAttr('chairs')) || 0)));
    const sectionLbl = group.getAttr('tableSectionLabel') ?? '';
    const label = group.getAttr('label') ?? '';
    const labelVis = group.getAttr('tableLabelVisible') !== false;
    const autoRadius = !!group.getAttr('tableAutoRadius');
    const seatStart = Math.max(1, Math.min(9999, Math.trunc(Number(group.getAttr('seatLabelStart')) || 1)));
    const seatDir = group.getAttr('seatLabelDirection') === 'counterclockwise' ? 'counterclockwise' : 'clockwise';

    const shapeTitle = isCircle ? 'Round table' : 'Rectangular table';

    wrap.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">TABLE</span>
      <button type="button" class="rp-close" data-rp-close aria-label="Close panel">×</button>
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Ticket type</div>
      <select class="rp-select-full" data-rp-field="ticket_type" aria-label="Ticket type">
        <option value="">No ticket type assigned</option>
      </select>
    </div>
    <div class="rp-section">
      <div class="rp-section-title">${shapeTitle}</div>
      <div class="rp-row">
        <label for="rp-table-open-spaces">Open spaces</label>
        <input type="number" id="rp-table-open-spaces" class="rp-input-num" min="0" max="99" step="1" value="${chairs}"
          aria-describedby="rp-table-open-spaces-hint" />
      </div>
      <p class="small text-secondary mb-0 mt-1" id="rp-table-open-spaces-hint">Open spaces are chair positions around this table.</p>
      ${
          isCircle
              ? `<div class="rp-row rp-row-check mt-2">
        <input type="checkbox" id="rp-table-auto-r" data-rp-bool="tableAutoRadius" ${autoRadius ? 'checked' : ''} />
        <label class="mb-0" for="rp-table-auto-r">Automatic radius</label>
      </div>`
              : ''
      }
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Shape</div>
      <div class="rp-row">
        <label for="rp-rot">Rotation</label>
        <div class="rp-inline">
          <input type="number" id="rp-rot" data-rp-rotation class="rp-input-num" value="${Math.round(group.rotation())}" />
          <span class="rp-muted">°</span>
        </div>
      </div>
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Section labeling</div>
      <label class="visually-hidden" for="rp-table-section">Section label</label>
      <input type="text" id="rp-table-section" class="rp-input-full" data-rp-field="tableSectionLabel" placeholder="Section label"
        value="${escapeHtml(sectionLbl)}" />
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Table labeling</div>
      <label class="visually-hidden" for="rp-tlabel">Table label</label>
      <input type="text" id="rp-tlabel" class="rp-input-full" data-rp-field="label" placeholder="Table label"
        value="${escapeHtml(label)}" />
      <div class="rp-row rp-row-check mt-2">
        <input type="checkbox" id="rp-table-lbl-vis" data-rp-bool="tableLabelVisible" ${labelVis ? 'checked' : ''} />
        <label class="mb-0" for="rp-table-lbl-vis">Visible</label>
      </div>
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Seat labeling</div>
      <div class="rp-row">
        <label for="rp-seat-start">Start at</label>
        <input type="number" id="rp-seat-start" class="rp-input-num" min="1" max="9999" step="1" value="${seatStart}"
          data-rp-field="seatLabelStart" />
      </div>
      <div class="rp-row">
        <label for="rp-seat-dir">Direction</label>
        <select id="rp-seat-dir" class="rp-select-full" data-rp-field="seatLabelDirection" aria-label="Seat numbering direction">
          <option value="clockwise" ${seatDir === 'clockwise' ? 'selected' : ''}>Clockwise</option>
          <option value="counterclockwise" ${seatDir === 'counterclockwise' ? 'selected' : ''}>Counterclockwise</option>
        </select>
      </div>
    </div>`;

    bindClose(wrap, api.onDeselect);

    fillTicketTypeSelect(
        wrap.querySelector('[data-rp-field="ticket_type"]'),
        group.getAttr('ticket_type') || group.getAttr('category'),
    );

    const openSpaces = wrap.querySelector('#rp-table-open-spaces');
    const clearInvalid = (el) => el?.classList.remove('is-invalid');

    openSpaces?.addEventListener('input', () => clearInvalid(openSpaces));
    openSpaces?.addEventListener('change', () => {
        const v = Math.max(0, Math.min(99, Math.round(Number(openSpaces.value) || 0)));
        openSpaces.value = String(v);
        api.onUpdateGroupAttr(group, 'chairs', v);
    });

    wrap.querySelector('[data-rp-rotation]')?.addEventListener('change', (e) => {
        api.onRotation(group, Number(e.target.value));
    });

    wrap.querySelectorAll('[data-rp-field]').forEach((el) => {
        if (el.id === 'rp-table-open-spaces' || el.id === 'rp-seat-start') {
            return;
        }
        el.addEventListener('input', () => el.classList.remove('is-invalid'));
        el.addEventListener('change', () => {
            api.onUpdateGroupAttr(group, el.dataset.rpField, el.value);
        });
    });

    wrap.querySelector('#rp-seat-start')?.addEventListener('input', (e) => {
        e.target.classList.remove('is-invalid');
    });
    wrap.querySelector('#rp-seat-start')?.addEventListener('change', (e) => {
        const v = Math.max(1, Math.min(9999, Math.trunc(Number(e.target.value) || 1)));
        e.target.value = String(v);
        api.onUpdateGroupAttr(group, 'seatLabelStart', v);
    });

    wrap.querySelectorAll('[data-rp-bool]').forEach((el) => {
        el.addEventListener('change', () => {
            api.onUpdateGroupAttr(group, el.dataset.rpBool, el.checked);
        });
    });

    return wrap;
}
