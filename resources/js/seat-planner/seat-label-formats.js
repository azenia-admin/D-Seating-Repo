/**
 * Seat / row label format helpers (production labeling schemes).
 */

export const LABEL_FORMAT_CHOICES = [
    { value: 'numeric', label: '1, 2, 3…' },
    { value: 'alpha_upper', label: 'A, B, C…' },
    { value: 'alpha_lower', label: 'a, b, c…' },
    { value: 'roman_upper', label: 'I, II, III…' },
    { value: 'roman_lower', label: 'i, ii, iii…' },
];

const ROMAN_MAP = [
    [1000, 'M'],
    [900, 'CM'],
    [500, 'D'],
    [400, 'CD'],
    [100, 'C'],
    [90, 'XC'],
    [50, 'L'],
    [40, 'XL'],
    [10, 'X'],
    [9, 'IX'],
    [5, 'V'],
    [4, 'IV'],
    [1, 'I'],
];

/**
 * Legacy `alpha` from older builds → uppercase letters.
 */
export function normalizeLabelType(type) {
    if (!type || type === 'alpha') {
        return 'alpha_upper';
    }
    return type;
}

export function isAlphaLabelType(type) {
    const t = normalizeLabelType(type);
    return t === 'alpha_upper' || t === 'alpha_lower';
}

/**
 * Excel column string → 1-based index (A=1, Z=26, AA=27).
 */
function alphaStringToIndex(str) {
    const upper = String(str).toUpperCase();
    if (!/^[A-Z]+$/.test(upper)) {
        return null;
    }
    let n = 0;
    for (let i = 0; i < upper.length; i++) {
        n = n * 26 + (upper.charCodeAt(i) - 64);
    }
    return n;
}

/**
 * Value shown in the right-panel "Start at" field for the current format.
 */
export function formatStartAtInputValue(type, start) {
    const t = normalizeLabelType(type);
    const s = Math.floor(Number(start));
    if (isAlphaLabelType(t)) {
        if (!Number.isFinite(s) || s < 1) {
            return '';
        }
        return formatIndexedLabel(t, s, 0);
    }
    if (!Number.isFinite(s)) {
        return '0';
    }
    return String(Math.max(0, Math.min(9999, s)));
}

/**
 * Parse "Start at" field; returns integer stored on the row (or null if invalid).
 */
export function parseStartAtInputValue(type, raw) {
    const t = normalizeLabelType(type);
    const trimmed = String(raw).trim();

    if (isAlphaLabelType(t)) {
        if (!trimmed) {
            return 1;
        }
        if (/^[a-zA-Z]+$/.test(trimmed)) {
            const idx = alphaStringToIndex(trimmed);
            if (idx == null || idx < 1) {
                return null;
            }
            return Math.min(9999, idx);
        }
        if (/^-?\d+$/.test(trimmed)) {
            return Math.max(0, Math.min(9999, parseInt(trimmed, 10)));
        }
        return null;
    }

    const n = parseInt(trimmed, 10);
    if (!Number.isFinite(n)) {
        return null;
    }
    return Math.max(0, Math.min(9999, n));
}

function toRoman(n, lowercase) {
    let num = Math.floor(Number(n));
    if (!Number.isFinite(num) || num < 1 || num > 3999) {
        return String(n);
    }
    let result = '';
    let v = num;
    for (const [value, sym] of ROMAN_MAP) {
        while (v >= value) {
            result += sym;
            v -= value;
        }
    }
    return lowercase ? result.toLowerCase() : result;
}

/**
 * Excel-style column letters: 1→A, 26→Z, 27→AA …
 */
function toAlphaBijective(n, upper) {
    const base = upper ? 65 : 97;
    let x = Math.floor(Number(n));
    if (!Number.isFinite(x) || x < 1) {
        return String(n);
    }
    let s = '';
    while (x > 0) {
        x -= 1;
        s = String.fromCharCode(base + (x % 26)) + s;
        x = Math.floor(x / 26);
    }
    return s;
}

/**
 * @param {string} type — normalized label type
 * @param {number} start — value for orderIndex 0
 * @param {number} orderIndex — 0-based offset along row (after reverse)
 */
export function formatIndexedLabel(type, start, orderIndex) {
    const t = normalizeLabelType(type);
    const s = Number(start);
    const o = Number(orderIndex);
    const n = (Number.isFinite(s) ? s : 0) + (Number.isFinite(o) ? o : 0);

    switch (t) {
        case 'numeric':
            return String(Math.trunc(n));
        case 'alpha_upper':
            return toAlphaBijective(n, true);
        case 'alpha_lower':
            return toAlphaBijective(n, false);
        case 'roman_upper':
            return toRoman(n, false);
        case 'roman_lower':
            return toRoman(n, true);
        default:
            return String(Math.trunc(n));
    }
}

export function labelFormatOptionsHtml(selectedValue) {
    const sel = normalizeLabelType(selectedValue);
    return LABEL_FORMAT_CHOICES.map(({ value, label }) => {
        const safeLabel = String(label).replace(/&/g, '&amp;').replace(/</g, '\u003c');
        return `<option value="${value}"${value === sel ? ' selected' : ''}>${safeLabel}</option>`;
    }).join('');
}
