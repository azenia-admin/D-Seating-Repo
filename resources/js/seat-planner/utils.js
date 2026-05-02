export { showToast } from '../toast.js';

let idCounter = 1;

export function generateId() {
    return `obj-${idCounter++}`;
}

/**
 * After loading a saved layout, bump the counter past any existing `obj-N` ids on the layer.
 * @param {import('konva').Layer | null | undefined} mainLayer
 */
export function syncPlannerIdCounterFromLayer(mainLayer) {
    if (!mainLayer) {
        return;
    }
    let max = 0;
    /** @param {import('konva').Node} node */
    function visit(node) {
        const id = typeof node.id === 'function' ? node.id() : '';
        if (typeof id === 'string') {
            const m = id.match(/^obj-(\d+)$/);
            if (m) {
                const n = Number(m[1]);
                if (Number.isFinite(n)) {
                    max = Math.max(max, n);
                }
            }
        }
        const ch = node.getChildren?.();
        if (ch && typeof ch.each === 'function') {
            ch.each((child) => visit(child));
        }
    }
    visit(mainLayer);
    idCounter = Math.max(idCounter, max + 1);
}
