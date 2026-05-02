/**
 * In-memory seat planner state. Layout snapshots persist via Save / auto-save to `venue_layouts.draft_json`.
 */
export const store = {
    stage: null,
    mainLayer: null,
    selectionLayer: null,

    /** @type {import('konva').Group | null} */
    selectedNode: null,
    /** All currently selected placed objects (marquee / multi-select). */
    selectedNodes: [],
    objects: [],

    roomWidth: 90,
    roomHeight: 90,
    zoomLevel: 0.02,

    /** Current sidebar tab id: select | marquee | rows | tables | text | shapes | tags */
    activeSidebarTab: 'rows',

    /**
     * Placement tool from sidebar, e.g. { type, subtype, seats, tableDiameter, tableW, tableH }
     * null when using select / special modes.
     */
    activeTool: null,

    /** null | 'multiRow' | 'customRow' */
    placementMode: null,

    /** When true, advanced tools should not run */
    suppressPlacementClick: false,

    /** Published seat map: no editing, saving, or republishing */
    readOnly: false,

    /** After marquee selection, skip one stage `click` so the floor click does not deselect. */
    suppressNextStageClick: false,

    /** After any marquee gesture (select/marquee tab), skip one placement `click`. */
    suppressPlacementAfterMarquee: false,
};
