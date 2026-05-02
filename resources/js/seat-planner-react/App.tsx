import { useState, useEffect, useCallback, useRef } from 'react';
import { Settings } from 'lucide-react';
import GridCanvas from './components/GridCanvas';
import FurniturePalette from './components/FurniturePalette';
import DimensionSettings from './components/DimensionSettings';
import PropertiesSidebar from './components/PropertiesSidebar';
import type { FurnitureTemplate, FurnitureItem, ShapePlacementDefaults } from './types/furniture';
import { supabase, isSupabaseConfigured } from './lib/supabase';
import { buildLaravelSeatLayoutPayload } from './buildLayoutPayload';
import { showToast } from '../toast.js';

export type LaravelEmbedProps = {
    saveUrl: string;
    publishUrl: string;
    readOnly: boolean;
    csrfToken: string;
    ticketTypes: Array<{ id: string; name: string; color_hex?: string }>;
    initialLayout: Record<string, unknown> | null;
};

function parseInitialFurniture(layout: Record<string, unknown> | null): FurnitureItem[] {
    if (!layout || !Array.isArray(layout.reactFurniture)) {
        return [];
    }
    return layout.reactFurniture as FurnitureItem[];
}

type AppProps = {
    laravelEmbed?: LaravelEmbedProps;
};

function emitSeatPlannerProgress(percent: number, message?: string) {
    window.dispatchEvent(
        new CustomEvent('seat-planner:progress', {
            detail: {
                percent: Math.max(0, Math.min(100, Math.round(percent))),
                message: typeof message === 'string' ? message : '',
            },
        }),
    );
}

function App(props: AppProps) {
    const { laravelEmbed } = props;
    const [floorPlan, setFloorPlan] = useState<{
        id: string;
        width: number;
        height: number;
    } | null>(null);
    const [draggedTemplate, setDraggedTemplate] = useState<FurnitureTemplate | null>(null);
    const [showSettings, setShowSettings] = useState(false);
    const [placementMode, setPlacementMode] = useState<
        | 'none'
        | 'single'
        | 'row'
        | 'custom-row'
        | 'multi-row'
        | 'marquee'
        | 'shape-circle'
        | 'shape-square'
        | 'shape-triangle'
        | 'shape-rectangle'
        | 'text'
    >('none');
    const [shapePlacementDefaults, setShapePlacementDefaults] = useState<ShapePlacementDefaults>({
        circleDiameter: 3,
        squareSide: 3,
        triangleBase: 3,
        rectWidth: 5,
        rectHeight: 2.5,
    });
    const [rowChairCount, setRowChairCount] = useState<number | null>(null);
    const [sidebarSelectedItem, setSidebarSelectedItem] = useState<FurnitureItem | null>(null);
    const [sidebarGroupItems, setSidebarGroupItems] = useState<FurnitureItem[]>([]);
    const [furnitureRefreshKey, setFurnitureRefreshKey] = useState(0);
    const [selectedId, setSelectedId] = useState<string | null>(null);
    const [selectedIndividualId, setSelectedIndividualId] = useState<string | null>(null);
    const [multiSelectedRowItems, setMultiSelectedRowItems] = useState<FurnitureItem[]>([]);
    const [multiSelectedAllItems, setMultiSelectedAllItems] = useState<FurnitureItem[]>([]);
    const [saveBusy, setSaveBusy] = useState(false);
    const [publishBusy, setPublishBusy] = useState(false);

    const gridApiRef = useRef<{
        getFurniture: () => FurnitureItem[];
        patchItems: (ids: string[], partial: Partial<FurnitureItem>) => void;
    } | null>(null);

    const registerGridApi = useCallback(
        (api: {
            getFurniture: () => FurnitureItem[];
            patchItems: (ids: string[], partial: Partial<FurnitureItem>) => void;
        }) => {
            gridApiRef.current = api;
        },
        [],
    );

    const patchItemsFromSidebar = useCallback((ids: string[], partial: Partial<FurnitureItem>) => {
        const api = gridApiRef.current;
        if (!api) {
            return;
        }
        api.patchItems(ids, partial);
        setSidebarSelectedItem((prev) => {
            if (!prev) {
                return prev;
            }
            if (!ids.includes(prev.id)) {
                return prev;
            }
            return { ...prev, ...partial };
        });
    }, []);

    const initialFurniture = useRef(parseInitialFurniture(laravelEmbed?.initialLayout ?? null));

    useEffect(() => {
        emitSeatPlannerProgress(12, 'Initializing workspace');
    }, []);

    useEffect(() => {
        if (!floorPlan) {
            return;
        }
        emitSeatPlannerProgress(100, 'Ready');
        window.dispatchEvent(new CustomEvent('seat-planner:ready'));
    }, [floorPlan]);

    useEffect(() => {
        emitSeatPlannerProgress(22, 'Reading event configuration');
        if (laravelEmbed) {
            const layout = laravelEmbed.initialLayout;
            const rw = Number(layout?.roomWidth) || 90;
            const rh = Number(layout?.roomHeight) || 90;
            emitSeatPlannerProgress(68, 'Preparing canvas');
            setFloorPlan({
                id: 'laravel-event',
                width: rw,
                height: rh,
            });
            return;
        }

        if (!isSupabaseConfigured) {
            emitSeatPlannerProgress(64, 'Preparing local workspace');
            setFloorPlan({
                id: 'temp-local-id',
                width: 90,
                height: 90,
            });
            return;
        }

        const createDefaultFloorPlan = async () => {
            emitSeatPlannerProgress(38, 'Connecting workspace');
            const { data, error } = await supabase
                .from('floor_plans')
                .insert({
                    width: 90,
                    height: 90,
                    name: "Floor Plan 90' × 90'",
                })
                .select()
                .single();

            if (error) {
                console.error('Error creating floor plan:', error);
                emitSeatPlannerProgress(100, 'Failed to initialize');
                return;
            }

            if (data) {
                emitSeatPlannerProgress(78, 'Finalizing layout');
                setFloorPlan({
                    id: data.id,
                    width: data.width,
                    height: data.height,
                });
            }
        };

        createDefaultFloorPlan();
    }, [laravelEmbed]);

    const handleFurnitureDragStart = (template: FurnitureTemplate) => {
        setDraggedTemplate(template);
    };

    const handleActivatePlacementMode = (
        mode:
            | 'single'
            | 'row'
            | 'custom-row'
            | 'multi-row'
            | 'marquee'
            | 'shape-circle'
            | 'shape-square'
            | 'shape-triangle'
            | 'shape-rectangle'
            | 'text',
        chairCount?: number,
    ) => {
        setPlacementMode(mode);
        setRowChairCount(chairCount ?? null);
    };

    const handleDeactivatePlacementMode = () => {
        setPlacementMode('none');
        setRowChairCount(null);
    };

    const handleSelectionChange = useCallback(
        (
            selectedItem: FurnitureItem | null,
            groupItems: FurnitureItem[],
            itemSelectedId: string | null,
            itemSelectedIndividualId: string | null,
        ) => {
            setSelectedId(itemSelectedId);
            setSelectedIndividualId(itemSelectedIndividualId);
            if (
                selectedItem &&
                (selectedItem.type === 'row' ||
                    selectedItem.type === 'table' ||
                    selectedItem.type === 'chair' ||
                    selectedItem.type === 'shape' ||
                    selectedItem.type === 'text')
            ) {
                setSidebarSelectedItem(selectedItem);
                setSidebarGroupItems(
                    selectedItem.type === 'row' || selectedItem.type === 'table' ? groupItems : [],
                );
            } else {
                setSidebarSelectedItem(null);
                setSidebarGroupItems([]);
            }
        },
        [],
    );

    const handleMultiSelectionChange = useCallback((rowItems: FurnitureItem[], allItems: FurnitureItem[]) => {
        setMultiSelectedRowItems(rowItems);
        setMultiSelectedAllItems(allItems);
        setSidebarSelectedItem(null);
        setSidebarGroupItems([]);
    }, []);

    const handleClearSelection = () => {
        setSelectedId(null);
        setSelectedIndividualId(null);
        setSidebarSelectedItem(null);
        setSidebarGroupItems([]);
        setMultiSelectedRowItems([]);
        setMultiSelectedAllItems([]);
    };

    const handleSidebarUpdate = () => {
        setFurnitureRefreshKey((prev) => prev + 1);
    };

    const handleDimensionUpdate = async (width: number, height: number) => {
        if (!floorPlan) {
            return;
        }

        if (laravelEmbed) {
            setFloorPlan({ ...floorPlan, width, height });
            return;
        }

        const formatDimension = (feet: number): string => {
            const wholeF = Math.floor(feet);
            const inches = Math.round((feet - wholeF) * 12);
            if (inches === 0) {
                return `${wholeF}'`;
            }
            return `${wholeF}'${inches}"`;
        };

        if (isSupabaseConfigured) {
            const { error } = await supabase
                .from('floor_plans')
                .update({
                    width,
                    height,
                    name: `Floor Plan ${formatDimension(width)} × ${formatDimension(height)}`,
                })
                .eq('id', floorPlan.id);

            if (error) {
                console.error('Error updating floor plan:', error);
                return;
            }

            const { data: furnitureItems } = await supabase.from('furniture_items').select('*').eq('floor_plan_id', floorPlan.id);

            if (furnitureItems) {
                for (const item of furnitureItems) {
                    const newX = Math.max(0, Math.min(item.x, width - item.width));
                    const newY = Math.max(0, Math.min(item.y, height - item.height));

                    if (newX !== item.x || newY !== item.y) {
                        await supabase.from('furniture_items').update({ x: newX, y: newY }).eq('id', item.id);
                    }
                }
            }
        }

        setFloorPlan({
            ...floorPlan,
            width,
            height,
        });
    };

    const handleLaravelSave = async () => {
        if (!laravelEmbed?.saveUrl || !floorPlan || laravelEmbed.readOnly) {
            return;
        }
        const api = gridApiRef.current;
        if (!api) {
            return;
        }
        setSaveBusy(true);
        try {
            const furniture = api.getFurniture();
            const payload = buildLaravelSeatLayoutPayload(furniture, floorPlan.width, floorPlan.height);
            const res = await fetch(laravelEmbed.saveUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': laravelEmbed.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ layout: payload }),
            });
            const raw = await res.text();
            let data: Record<string, unknown> = {};
            try {
                data = raw ? (JSON.parse(raw) as Record<string, unknown>) : {};
            } catch {
                data = {};
            }
            if (!res.ok) {
                const msg =
                    typeof data.message === 'string'
                        ? data.message
                        : `Save failed (${res.status})${raw ? `: ${raw.slice(0, 400)}` : ''}`;
                showToast(msg, 'error');
                return;
            }
            showToast(typeof data.message === 'string' ? data.message : 'Layout saved.', 'success');
        } finally {
            setSaveBusy(false);
        }
    };

    const handleLaravelPublish = async () => {
        if (!laravelEmbed?.publishUrl || laravelEmbed.readOnly) {
            return;
        }
        setPublishBusy(true);
        try {
            const res = await fetch(laravelEmbed.publishUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': laravelEmbed.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = (await res.json().catch(() => ({}))) as Record<string, unknown>;
            if (!res.ok) {
                showToast(
                    typeof data.message === 'string' ? data.message : `Publish failed (${res.status})`,
                    'error',
                );
                return;
            }
            if (typeof data.message === 'string') {
                showToast(data.message, 'success');
            }
            if (typeof data.warning === 'string' && data.warning.trim() !== '') {
                showToast(data.warning, 'warning');
            }
        } finally {
            setPublishBusy(false);
        }
    };

    if (!floorPlan) {
        return (
            <div className="flex h-screen items-center justify-center bg-gray-50">
                <div className="text-gray-600">Loading...</div>
            </div>
        );
    }

    const showDemoBanner = !isSupabaseConfigured && !laravelEmbed;

    return (
        <div className="flex h-screen w-full flex-col overflow-hidden">
            {showDemoBanner && (
                <div className="flex-shrink-0 border-b border-yellow-200 bg-yellow-50 px-6 py-2 text-center">
                    <p className="text-sm text-yellow-800">Running in demo mode - Changes will not be saved</p>
                </div>
            )}
            <div className="flex flex-shrink-0 items-center gap-4 border-b border-gray-200 bg-white px-4 py-2">
                <h1 className="text-lg font-bold text-gray-800">Floor Plan Designer</h1>
                <button
                    type="button"
                    onClick={() => setShowSettings(true)}
                    className="flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-gray-100 px-3 py-1.5 text-sm text-gray-700 transition hover:bg-gray-200"
                >
                    <Settings className="h-3.5 w-3.5" />
                    Dimensions
                </button>
                {laravelEmbed && (
                    <button
                        type="button"
                        disabled={Boolean(laravelEmbed.readOnly) || publishBusy}
                        onClick={() => void handleLaravelPublish()}
                        className="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-800 hover:bg-gray-50 disabled:opacity-50"
                    >
                        {publishBusy ? 'Publishing…' : 'Publish map'}
                    </button>
                )}
            </div>
            <div className="flex min-h-0 flex-1 overflow-hidden">
                <FurniturePalette
                    onDragStart={handleFurnitureDragStart}
                    onActivatePlacementMode={handleActivatePlacementMode}
                    onDeactivatePlacementMode={handleDeactivatePlacementMode}
                    placementMode={placementMode}
                    rowChairCount={rowChairCount}
                    shapePlacementDefaults={shapePlacementDefaults}
                    onShapePlacementDefaultsChange={(patch) =>
                        setShapePlacementDefaults((prev) => ({ ...prev, ...patch }))
                    }
                />
                <div className="min-w-0 flex-1 overflow-hidden">
                    <GridCanvas
                        width={floorPlan.width}
                        height={floorPlan.height}
                        refreshKey={furnitureRefreshKey}
                        floorPlanId={floorPlan.id}
                        draggedTemplate={draggedTemplate}
                        onTemplatePlaced={() => setDraggedTemplate(null)}
                        placementMode={placementMode}
                        rowChairCount={rowChairCount}
                        onDeactivatePlacementMode={handleDeactivatePlacementMode}
                        onSelectionChange={handleSelectionChange}
                        onMultiSelectionChange={handleMultiSelectionChange}
                        selectedId={selectedId}
                        selectedIndividualId={selectedIndividualId}
                        onClearSelection={handleClearSelection}
                        laravelMode={Boolean(laravelEmbed)}
                        initialFurnitureFromHost={initialFurniture.current}
                        onRegisterApi={registerGridApi}
                        onLaravelSave={laravelEmbed ? handleLaravelSave : undefined}
                        laravelSaveBusy={saveBusy}
                        laravelReadOnly={Boolean(laravelEmbed?.readOnly)}
                        shapePlacementDefaults={shapePlacementDefaults}
                    />
                </div>
                {(sidebarSelectedItem || multiSelectedRowItems.length > 0) && (
                    <PropertiesSidebar
                        selectedItem={sidebarSelectedItem}
                        groupItems={sidebarGroupItems}
                        multiSelectedRowItems={multiSelectedRowItems}
                        multiSelectedAllItems={multiSelectedAllItems}
                        onClose={handleClearSelection}
                        onUpdate={handleSidebarUpdate}
                        patchItems={patchItemsFromSidebar}
                        ticketTypes={laravelEmbed?.ticketTypes}
                    />
                )}
            </div>
            {showSettings && (
                <DimensionSettings
                    currentWidth={floorPlan.width}
                    currentHeight={floorPlan.height}
                    onUpdate={handleDimensionUpdate}
                    onClose={() => setShowSettings(false)}
                />
            )}
        </div>
    );
}

export default App;
