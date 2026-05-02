/**
 * Label formatting utilities.
 * Port of labelFormat.ts from SeatingPlanSoftware.
 */

const ROMAN_MAP = [
    [1000, 'M'], [900, 'CM'], [500, 'D'], [400, 'CD'],
    [100,  'C'], [90,  'XC'], [50,  'L'], [40,  'XL'],
    [10,   'X'], [9,   'IX'], [5,   'V'], [4,   'IV'], [1, 'I'],
];

function toRoman(num) {
    if (num < 1 || num > 3999) return String(num);
    let result = '';
    for (const [value, numeral] of ROMAN_MAP) {
        while (num >= value) {
            result += numeral;
            num -= value;
        }
    }
    return result;
}

function toLetter(num, uppercase) {
    if (num < 1) return '';
    let n = num;
    let result = '';
    while (n > 0) {
        n--;
        const ch = String.fromCharCode((n % 26) + (uppercase ? 65 : 97));
        result = ch + result;
        n = Math.floor(n / 26);
    }
    return result;
}

/**
 * Format a 1-based index according to a label format string.
 * @param {number} index  1-based
 * @param {string} format 'numbers' | 'LETTERS' | 'letters' | 'ROMAN' | 'roman'
 */
export function formatLabel(index, format) {
    switch (format) {
        case 'LETTERS': return toLetter(index, true);
        case 'letters': return toLetter(index, false);
        case 'ROMAN':   return toRoman(index);
        case 'roman':   return toRoman(index).toLowerCase();
        default:        return String(index);
    }
}

/**
 * Return the maximum valid value for a format.
 * @param {string} format
 * @returns {number}
 */
export function getMaxForFormat(format) {
    switch (format) {
        case 'LETTERS':
        case 'letters': return 702;
        case 'ROMAN':
        case 'roman':   return 3999;
        default:        return 9999;
    }
}
