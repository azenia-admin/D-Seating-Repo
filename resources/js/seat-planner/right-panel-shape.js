import {
    applyDefaultShapeAttrs,
    clampShapeDimFt,
    normalizeShapeHex,
    SHAPE_SIZE_MAX_FT,
} from './placement.js';
import { SHAPE_FILL, SHAPE_STROKE } from './constants.js';

function bindClose(root, onDeselect) {
    root.querySelector('[data-rp-close]')?.addEventListener('click', () => onDeselect());
}

/**
 * @param {import('konva').Group} group
 * @param {*} api
 */
export function buildShapePanel(group, api) {
    applyDefaultShapeAttrs(group);
    const wFt = clampShapeDimFt(group.getAttr('shapeWidthFt'));
    const hFt = clampShapeDimFt(group.getAttr('shapeHeightFt'));
    const st = group.getAttr('shapeType') || 'square';
    const isCircleOrTri = st === 'circle' || st === 'triangle';
    const fillHex = normalizeShapeHex(group.getAttr('shapeFill'), SHAPE_FILL);
    const strokeHex = normalizeShapeHex(group.getAttr('shapeStroke'), SHAPE_STROKE);
    const fillTransparent = !!group.getAttr('shapeFillTransparent');

    const wrap = document.createElement('div');
    wrap.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">SHAPE</span>
      <button type="button" class="rp-close" data-rp-close aria-label="Close panel">×</button>
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Size (feet)</div>
      <div class="rp-row">
        <label for="rp-shape-w">${isCircleOrTri ? 'Diameter / size' : 'Width'}</label>
        <input type="number" id="rp-shape-w" class="rp-input-num" min="0.5" max="${SHAPE_SIZE_MAX_FT}" step="0.5" value="${wFt}" />
      </div>
      ${
          isCircleOrTri
              ? ''
              : `<div class="rp-row">
        <label for="rp-shape-h">Height</label>
        <input type="number" id="rp-shape-h" class="rp-input-num" min="0.5" max="${SHAPE_SIZE_MAX_FT}" step="0.5" value="${hFt}" />
      </div>`
      }
      <p class="small text-secondary mb-0 mt-1">Drag the blue corner handles on the canvas to resize, or edit values here.</p>
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Colors</div>
      <div class="rp-row rp-row-colors">
        <label for="rp-shape-fill">Inside (fill)</label>
        <input type="color" id="rp-shape-fill" class="rp-input-color" ${fillTransparent ? 'disabled' : ''} value="${fillHex}" />
      </div>
      <div class="rp-row rp-row-check">
        <input type="checkbox" id="rp-shape-fill-clear" ${fillTransparent ? 'checked' : ''} />
        <label for="rp-shape-fill-clear" class="mb-0">Transparent inside</label>
      </div>
      <div class="rp-row rp-row-colors">
        <label for="rp-shape-stroke">Outside (outline)</label>
        <input type="color" id="rp-shape-stroke" class="rp-input-color" value="${strokeHex}" />
      </div>
    </div>
    <div class="rp-section">
      <div class="rp-row">
        <label for="rp-srot">Rotation</label>
        <div class="rp-inline">
          <input type="number" id="rp-srot" data-rp-rotation class="rp-input-num" value="${Math.round(group.rotation())}" />
          <span class="rp-muted">°</span>
        </div>
      </div>
    </div>`;
    bindClose(wrap, api.onDeselect);

    const wInput = wrap.querySelector('#rp-shape-w');
    const hInput = wrap.querySelector('#rp-shape-h');
    const fillInput = wrap.querySelector('#rp-shape-fill');
    const strokeInput = wrap.querySelector('#rp-shape-stroke');
    const fillClear = wrap.querySelector('#rp-shape-fill-clear');

    const applyW = (raw) => {
        const v = clampShapeDimFt(raw);
        wInput.value = String(v);
        api.onUpdateGroupAttr(group, 'shapeWidthFt', v);
    };
    const applyH = (raw) => {
        if (!hInput) {
            return;
        }
        const v = clampShapeDimFt(raw);
        hInput.value = String(v);
        api.onUpdateGroupAttr(group, 'shapeHeightFt', v);
    };

    wInput?.addEventListener('input', () => wInput.classList.remove('is-invalid'));
    wInput?.addEventListener('change', () => {
        const n = Number(wInput.value);
        if (!Number.isFinite(n)) {
            wInput.classList.add('is-invalid');
            return;
        }
        applyW(n);
    });

    hInput?.addEventListener('input', () => hInput.classList.remove('is-invalid'));
    hInput?.addEventListener('change', () => {
        const n = Number(hInput.value);
        if (!Number.isFinite(n)) {
            hInput.classList.add('is-invalid');
            return;
        }
        applyH(n);
    });

    const syncFillDisabled = () => {
        const on = !!fillClear?.checked;
        if (fillInput) {
            fillInput.disabled = on;
        }
    };

    fillInput?.addEventListener('input', () => {
        const c = normalizeShapeHex(fillInput.value, SHAPE_FILL);
        fillInput.value = c;
        api.onUpdateGroupAttr(group, 'shapeFill', c);
    });

    strokeInput?.addEventListener('input', () => {
        const c = normalizeShapeHex(strokeInput.value, SHAPE_STROKE);
        strokeInput.value = c;
        api.onUpdateGroupAttr(group, 'shapeStroke', c);
    });

    fillClear?.addEventListener('change', () => {
        syncFillDisabled();
        api.onUpdateGroupAttr(group, 'shapeFillTransparent', !!fillClear.checked);
    });

    syncFillDisabled();

    wrap.querySelector('[data-rp-rotation]')?.addEventListener('change', (e) => {
        api.onRotation(group, Number(e.target.value));
    });
    return wrap;
}
