import { store } from './store.js';
import { FOOT_TO_PX } from './constants.js';

export function getRoomRectLayer() {
    return {
        x: 0,
        y: 0,
        width: store.roomWidth * FOOT_TO_PX,
        height: store.roomHeight * FOOT_TO_PX,
    };
}

/**
 * Row groups nest each seat in a `.seat-unit` group. Parent `getClientRect` can under-report
 * for many seats / rotation; unioning leaf units fixes selection and hit-testing.
 */
function getRowUnionBBoxInLayer(group, mainLayer) {
    const units = group.find('.seat-unit');
    if (!units.length) {
        return group.getClientRect({ skipStroke: false, relativeTo: mainLayer });
    }
    let minX = Infinity;
    let minY = Infinity;
    let maxX = -Infinity;
    let maxY = -Infinity;
    const add = (r) => {
        minX = Math.min(minX, r.x);
        minY = Math.min(minY, r.y);
        maxX = Math.max(maxX, r.x + r.width);
        maxY = Math.max(maxY, r.y + r.height);
    };
    units.forEach((u) => {
        add(u.getClientRect({ skipStroke: false, relativeTo: mainLayer }));
    });
    group.find('.row-axis-label').forEach((lbl) => {
        add(lbl.getClientRect({ skipStroke: false, relativeTo: mainLayer }));
    });
    if (minX === Infinity) {
        return group.getClientRect({ skipStroke: false, relativeTo: mainLayer });
    }
    return { x: minX, y: minY, width: maxX - minX, height: maxY - minY };
}

/** Union of seat units in the row group's local space (for a rotated selection outline). */
export function getRowLocalUnionExtents(group) {
    const units = group.find('.seat-unit');
    if (!units.length) {
        return null;
    }
    let minX = Infinity;
    let minY = Infinity;
    let maxX = -Infinity;
    let maxY = -Infinity;
    const add = (r) => {
        minX = Math.min(minX, r.x);
        minY = Math.min(minY, r.y);
        maxX = Math.max(maxX, r.x + r.width);
        maxY = Math.max(maxY, r.y + r.height);
    };
    units.forEach((u) => {
        add(u.getClientRect({ skipStroke: false, relativeTo: group }));
    });
    group.find('.row-axis-label').forEach((lbl) => {
        add(lbl.getClientRect({ skipStroke: false, relativeTo: group }));
    });
    if (minX === Infinity) {
        return null;
    }
    return { minX, minY, maxX, maxY };
}

export function getPlacedObjectBBoxInLayer(node) {
    const ml = store.mainLayer;
    if (!ml || !node?.getAttr?.('objectType')) {
        return null;
    }
    if (node.getAttr('objectType') === 'row') {
        return getRowUnionBBoxInLayer(node, ml);
    }
    return node.getClientRect({ skipStroke: false, relativeTo: ml });
}

/** Axis-aligned union of several placed objects in mainLayer coordinates. */
export function getUnionBBoxLayer(nodes) {
    if (!nodes?.length) {
        return null;
    }
    let minX = Infinity;
    let minY = Infinity;
    let maxX = -Infinity;
    let maxY = -Infinity;
    for (const n of nodes) {
        const b = getPlacedObjectBBoxInLayer(n);
        if (!b) {
            continue;
        }
        minX = Math.min(minX, b.x);
        minY = Math.min(minY, b.y);
        maxX = Math.max(maxX, b.x + b.width);
        maxY = Math.max(maxY, b.y + b.height);
    }
    if (minX === Infinity) {
        return null;
    }
    return { x: minX, y: minY, width: maxX - minX, height: maxY - minY };
}

/** Stage-space AABB for marquee / overlap tests (accounts for layer pan/zoom). */
export function getPlacedObjectBBoxInStage(node) {
    const layerBox = getPlacedObjectBBoxInLayer(node);
    const ml = store.mainLayer;
    const st = store.stage;
    if (!layerBox || !ml || !st) {
        return node.getClientRect({ relativeTo: st });
    }
    const sx = ml.scaleX();
    const sy = ml.scaleY();
    const p = ml.position();
    return {
        x: layerBox.x * sx + p.x,
        y: layerBox.y * sy + p.y,
        width: layerBox.width * sx,
        height: layerBox.height * sy,
    };
}

export function clampGroupToRoom(group) {
    const room = getRoomRectLayer();
    const ml = store.mainLayer;
    if (!ml || !group.getAttr?.('objectType')) {
        return;
    }

    for (let iter = 0; iter < 16; iter += 1) {
        const bbox = getPlacedObjectBBoxInLayer(group);
        if (!bbox || !Number.isFinite(bbox.width)) {
            break;
        }
        let dx = 0;
        let dy = 0;

        if (bbox.width > room.width) {
            dx = room.x - bbox.x;
        } else {
            if (bbox.x < room.x) {
                dx = room.x - bbox.x;
            } else if (bbox.x + bbox.width > room.x + room.width) {
                dx = room.x + room.width - (bbox.x + bbox.width);
            }
        }

        if (bbox.height > room.height) {
            dy = room.y - bbox.y;
        } else {
            if (bbox.y < room.y) {
                dy = room.y - bbox.y;
            } else if (bbox.y + bbox.height > room.y + room.height) {
                dy = room.y + room.height - (bbox.y + bbox.height);
            }
        }

        if (dx === 0 && dy === 0) {
            break;
        }
        group.x(group.x() + dx);
        group.y(group.y() + dy);
    }
}

/**
 * Konva dragBoundFunc: proposed position in parent (mainLayer) coordinates.
 */
export function getClampedLayerPositionForGroup(group, pos) {
    const ox = group.x();
    const oy = group.y();
    group.position(pos);
    clampGroupToRoom(group);
    const out = { x: group.x(), y: group.y() };
    group.position({ x: ox, y: oy });
    return out;
}
