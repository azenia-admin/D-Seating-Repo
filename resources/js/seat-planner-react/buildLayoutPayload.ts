import type { FurnitureItem } from './types/furniture';
import { buildKonvaChildrenFromReactFurniture } from './react-furniture-konva-bridge';

/**
 * Payload written to `venue_layouts.draft_json` / `published_json`.
 * `reactFurniture` is the React editor source of truth; `children` are Konva nodes for the public map viewer.
 */
export function buildLaravelSeatLayoutPayload(
    furniture: FurnitureItem[],
    roomWidth: number,
    roomHeight: number,
): Record<string, unknown> {
    const children = buildKonvaChildrenFromReactFurniture(furniture, roomWidth, roomHeight);
    return {
        layoutVersion: 1,
        roomWidth,
        roomHeight,
        layerX: 0,
        layerY: 0,
        scaleX: 0.02,
        scaleY: 0.02,
        editor: 'react',
        reactFurniture: furniture,
        children,
    };
}
