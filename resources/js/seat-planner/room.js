import Konva from 'konva';
import { store } from './store.js';
import { DOT_COLOR, DOT_RADIUS, DOT_SPACING, FOOT_TO_PX } from './constants.js';

/** Cap dot count so refresh/hydrate stays responsive (large rooms were freezing the tab). */
const MAX_GRID_DOTS = 2800;

/**
 * @param {number} roomPxW
 * @param {number} roomPxH
 */
export function getGridDotSpacing(roomPxW, roomPxH) {
    const area = roomPxW * roomPxH;
    if (!Number.isFinite(area) || area <= 0) {
        return DOT_SPACING;
    }
    const minS = Math.sqrt(area / MAX_GRID_DOTS);
    const snapped = Math.ceil(minS / 4) * 4;
    return Math.max(DOT_SPACING, snapped);
}

/**
 * Removes named room graphics so the room can be redrawn at a new size.
 */
export function clearRoomGraphics(layer) {
    layer.find('.room-bg').forEach((n) => n.destroy());
    layer.find('.grid-dot').forEach((n) => n.destroy());
}

/**
 * Draws white room rect + dot grid in layer coordinates (bottom of stack).
 */
export function drawRoom(layer) {
    const { roomWidth, roomHeight } = store;
    const roomPxW = roomWidth * FOOT_TO_PX;
    const roomPxH = roomHeight * FOOT_TO_PX;

    const roomRect = new Konva.Rect({
        x: 0,
        y: 0,
        width: roomPxW,
        height: roomPxH,
        fill: '#ffffff',
        stroke: '#cccccc',
        strokeWidth: 1,
        shadowColor: 'rgba(0,0,0,0.1)',
        shadowBlur: 8,
        shadowOffsetX: 2,
        shadowOffsetY: 2,
        name: 'room-bg',
        listening: true,
    });
    layer.add(roomRect);

    const spacing = getGridDotSpacing(roomPxW, roomPxH);
    for (let x = spacing; x < roomPxW; x += spacing) {
        for (let y = spacing; y < roomPxH; y += spacing) {
            layer.add(
                new Konva.Circle({
                    x,
                    y,
                    radius: DOT_RADIUS,
                    fill: DOT_COLOR,
                    listening: false,
                    name: 'grid-dot',
                }),
            );
        }
    }

    roomRect.moveToBottom();
    layer.find('.grid-dot').forEach((d) => d.moveToBottom());
    roomRect.moveToBottom();
}
