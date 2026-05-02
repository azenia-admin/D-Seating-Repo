/**
 * v2 layout serialiser / hydrator.
 * Format: { layoutVersion: 2, roomWidth, roomHeight, items: FurnitureItem[] }
 */

export const LAYOUT_V2_VERSION = 2;

/**
 * @param {typeof import('./store.js').store} store
 * @returns {string | null}
 */
export function serializeLayoutV2(store) {
    if (!Array.isArray(store.items)) return null;
    return JSON.stringify({
        layoutVersion: LAYOUT_V2_VERSION,
        roomWidth:  store.roomWidth,
        roomHeight: store.roomHeight,
        items: store.items,
    });
}

/**
 * Hydrate store from a parsed layout object.
 * Returns true on success, false if the object is not a v2 layout.
 *
 * @param {typeof import('./store.js').store} store
 * @param {object} data  — already-parsed JS object (not a JSON string)
 * @returns {boolean}
 */
export function hydrateLayoutV2(store, data) {
    if (!data || data.layoutVersion !== LAYOUT_V2_VERSION) return false;

    const rw = Number(data.roomWidth);
    const rh = Number(data.roomHeight);
    if (Number.isFinite(rw) && rw >= 10 && rw <= 500) store.roomWidth  = rw;
    if (Number.isFinite(rh) && rh >= 10 && rh <= 500) store.roomHeight = rh;

    if (Array.isArray(data.items)) {
        store.items = data.items;
    }
    return true;
}
