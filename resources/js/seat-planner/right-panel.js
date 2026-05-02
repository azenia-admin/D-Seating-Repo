import { store } from './store.js';
import { buildRowPanel } from './right-panel-row.js';
import { buildTablePanel } from './right-panel-table.js';
import { buildShapePanel } from './right-panel-shape.js';

function showEmpty() {
    document.getElementById('right-panel-empty')?.classList.remove('d-none');
    document.getElementById('right-panel-content')?.classList.add('d-none');
}

function showContent(root) {
    const empty = document.getElementById('right-panel-empty');
    const content = document.getElementById('right-panel-content');
    if (!empty || !content) {
        return;
    }
    empty.classList.add('d-none');
    content.classList.remove('d-none');
    content.innerHTML = '';
    content.appendChild(root);
}

/**
 * Initial empty state (also used after full deselect).
 */
export function initRightPanel() {
    showEmpty();
}

function bindClose(root, onDeselect) {
    root.querySelector('[data-rp-close]')?.addEventListener('click', () => onDeselect());
}

function textPanel(group, api) {
    const textNode = group.findOne('.text-node');
    const txt = textNode?.text?.() ?? 'Label';
    const fontSize = clampTextFontSize(textNode?.fontSize?.() ?? 14);
    const colorHex = fillToColorInputValue(textNode?.fill?.() ?? '#374151');
    const wrap = document.createElement('div');
    wrap.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">TEXT</span>
      <button type="button" class="rp-close" data-rp-close aria-label="Close panel">×</button>
    </div>
    <div class="rp-section">
      <label class="rp-section-title d-block" for="rp-textv">Content</label>
      <input type="text" id="rp-textv" class="rp-input-full" value="${escapeHtml(txt)}" />
    </div>
    <div class="rp-section">
      <div class="rp-section-title">Appearance</div>
      <div class="rp-row rp-row-text-appearance">
        <label for="rp-text-color">Color</label>
        <div class="rp-inline rp-text-color-row">
          <input type="color" id="rp-text-color" class="rp-input-color" value="${colorHex}" aria-label="Text color" />
          <input type="text" id="rp-text-hex" class="rp-input-hex" maxlength="9" spellcheck="false" autocomplete="off"
            value="${escapeHtml(colorHex)}" aria-label="Text color as hex" />
        </div>
      </div>
      <div class="rp-row">
        <label for="rp-text-fs">Font size</label>
        <div class="rp-inline">
          <button type="button" class="btn btn-sm btn-outline-secondary rp-text-fs-btn" data-rp-text-fs-minus aria-label="Decrease font size">−</button>
          <input type="number" id="rp-text-fs" class="rp-input-num" min="${TEXT_FS_MIN}" max="${TEXT_FS_MAX}" step="1" value="${fontSize}" />
          <button type="button" class="btn btn-sm btn-outline-secondary rp-text-fs-btn" data-rp-text-fs-plus aria-label="Increase font size">+</button>
        </div>
      </div>
      <p class="small text-secondary mb-0 mt-1" id="rp-text-fs-hint">${TEXT_FS_MIN}–${TEXT_FS_MAX} px</p>
    </div>`;
    bindClose(wrap, api.onDeselect);
    wrap.querySelector('#rp-textv')?.addEventListener('input', (e) => {
        const t = group.findOne('.text-node');
        if (t) {
            t.text(e.target.value || ' ');
        }
        store.mainLayer?.batchDraw();
    });

    const colorEl = wrap.querySelector('#rp-text-color');
    const hexEl = wrap.querySelector('#rp-text-hex');
    const fsEl = wrap.querySelector('#rp-text-fs');

    const clearHexInvalid = () => hexEl?.classList.remove('is-invalid');

    function applyTextColor(hex) {
        if (!/^#[0-9A-Fa-f]{6}$/.test(hex)) {
            return;
        }
        const lower = hex.toLowerCase();
        api.onUpdateGroupAttr(group, 'textFill', lower);
        if (colorEl) {
            colorEl.value = lower;
        }
        if (hexEl) {
            hexEl.value = lower;
        }
        clearHexInvalid();
    }

    colorEl?.addEventListener('input', () => {
        if (colorEl.value) {
            applyTextColor(colorEl.value);
        }
    });

    hexEl?.addEventListener('input', () => clearHexInvalid());
    hexEl?.addEventListener('change', () => {
        const raw = String(hexEl.value || '').trim();
        const withHash = raw.startsWith('#') ? raw : `#${raw}`;
        if (/^#[0-9A-Fa-f]{6}$/.test(withHash)) {
            applyTextColor(withHash.toLowerCase());
        } else {
            hexEl.classList.add('is-invalid');
        }
    });
    hexEl?.addEventListener('blur', () => {
        if (hexEl.classList.contains('is-invalid')) {
            const t = group.findOne('.text-node');
            hexEl.value = fillToColorInputValue(t?.fill?.() ?? '#374151');
            clearHexInvalid();
        }
    });

    function clearFsInvalid() {
        fsEl?.classList.remove('is-invalid');
    }

    function setFontSize(v) {
        const n = clampTextFontSize(v);
        if (fsEl) {
            fsEl.value = String(n);
        }
        clearFsInvalid();
        api.onUpdateGroupAttr(group, 'textFontSize', n);
    }

    fsEl?.addEventListener('input', () => clearFsInvalid());
    fsEl?.addEventListener('change', () => {
        const n = Number(fsEl.value);
        if (!Number.isFinite(n)) {
            fsEl.classList.add('is-invalid');
            return;
        }
        setFontSize(n);
    });
    fsEl?.addEventListener('blur', () => {
        if (fsEl.classList.contains('is-invalid')) {
            const t = group.findOne('.text-node');
            fsEl.value = String(clampTextFontSize(t?.fontSize?.() ?? 14));
            clearFsInvalid();
        }
    });

    wrap.querySelector('[data-rp-text-fs-minus]')?.addEventListener('click', () => {
        setFontSize(clampTextFontSize(Number(fsEl?.value) || 14) - 1);
    });
    wrap.querySelector('[data-rp-text-fs-plus]')?.addEventListener('click', () => {
        setFontSize(clampTextFontSize(Number(fsEl?.value) || 14) + 1);
    });

    return wrap;
}

function tagPanel(group, api) {
    const textNode = group.findOne('.tag-node');
    const txt = textNode?.text?.() ?? 'Tag';
    const wrap = document.createElement('div');
    wrap.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">TAG</span>
      <button type="button" class="rp-close" data-rp-close aria-label="Close panel">×</button>
    </div>
    <div class="rp-section">
      <label class="rp-section-title d-block" for="rp-tagv">Label</label>
      <input type="text" id="rp-tagv" class="rp-input-full" value="${escapeHtml(txt)}" />
    </div>`;
    bindClose(wrap, api.onDeselect);
    wrap.querySelector('#rp-tagv')?.addEventListener('input', (e) => {
        const t = group.findOne('.tag-node');
        if (t) {
            t.text(e.target.value || ' ');
        }
        store.mainLayer?.batchDraw();
    });
    return wrap;
}

function escapeHtml(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/"/g, '&quot;');
}

const TEXT_FS_MIN = 8;
const TEXT_FS_MAX = 144;

/** Normalize Konva fill to #rrggbb for HTML color inputs */
function fillToColorInputValue(fill) {
    if (typeof fill !== 'string') {
        return '#374151';
    }
    const s = fill.trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(s)) {
        return s.toLowerCase();
    }
    if (/^#[0-9A-Fa-f]{3}$/.test(s)) {
        const r = s[1];
        const g = s[2];
        const b = s[3];
        return `#${r}${r}${g}${g}${b}${b}`.toLowerCase();
    }
    const m = s.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
    if (m) {
        const toHex = (x) => Math.min(255, Math.max(0, Number(x))).toString(16).padStart(2, '0');
        return `#${toHex(m[1])}${toHex(m[2])}${toHex(m[3])}`;
    }
    return '#374151';
}

function clampTextFontSize(n) {
    return Math.max(TEXT_FS_MIN, Math.min(TEXT_FS_MAX, Math.round(Number(n) || 14)));
}

/**
 * @param {import('konva').Group} group
 * @param {*} api { onDeselect, onUpdateGroupAttr, onRotation }
 */
/**
 * @param {number} count
 * @param {{ onDeselect: () => void, onDeleteAll?: () => void, onDuplicateAll?: () => void }} actions
 */
export function renderMultiSelectPanel(count, actions) {
    const { onDeselect, onDeleteAll, onDuplicateAll } = actions;
    const wrap = document.createElement('div');
    wrap.innerHTML = `
    <div class="rp-header">
      <span class="rp-title">MULTIPLE</span>
      <button type="button" class="rp-close" data-rp-close aria-label="Close panel">×</button>
    </div>
    <div class="rp-section">
      <p class="mb-0 text-secondary">${count} objects selected</p>
      <p class="small text-muted mb-0 mt-2">Drag any selected item to move the group. Use the green ↻ handle to rotate all together. Delete and Backspace remove every selected object.</p>
      <div class="d-grid gap-2 mt-3">
        <button type="button" class="btn btn-sm btn-outline-danger" data-rp-delete-all>Delete all (${count})</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-rp-dup-all>Duplicate all</button>
      </div>
    </div>`;
    bindClose(wrap, onDeselect);
    wrap.querySelector('[data-rp-delete-all]')?.addEventListener('click', () => onDeleteAll?.());
    wrap.querySelector('[data-rp-dup-all]')?.addEventListener('click', () => onDuplicateAll?.());
    showContent(wrap);
}

/**
 * Same row property UI as a single row, but edits apply to every group in `groups`.
 * @param {import('konva').Group[]} groups
 */
export function renderRowGroupPanel(groups, api) {
    if (!groups?.length) {
        showEmpty();
        return;
    }
    const node = buildRowPanel(groups[0], api, groups);
    showContent(node);
}

export function renderRightPanel(group, api) {
    const type = group.getAttr('objectType');
    let node;
    switch (type) {
        case 'row':
            node = buildRowPanel(group, api);
            break;
        case 'table':
            node = buildTablePanel(group, api);
            break;
        case 'shape':
            node = buildShapePanel(group, api);
            break;
        case 'text':
            node = textPanel(group, api);
            break;
        case 'tag':
            node = tagPanel(group, api);
            break;
        default:
            node = document.createElement('p');
            node.className = 'text-secondary small mb-0';
            node.textContent = 'No editable properties for this object.';
    }
    showContent(node);
}

export function clearRightPanel() {
    showEmpty();
}
