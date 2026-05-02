<?php

namespace App\Services;

use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use App\Models\VenueLayout;
use App\Models\VenueSeat;
use App\Support\SeatMapPalette;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeatPlannerLayoutService
{
    /**
     * Validate row section labels in a layout payload.
     * Returns null when valid, otherwise a human-readable error message.
     *
     * @param  array<string, mixed>  $layout
     */
    public function validateRowSectionLabelsInLayout(array $layout): ?string
    {
        $items = $layout['reactFurniture'] ?? null;
        if (! is_array($items)) {
            // Legacy snapshots without reactFurniture are not blocked by this rule.
            return null;
        }

        $rows = array_values(array_filter($items, static fn ($it) => is_array($it) && (($it['type'] ?? null) === 'row')));
        if ($rows === []) {
            return null;
        }

        $normalizedLabels = [];
        foreach ($rows as $row) {
            $raw = $row['section_label'] ?? ($row['sectionLabel'] ?? null);
            $label = is_string($raw) ? trim($raw) : '';
            if ($label === '') {
                return 'Section name is required for every row before saving.';
            }
            $normalizedLabels[mb_strtolower($label)] = true;
        }

        // Single-room layouts (same section label repeated across multiple rows) are always valid.
        if (count($normalizedLabels) <= 1) {
            return null;
        }

        $seen = [];
        $dupes = [];
        foreach ($rows as $row) {
            $raw = $row['section_label'] ?? ($row['sectionLabel'] ?? null);
            $label = is_string($raw) ? trim($raw) : '';
            $key = mb_strtolower($label);
            $signature = $this->sectionSettingsSignatureForRow($row);
            if (isset($seen[$key]) && $seen[$key] !== $signature) {
                $dupes[$key] = $label;
            } else {
                $seen[$key] = $signature;
            }
        }

        if ($dupes !== []) {
            return 'Section names must be unique. Duplicate section: '.implode(', ', array_values($dupes)).'.';
        }

        return null;
    }

    /**
     * Count sellable seats from an in-memory layout payload.
     *
     * @param  array<string, mixed>  $layout
     */
    public function countSeatsInLayoutArray(array $layout): int
    {
        $items = $layout['reactFurniture'] ?? null;
        if (! is_array($items)) {
            return $this->countSeatsInLayoutJson(json_encode($layout));
        }

        $count = 0;
        foreach ($items as $item) {
            if (is_array($item) && (($item['type'] ?? null) === 'chair')) {
                $count++;
            }
        }

        return $count;
    }

    public function validateRowSectionLabelsInLayoutJson(?string $json): ?string
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return null;
        }

        return $this->validateRowSectionLabelsInLayout($decoded);
    }

    /**
     * Require at least one named section in the layout before publish.
     */
    public function hasAtLeastOneSectionInLayoutJson(?string $json): bool
    {
        if ($json === null || trim($json) === '') {
            return false;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return false;
        }

        $items = $decoded['reactFurniture'] ?? null;
        if (is_array($items)) {
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $type = $item['type'] ?? null;
                if (! in_array($type, ['row', 'table'], true)) {
                    continue;
                }
                $raw = $item['section_label'] ?? ($item['sectionLabel'] ?? null);
                $label = is_string($raw) ? trim($raw) : '';
                if ($label !== '') {
                    return true;
                }
            }

            return false;
        }

        $children = $decoded['children'] ?? null;
        if (! is_array($children)) {
            return false;
        }

        foreach ($children as $group) {
            if (! is_array($group)) {
                continue;
            }
            $attrs = $group['attrs'] ?? [];
            if (! is_array($attrs)) {
                continue;
            }
            $objectType = $attrs['objectType'] ?? null;
            if (! in_array($objectType, ['row', 'table'], true)) {
                continue;
            }
            $raw = $attrs['section_label'] ?? ($attrs['sectionLabel'] ?? null);
            $label = is_string($raw) ? trim($raw) : '';
            if ($label !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function sectionSettingsSignatureForRow(array $row): string
    {
        $sectionShape = [
            'ticket_type' => (string) ($row['ticket_type'] ?? ''),
            'row_label_format' => (string) ($row['row_label_format'] ?? ''),
            'row_label_start_at' => (int) ($row['row_label_start_at'] ?? 1),
            'row_label_direction' => (string) ($row['row_label_direction'] ?? ''),
            'row_label_position' => (string) ($row['row_label_position'] ?? ''),
            'row_displayed_type' => (string) ($row['row_displayed_type'] ?? ''),
            'row_label_enabled' => (bool) ($row['row_label_enabled'] ?? false),
            'seat_label_format' => (string) ($row['seat_label_format'] ?? ''),
            'seat_label_start_at' => (int) ($row['seat_label_start_at'] ?? 1),
            'seat_label_dir' => (string) ($row['seat_label_dir'] ?? ''),
            'seat_displayed_type' => (string) ($row['seat_displayed_type'] ?? ''),
            'seat_label_enabled' => (bool) ($row['seat_label_enabled'] ?? false),
        ];

        return json_encode($sectionShape, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    public function getOrCreateLayout(Event $event): VenueLayout
    {
        return VenueLayout::query()->firstOrCreate(
            ['event_id' => $event->id],
            [
                'canvas_width_ft' => 90,
                'canvas_height_ft' => 90,
                'has_unpublished_changes' => false,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public function saveDraft(Event $event, array $layout): VenueLayout
    {
        return DB::transaction(function () use ($event, $layout): VenueLayout {
            $record = $this->getOrCreateLayout($event);

            $w = (float) ($layout['roomWidth'] ?? $record->canvas_width_ft);
            $h = (float) ($layout['roomHeight'] ?? $record->canvas_height_ft);

            $record->draft_json = json_encode($layout, JSON_THROW_ON_ERROR);
            $record->canvas_width_ft = $w;
            $record->canvas_height_ft = $h;
            $record->last_saved_at = now();

            if ($record->published_json !== null) {
                $record->has_unpublished_changes = true;
            }

            $record->save();

            return $record;
        });
    }

    public function publishDraft(Event $event, ?User $user = null): VenueLayout
    {
        return DB::transaction(function () use ($event, $user): VenueLayout {
            $record = $this->getOrCreateLayout($event);

            if ($record->draft_json === null || $record->draft_json === '') {
                $record->published_json = null;
                $record->published_at = null;
                $record->published_by = null;
                $record->has_unpublished_changes = false;
                $record->save();

                return $record;
            }

            $record->published_json = $record->draft_json;
            $record->published_at = now();
            $record->published_by = $user?->getAuthIdentifier();
            $record->has_unpublished_changes = false;
            $record->is_locked = true;
            $record->save();

            // Sync venue_seats from the published snapshot
            if ($record->published_json) {
                $this->syncVenueSeats($record, (string) $record->published_json);
                $seatCount = (int) $record->seats()->count();
                if ($seatCount > 0) {
                    Event::query()->whereKey($event->id)->update(['capacity' => $seatCount]);
                }
            }

            return $record;
        });
    }

    /**
     * Count sellable seats represented in a Konva layout JSON snapshot (draft or published).
     */
    public function countSeatsInLayoutJson(?string $json): int
    {
        if ($json === null || trim($json) === '') {
            return 0;
        }

        return count($this->extractSeatsFromJson($json, '00000000-0000-0000-0000-000000000000'));
    }

    /**
     * Seats missing a ticket type assignment (cannot be sold until assigned).
     */
    public function countSeatsWithMissingTicketTypeInLayoutJson(?string $json): int
    {
        if ($json === null || trim($json) === '') {
            return 0;
        }

        $n = 0;
        foreach ($this->extractSeatsFromJson($json, '00000000-0000-0000-0000-000000000000') as $seat) {
            if (($seat['ticket_type_id'] ?? null) === null) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * Distinct ticket type UUIDs referenced on rows/tables in the layout JSON.
     *
     * @return list<string>
     */
    public function listTicketTypeIdsUsedInLayoutJson(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $ids = [];
        foreach ($this->extractSeatsFromJson($json, '00000000-0000-0000-0000-000000000000') as $seat) {
            $tid = $seat['ticket_type_id'] ?? null;
            if (is_string($tid) && strlen($tid) === 36) {
                $ids[$tid] = true;
            }
        }

        return array_keys($ids);
    }

    /**
     * All seat_ref values represented in the layout (Konva children or reactFurniture).
     *
     * @return list<string>
     */
    public function extractSeatRefsFromLayoutJson(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $refs = [];
        foreach ($this->extractSeatsFromJson($json, '00000000-0000-0000-0000-000000000000') as $seat) {
            $r = (string) ($seat['seat_ref'] ?? '');
            if ($r !== '') {
                $refs[] = $r;
            }
        }

        return $refs;
    }

    /**
     * Clear draft layout and all venue seat rows after the organizer confirms a capacity change.
     */
    public function clearBuilderProgressForCapacityChange(Event $event): void
    {
        DB::transaction(function () use ($event): void {
            $record = VenueLayout::query()->where('event_id', $event->id)->first();
            if (! $record) {
                return;
            }

            $record->draft_json = null;
            if ($record->published_json !== null && trim((string) $record->published_json) !== '') {
                $record->has_unpublished_changes = true;
            }
            $record->last_saved_at = now();
            $record->save();

            $record->seats()->delete();
        });
    }

    /**
     * Extract individual seat data from the Konva JSON layout.
     *
     * @return list<array<string, mixed>>
     */
    private function extractSeatsFromJson(string $json, string $layoutId): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return [];
        }

        if (! empty($decoded['reactFurniture']) && is_array($decoded['reactFurniture'])) {
            return $this->extractSeatsFromReactFurniture($decoded['reactFurniture'], $layoutId);
        }

        $children = $decoded['children'] ?? [];
        if (! is_array($children)) {
            return [];
        }

        $seats = [];
        $now = now()->toDateTimeString();

        foreach ($children as $group) {
            if (! is_array($group)) {
                continue;
            }

            $attrs = $group['attrs'] ?? [];
            $objectType = $attrs['objectType'] ?? null;

            if (! in_array($objectType, ['row', 'table'], true)) {
                continue;
            }

            $groupId = (string) ($attrs['id'] ?? '');
            if ($groupId === '') {
                continue;
            }

            $groupX = (float) ($attrs['x'] ?? 0);
            $groupY = (float) ($attrs['y'] ?? 0);
            $ticketTypeId = $this->ticketTypeIdFromKonvaGroupAttrs($attrs);

            $groupChildren = $group['children'] ?? [];
            if (! is_array($groupChildren)) {
                continue;
            }

            if ($objectType === 'row') {
                $seatUnits = array_values(array_filter($groupChildren, static function ($child) {
                    return is_array($child) && ($child['attrs']['name'] ?? ($child['name'] ?? '')) === 'seat-unit';
                }));

                foreach ($seatUnits as $position => $seatUnit) {
                    $unitAttrs = $seatUnit['attrs'] ?? [];
                    $seats[] = [
                        'id' => (string) Str::uuid(),
                        'venue_layout_id' => $layoutId,
                        'seat_ref' => $groupId.'-'.$position,
                        'seat_number' => (string) ($position + 1),
                        'x_pos' => $groupX + (float) ($unitAttrs['x'] ?? 0),
                        'y_pos' => $groupY + (float) ($unitAttrs['y'] ?? 0),
                        'ticket_type_id' => $ticketTypeId,
                        'status' => 'available',
                        'is_open_space' => false,
                        'venue_object_id' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            } elseif ($objectType === 'table') {
                // Tables: drill into child named 'table-chairs', then iterate its children
                $chairsGroup = null;
                foreach ($groupChildren as $child) {
                    if (! is_array($child)) {
                        continue;
                    }
                    $childName = $child['attrs']['name'] ?? ($child['name'] ?? '');
                    if ($childName === 'table-chairs') {
                        $chairsGroup = $child;
                        break;
                    }
                }

                $chairChildren = $chairsGroup ? ($chairsGroup['children'] ?? []) : $groupChildren;

                $position = 0;
                foreach ($chairChildren as $chair) {
                    if (! is_array($chair)) {
                        continue;
                    }
                    $chairAttrs = $chair['attrs'] ?? [];
                    $seats[] = [
                        'id' => (string) Str::uuid(),
                        'venue_layout_id' => $layoutId,
                        'seat_ref' => $groupId.'-'.$position,
                        'seat_number' => (string) ($position + 1),
                        'x_pos' => $groupX + (float) ($chairAttrs['x'] ?? 0),
                        'y_pos' => $groupY + (float) ($chairAttrs['y'] ?? 0),
                        'ticket_type_id' => $ticketTypeId,
                        'status' => 'available',
                        'is_open_space' => false,
                        'venue_object_id' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $position++;
                }
            }
        }

        return $seats;
    }

    /**
     * @param  array<string, mixed>  $attrs
     */
    private function ticketTypeIdFromKonvaGroupAttrs(array $attrs): ?string
    {
        foreach (['ticket_type', 'category'] as $key) {
            $v = $attrs[$key] ?? null;
            if (is_string($v) && strlen($v) === 36) {
                return $v;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function ticketTypeIdFromReactRowOrTable(array $item): ?string
    {
        foreach (['ticket_type', 'category'] as $key) {
            $v = $item[$key] ?? null;
            if (is_string($v) && strlen($v) === 36) {
                return $v;
            }
        }

        return null;
    }

    /**
     * Extract seats from the React floor planner payload (`reactFurniture` array, coordinates in feet).
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function extractSeatsFromReactFurniture(array $items, string $layoutId): array
    {
        $ftToPx = 10.0;
        $seats = [];
        $now = now()->toDateTimeString();

        $rows = [];
        $tables = [];
        $chairsByGroup = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $type = $item['type'] ?? '';
            $id = (string) ($item['id'] ?? '');
            $gid = isset($item['group_id']) && is_string($item['group_id']) ? $item['group_id'] : null;

            if ($type === 'row' && $id !== '') {
                $rows[$id] = $item;
            } elseif ($type === 'table' && $id !== '' && $gid) {
                $tables[$id] = $item;
            } elseif ($type === 'chair' && $gid) {
                $chairsByGroup[$gid][] = $item;
            }
        }

        foreach ($rows as $rowId => $row) {
            $gid = isset($row['group_id']) && is_string($row['group_id']) ? $row['group_id'] : null;
            if (! $gid || empty($chairsByGroup[$gid])) {
                continue;
            }
            $ticketTypeId = $this->ticketTypeIdFromReactRowOrTable($row);

            $list = $chairsByGroup[$gid];
            usort($list, static function ($a, $b) {
                $ax = (float) ($a['x'] ?? 0) + (float) ($a['width'] ?? 0) / 2;
                $bx = (float) ($b['x'] ?? 0) + (float) ($b['width'] ?? 0) / 2;
                if (abs($ax - $bx) > 0.0001) {
                    return $ax <=> $bx;
                }

                return ((float) ($a['y'] ?? 0) + (float) ($a['height'] ?? 0) / 2)
                    <=> ((float) ($b['y'] ?? 0) + (float) ($b['height'] ?? 0) / 2);
            });

            foreach (array_values($list) as $position => $chair) {
                $cx = (float) ($chair['x'] ?? 0) + (float) ($chair['width'] ?? 0) / 2;
                $cy = (float) ($chair['y'] ?? 0) + (float) ($chair['height'] ?? 0) / 2;
                $seats[] = [
                    'id' => (string) Str::uuid(),
                    'venue_layout_id' => $layoutId,
                    'seat_ref' => $rowId.'-'.$position,
                    'seat_number' => (string) ($position + 1),
                    'x_pos' => $cx * $ftToPx,
                    'y_pos' => $cy * $ftToPx,
                    'ticket_type_id' => $ticketTypeId,
                    'status' => 'available',
                    'is_open_space' => false,
                    'venue_object_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach ($tables as $tableId => $table) {
            $gid = isset($table['group_id']) && is_string($table['group_id']) ? $table['group_id'] : null;
            if (! $gid || empty($chairsByGroup[$gid])) {
                continue;
            }
            $ticketTypeId = $this->ticketTypeIdFromReactRowOrTable($table);

            $list = $chairsByGroup[$gid];
            $tcX = (float) ($table['x'] ?? 0) + (float) ($table['width'] ?? 0) / 2;
            $tcY = (float) ($table['y'] ?? 0) + (float) ($table['height'] ?? 0) / 2;

            usort($list, static function ($a, $b) use ($tcX, $tcY) {
                $ax = (float) ($a['x'] ?? 0) + (float) ($a['width'] ?? 0) / 2;
                $ay = (float) ($a['y'] ?? 0) + (float) ($a['height'] ?? 0) / 2;
                $bx = (float) ($b['x'] ?? 0) + (float) ($b['width'] ?? 0) / 2;
                $by = (float) ($b['y'] ?? 0) + (float) ($b['height'] ?? 0) / 2;
                $angleA = atan2($ay - $tcY, $ax - $tcX);
                $angleB = atan2($by - $tcY, $bx - $tcX);

                return $angleA <=> $angleB;
            });

            foreach (array_values($list) as $position => $chair) {
                $cx = (float) ($chair['x'] ?? 0) + (float) ($chair['width'] ?? 0) / 2;
                $cy = (float) ($chair['y'] ?? 0) + (float) ($chair['height'] ?? 0) / 2;
                $seats[] = [
                    'id' => (string) Str::uuid(),
                    'venue_layout_id' => $layoutId,
                    'seat_ref' => $tableId.'-'.$position,
                    'seat_number' => (string) ($position + 1),
                    'x_pos' => $cx * $ftToPx,
                    'y_pos' => $cy * $ftToPx,
                    'ticket_type_id' => $ticketTypeId,
                    'status' => 'available',
                    'is_open_space' => false,
                    'venue_object_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        return $seats;
    }

    /**
     * Build seat_ref → CSS fill as stored on each seat shape in the published Konva JSON.
     * Row/table "Chairs" use group attrs or per-seat node fills; buyer map uses this so colors match the designer.
     *
     * @return array<string, string>
     */
    private function extractSeatDisplayFillsFromJson(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return [];
        }

        $children = $decoded['children'] ?? [];
        if (! is_array($children)) {
            return [];
        }

        $fills = [];

        foreach ($children as $group) {
            if (! is_array($group)) {
                continue;
            }

            $attrs = $group['attrs'] ?? [];
            $objectType = $attrs['objectType'] ?? null;

            if (! in_array($objectType, ['row', 'table'], true)) {
                continue;
            }

            $groupId = (string) ($attrs['id'] ?? '');
            if ($groupId === '') {
                continue;
            }

            $groupChildren = $group['children'] ?? [];
            if (! is_array($groupChildren)) {
                continue;
            }

            $rowFallbackFill = $this->normalizeBuyerDisplayColor(
                isset($attrs['seatFill']) && is_string($attrs['seatFill']) ? $attrs['seatFill'] : null,
            );

            if ($objectType === 'row') {
                $seatUnits = array_values(array_filter($groupChildren, static function ($child) {
                    return is_array($child) && ($child['attrs']['name'] ?? ($child['name'] ?? '')) === 'seat-unit';
                }));

                foreach ($seatUnits as $position => $seatUnit) {
                    $fill = $this->fillFromSeatUnitArray($seatUnit) ?? $rowFallbackFill;
                    if ($fill !== null && $fill !== '') {
                        $fills[$groupId.'-'.$position] = $fill;
                    }
                }
            } elseif ($objectType === 'table') {
                $chairsGroup = null;
                foreach ($groupChildren as $child) {
                    if (! is_array($child)) {
                        continue;
                    }
                    $childName = $child['attrs']['name'] ?? ($child['name'] ?? '');
                    if ($childName === 'table-chairs') {
                        $chairsGroup = $child;
                        break;
                    }
                }

                $chairChildren = $chairsGroup ? ($chairsGroup['children'] ?? []) : $groupChildren;

                $position = 0;
                foreach ($chairChildren as $chair) {
                    if (! is_array($chair)) {
                        continue;
                    }
                    $fill = $this->fillFromSeatUnitArray($chair);
                    if ($fill !== null && $fill !== '') {
                        $fills[$groupId.'-'.$position] = $fill;
                    }
                    $position++;
                }
            }
        }

        return $fills;
    }

    /**
     * @param  array<string, mixed>  $seatUnit
     */
    private function fillFromSeatUnitArray(array $seatUnit): ?string
    {
        $children = $seatUnit['children'] ?? [];
        if (! is_array($children)) {
            return null;
        }

        foreach ($children as $node) {
            if (! is_array($node)) {
                continue;
            }
            $attrs = $node['attrs'] ?? [];
            $nm = $attrs['name'] ?? ($node['name'] ?? '');
            if ($nm === 'seat-label') {
                continue;
            }
            $cls = isset($node['className']) ? (string) $node['className'] : '';
            $isSeatShape = $nm === 'seat'
                || (preg_match('/^(Circle|Rect|Ellipse)$/i', $cls) === 1 && $nm !== 'seat-label');
            if (! $isSeatShape) {
                continue;
            }
            $fill = $attrs['fill'] ?? null;
            if (! is_string($fill) || $fill === '') {
                continue;
            }

            return $this->normalizeBuyerDisplayColor($fill);
        }

        return null;
    }

    private function normalizeBuyerDisplayColor(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $t = trim($value);
        if ($t === '') {
            return null;
        }

        if (preg_match('/^#([0-9A-Fa-f]{6})$/', $t, $m)) {
            return '#'.strtolower($m[1]);
        }

        if (preg_match('/^#([0-9A-Fa-f]{3})$/', $t, $m)) {
            $h = $m[1];

            return '#'.strtolower($h[0].$h[0].$h[1].$h[1].$h[2].$h[2]);
        }

        return $t;
    }

    /**
     * seat_ref → label buyers should see (from Konva text nodes in published JSON).
     *
     * @return array<string, string>
     */
    private function extractSeatDisplayLabelsFromJson(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return [];
        }

        $children = $decoded['children'] ?? [];
        if (! is_array($children)) {
            return [];
        }

        $labels = [];

        foreach ($children as $group) {
            if (! is_array($group)) {
                continue;
            }

            $attrs = $group['attrs'] ?? [];
            $objectType = $attrs['objectType'] ?? null;

            if (! in_array($objectType, ['row', 'table'], true)) {
                continue;
            }

            $groupId = (string) ($attrs['id'] ?? '');
            if ($groupId === '') {
                continue;
            }

            $groupChildren = $group['children'] ?? [];
            if (! is_array($groupChildren)) {
                continue;
            }

            if ($objectType === 'row') {
                $rowPart = $this->textFromRowAxisLabel($group);
                $seatUnits = array_values(array_filter($groupChildren, static function ($child) {
                    return is_array($child) && ($child['attrs']['name'] ?? ($child['name'] ?? '')) === 'seat-unit';
                }));

                foreach ($seatUnits as $position => $seatUnit) {
                    if (! is_array($seatUnit)) {
                        continue;
                    }
                    $seatPart = $this->textFromSeatLabelNode($seatUnit);
                    $labels[$groupId.'-'.$position] = $this->composeSeatBuyerLabel($rowPart, $seatPart, $position);
                }
            } elseif ($objectType === 'table') {
                $tablePart = $this->textFromTableLabel($group);
                $chairsGroup = null;
                foreach ($groupChildren as $child) {
                    if (! is_array($child)) {
                        continue;
                    }
                    $childName = $child['attrs']['name'] ?? ($child['name'] ?? '');
                    if ($childName === 'table-chairs') {
                        $chairsGroup = $child;
                        break;
                    }
                }

                $chairChildren = $chairsGroup ? ($chairsGroup['children'] ?? []) : $groupChildren;

                $position = 0;
                foreach ($chairChildren as $chair) {
                    if (! is_array($chair)) {
                        continue;
                    }
                    $seatPart = $this->textFromSeatLabelNode($chair);
                    $labels[$groupId.'-'.$position] = $this->composeSeatBuyerLabel($tablePart, $seatPart, $position);
                    $position++;
                }
            }
        }

        return $labels;
    }

    /**
     * @param  array<string, mixed>  $seatUnitOrChair
     */
    private function textFromSeatLabelNode(array $seatUnitOrChair): ?string
    {
        return $this->findFirstTextByNodeNames($seatUnitOrChair, ['seat-label', 'seatLabel']);
    }

    /**
     * @param  array<string, mixed>  $rowGroup
     */
    private function textFromRowAxisLabel(array $rowGroup): ?string
    {
        return $this->findFirstTextByNodeNames($rowGroup, ['row-axis-label', 'rowLabel', 'row-label', 'row-axis-title', 'row-title']);
    }

    /**
     * @param  array<string, mixed>  $tableGroup
     */
    private function textFromTableLabel(array $tableGroup): ?string
    {
        return $this->findFirstTextByNodeNames($tableGroup, ['table-label', 'tableLabel', 'table-title', 'tableTitle']);
    }

    private function composeSeatBuyerLabel(?string $area, ?string $seat, int $zeroBasedIndex): string
    {
        $n = (string) ($zeroBasedIndex + 1);
        $area = is_string($area) ? trim($area) : '';
        $seat = is_string($seat) ? trim($seat) : '';

        // Preferred compact style for alpha rows: "A.8" (instead of "A · 8" or "A · Seat 8").
        // Verbose style for numeric/worded rows: "Row 1. Seat 1".
        if ($area !== '') {
            $areaAlpha = preg_match('/^[A-Z]+$/', $area) === 1;

            $seatNum = null;
            if ($seat !== '') {
                if (preg_match('/^\d+$/', $seat) === 1) {
                    $seatNum = $seat;
                } elseif (preg_match('/^Seat\s+(\d+)$/i', $seat, $m) === 1) {
                    $seatNum = (string) $m[1];
                }
            }

            if ($areaAlpha) {
                $use = $seatNum ?? ($seat !== '' ? $seat : $n);
                $use = trim((string) $use);
                if ($use !== '') {
                    return $area.'.'.$use;
                }
            }
        }

        if ($seat !== '') {
            if ($area !== '') {
                // If seat part is just a number, make it explicit for readability.
                $seatText = preg_match('/^\d+$/', $seat) === 1 ? ('Seat '.$seat) : $seat;

                return $area.'. '.$seatText;
            }

            return $seat;
        }

        if ($area !== '') {
            return $area.'. Seat '.$n;
        }

        return 'Seat '.$n;
    }

    /**
     * Find the first node in a Konva-ish JSON tree whose (attrs.name|name) matches,
     * and return its trimmed attrs.text value.
     *
     * @param  array<string, mixed>  $node
     */
    private function findFirstTextByNodeName(array $node, string $targetName): ?string
    {
        $attrs = $node['attrs'] ?? [];
        $nm = is_array($attrs) ? ($attrs['name'] ?? null) : null;
        $nm = is_string($nm) ? $nm : (is_string($node['name'] ?? null) ? $node['name'] : '');

        if ($nm === $targetName) {
            $t = is_array($attrs) ? ($attrs['text'] ?? null) : null;
            if (is_string($t)) {
                $t = trim($t);

                return $t === '' ? null : $t;
            }

            return null;
        }

        $children = $node['children'] ?? null;
        if (! is_array($children)) {
            return null;
        }

        foreach ($children as $child) {
            if (! is_array($child)) {
                continue;
            }
            $found = $this->findFirstTextByNodeName($child, $targetName);
            if ($found !== null && $found !== '') {
                return $found;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $targetNames
     */
    private function findFirstTextByNodeNames(array $node, array $targetNames): ?string
    {
        foreach ($targetNames as $name) {
            $t = $this->findFirstTextByNodeName($node, $name);
            if ($t !== null && $t !== '') {
                return $t;
            }
        }

        return null;
    }

    private function fallbackLabelFromSeatRef(string $ref): string
    {
        // seat_ref is usually "<groupId>-<position>", where groupId may represent a row/table id.
        // When we can, include the group context for a clearer buyer-facing label.
        if (preg_match('/^(.+)-(\d+)$/', $ref, $m)) {
            $group = (string) $m[1];
            $pos = (int) $m[2];
            $seatN = (string) ($pos + 1);

            if (preg_match('/^(row|table)[-_ ]?(\d+)$/i', $group, $gm)) {
                $type = ucfirst(strtolower((string) $gm[1]));
                $n = (string) ((int) $gm[2]);

                return $type.' '.$n.' Seat '.$seatN;
            }

            return $group.' Seat '.$seatN;
        }

        return $ref;
    }

    /**
     * Buyer-facing label when published JSON has no embedded seat/row text nodes.
     */
    private function fallbackBuyerSeatLabel(VenueSeat $seat): string
    {
        $ref = trim((string) ($seat->seat_ref ?? ''));
        if ($ref !== '') {
            return $this->fallbackLabelFromSeatRef($ref);
        }

        $sn = trim((string) ($seat->seat_number ?? ''));
        if ($sn !== '') {
            return 'Seat '.$sn;
        }

        return 'Seat';
    }

    /**
     * venue_seat id → buyer-facing label (parses published JSON once per layout).
     *
     * @param  iterable<VenueSeat>  $seats
     * @return array<string, string>
     */
    public function buyerDisplayLabelsForSeats(iterable $seats): array
    {
        $list = [];
        foreach ($seats as $seat) {
            if ($seat instanceof VenueSeat) {
                $list[] = $seat;
            }
        }

        if ($list === []) {
            return [];
        }

        $byLayoutId = [];
        foreach ($list as $seat) {
            $byLayoutId[(string) $seat->venue_layout_id][] = $seat;
        }

        $out = [];
        foreach ($byLayoutId as $group) {
            $first = $group[0];
            $layout = $first->layout;
            $json = $layout?->published_json;
            $map = (is_string($json) && trim($json) !== '')
                ? $this->extractSeatDisplayLabelsFromJson($json)
                : [];

            // When the published JSON has no row/table label nodes, synthesize stable "Row N · Seat M" labels.
            // IMPORTANT: Row numbers must be stable across the full layout (not just the subset of seats passed in),
            // otherwise "Row 3" can become "Row 1" when filtering to available seats for a ticket type.
            $layoutId = (string) ($first->venue_layout_id ?? '');
            $allSeatsForLayout = $layoutId !== ''
                ? VenueSeat::query()
                    ->where('venue_layout_id', $layoutId)
                    ->get(['seat_ref', 'x_pos', 'y_pos', 'venue_layout_id'])
                : collect();

            $groupStats = [];
            foreach ($allSeatsForLayout as $s) {
                if (! $s instanceof VenueSeat) {
                    continue;
                }
                $ref = (string) ($s->seat_ref ?? '');
                if (preg_match('/^(.+)-(\d+)$/', $ref, $m) !== 1) {
                    continue;
                }
                $gid = (string) $m[1];
                $x = (float) ($s->x_pos ?? 0);
                $y = (float) ($s->y_pos ?? 0);
                if (! isset($groupStats[$gid])) {
                    $groupStats[$gid] = ['min_x' => $x, 'min_y' => $y];
                } else {
                    $groupStats[$gid]['min_x'] = min((float) $groupStats[$gid]['min_x'], $x);
                    $groupStats[$gid]['min_y'] = min((float) $groupStats[$gid]['min_y'], $y);
                }
            }

            $groupIds = array_keys($groupStats);
            usort($groupIds, static function ($a, $b) use ($groupStats) {
                $ay = (float) $groupStats[$a]['min_y'];
                $by = (float) $groupStats[$b]['min_y'];
                if (abs($ay - $by) > 0.0001) {
                    return $ay <=> $by;
                }
                $ax = (float) $groupStats[$a]['min_x'];
                $bx = (float) $groupStats[$b]['min_x'];
                if (abs($ax - $bx) > 0.0001) {
                    return $ax <=> $bx;
                }

                return strnatcasecmp((string) $a, (string) $b);
            });

            $rowIndexByGroupId = [];
            foreach (array_values($groupIds) as $i => $gid) {
                $rowIndexByGroupId[(string) $gid] = (int) $i + 1;
            }

            foreach ($group as $seat) {
                $ref = (string) $seat->seat_ref;
                $mappedLabel = isset($map[$ref]) ? trim((string) $map[$ref]) : '';
                $isGenericSeatOnly = $mappedLabel !== '' && preg_match('/^Seat\\s+\\d+$/i', $mappedLabel) === 1;

                if ($mappedLabel !== '' && ! $isGenericSeatOnly) {
                    $out[(string) $seat->id] = $mappedLabel;

                    continue;
                }

                // Synthesize stable Row/Seat label only when the layout doesn't provide a meaningful label.
                if (preg_match('/^(.+)-(\d+)$/', (string) $ref, $m) === 1) {
                    $gid = (string) $m[1];
                    $pos = (int) $m[2];
                    $rowN = $rowIndexByGroupId[$gid] ?? null;
                    if ($rowN !== null) {
                        $out[(string) $seat->id] = 'Row '.$rowN.'. Seat '.((int) $pos + 1);

                        continue;
                    }
                }

                $out[(string) $seat->id] = $this->fallbackBuyerSeatLabel($seat);
            }
        }

        return $out;
    }

    private function syncVenueSeats(VenueLayout $record, string $json): void
    {
        $incoming = $this->extractSeatsFromJson($json, $record->id);

        if (empty($incoming)) {
            $record->seats()->where('status', 'available')->delete();

            return;
        }

        $incomingRefs = array_column($incoming, 'seat_ref');

        // Upsert in batches.
        // For new rows: all columns are inserted including id, created_at, updated_at.
        // For existing rows: only position/ticket type/seat_number/updated_at are updated.
        // status, held_until, and created_at are never touched on existing rows.
        foreach (array_chunk($incoming, 200) as $chunk) {
            VenueSeat::upsert(
                $chunk,
                uniqueBy: ['venue_layout_id', 'seat_ref'],
                update: ['x_pos', 'y_pos', 'ticket_type_id', 'seat_number', 'updated_at'],
            );
        }

        // Remove only available seats that are no longer in the layout
        $record->seats()
            ->whereNotIn('seat_ref', $incomingRefs)
            ->where('status', 'available')
            ->delete();
    }

    /**
     * @param  list<string>|null  $limitToTicketTypeIds  When set, only these seated ticket types are offered; other seats render blocked.
     * @param  list<string>|null  $accessUnlockedTypeIds  When set, these seated ticket types are treated as purchasable for map purposes (buyer applied an access code).
     * @return array{layout: ?array<string, mixed>, seats: list<array<string, mixed>>, currency: string, hold_expires_minutes: int, ticket_types: list<array<string, mixed>>}
     */
    public function publishedPayloadForBuyers(
        Event $event,
        ?array $limitToTicketTypeIds = null,
        ?array $accessUnlockedTypeIds = null,
    ): array {
        $holdMinutes = (int) config('seating.online_hold_minutes', 15);
        $basePayload = [
            'layout' => null,
            'seats' => [],
            'currency' => 'USD',
            'hold_expires_minutes' => $holdMinutes,
            'ticket_types' => [],
        ];

        $allowedSet = null;
        if (is_array($limitToTicketTypeIds) && $limitToTicketTypeIds !== []) {
            $allowedSet = array_fill_keys(array_map('strval', $limitToTicketTypeIds), true);
        }
        $requirePublicVisibility = $allowedSet === null;
        $unlockIds = is_array($accessUnlockedTypeIds)
            ? array_values(array_filter(array_map('strval', $accessUnlockedTypeIds)))
            : [];

        $ticketTypesQuery = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true);
        if ($allowedSet !== null) {
            $ticketTypesQuery->whereIn('id', array_keys($allowedSet));
        } elseif ($unlockIds !== []) {
            $ticketTypesQuery->where(function ($q) use ($unlockIds) {
                $q->where('visibility', 'public')
                    ->orWhereIn('id', $unlockIds);
            });
        } else {
            $ticketTypesQuery->where('visibility', 'public');
        }
        $now = now();
        $ticketTypes = $ticketTypesQuery
            ->get(['id', 'name', 'max_per_order', 'min_per_order', 'price_cents', 'seat_enabled', 'quantity_total', 'quantity_sold', 'sales_start_at', 'sales_end_at', 'is_active'])
            ->filter(function (TicketType $t) use ($now, $requirePublicVisibility, $unlockIds, $allowedSet): bool {
                if (is_array($allowedSet) && $allowedSet !== [] && ! isset($allowedSet[(string) $t->id])) {
                    return false;
                }
                $reqPub = $requirePublicVisibility;
                if ($unlockIds !== [] && in_array((string) $t->id, $unlockIds, true)) {
                    $reqPub = false;
                }

                return $t->isPurchasableAt($now, $reqPub);
            })
            ->values()
            ->map(fn (TicketType $t) => $t->toArray())
            ->all();

        $layout = $event->venueLayout;
        if (! $layout || $layout->published_json === null || $layout->published_json === '') {
            return array_replace($basePayload, ['ticket_types' => $ticketTypes]);
        }

        $decoded = json_decode((string) $layout->published_json, true);
        if (! is_array($decoded)) {
            return array_replace($basePayload, ['ticket_types' => $ticketTypes]);
        }

        $displayFills = $this->extractSeatDisplayFillsFromJson((string) $layout->published_json);
        $displayLabels = $this->extractSeatDisplayLabelsFromJson((string) $layout->published_json);

        $eventTz = $event->timezone;

        $seats = $layout->seats()
            ->with(['ticketType'])
            ->get(['id', 'seat_ref', 'x_pos', 'y_pos', 'status', 'ticket_type_id', 'is_open_space'])
            ->map(function ($s) use ($displayFills, $displayLabels, $eventTz, $allowedSet, $requirePublicVisibility, $unlockIds) {
                $ref = $s->seat_ref;
                $fillFromLayout = isset($displayFills[$ref]) ? $displayFills[$ref] : null;
                $label = $displayLabels[$ref] ?? $this->fallbackLabelFromSeatRef((string) $ref);

                $tt = $s->ticketType;
                $effectiveStatus = $s->status;
                $salesNote = null;

                if ($allowedSet !== null) {
                    $tid = $tt ? (string) $tt->id : '';
                    if ($tid === '' || ! isset($allowedSet[$tid])) {
                        if ($effectiveStatus === 'available') {
                            $effectiveStatus = 'blocked';
                            $salesNote = __('Not available with this link.');
                        }
                    }
                }

                $reqVisSeat = $requirePublicVisibility;
                if ($unlockIds !== [] && $tt && in_array((string) $tt->id, $unlockIds, true)) {
                    $reqVisSeat = false;
                }

                if ($effectiveStatus === 'available' && $tt && ! $tt->isPurchasableAt(now(), $reqVisSeat)) {
                    $effectiveStatus = 'sales_closed';
                    $salesNote = $tt->buyerFacingSalesBlockReason(now(), $eventTz, $reqVisSeat);
                }

                $tidStr = $s->ticket_type_id !== null ? (string) $s->ticket_type_id : '';

                return [
                    'id' => $s->id,
                    'seat_ref' => $ref,
                    'label' => $label,
                    'x_pos' => (float) $s->x_pos,
                    'y_pos' => (float) $s->y_pos,
                    'status' => $effectiveStatus,
                    'is_open_space' => (bool) $s->is_open_space,
                    'category_name' => $tt?->name,
                    'category_color' => $tidStr !== '' ? SeatMapPalette::hexForTicketTypeId($tidStr) : null,
                    'display_fill' => $fillFromLayout,
                    'price_cents' => $tt?->price_cents,
                    'ticket_type_id' => $s->ticket_type_id,
                    'sales_note' => $salesNote,
                ];
            })
            ->all();

        return [
            'layout' => $decoded,
            'seats' => $seats,
            'currency' => 'USD',
            'hold_expires_minutes' => $holdMinutes,
            'ticket_types' => $ticketTypes,
        ];
    }

    /**
     * Seat map JSON for organizer manual registration: one seated ticket type, pick up to $qty seats.
     * Uses database seat status (no buyer-facing "sales closed" override). Other ticket categories render blocked.
     *
     * @return array{layout: ?array<string, mixed>, seats: list<array<string, mixed>>, currency: string, hold_expires_minutes: int, ticket_types: list<array<string, mixed>>}
     */
    public function organizerManualSeatPickerPayload(Event $event, TicketType $ticketType, int $qty): array
    {
        $qty = max(1, min(50, $qty));
        $holdMinutes = (int) config('seating.online_hold_minutes', 15);
        $emptyPayload = [
            'layout' => null,
            'seats' => [],
            'currency' => 'USD',
            'hold_expires_minutes' => $holdMinutes,
            'ticket_types' => [],
        ];

        if (! $ticketType->seat_enabled) {
            return $emptyPayload;
        }

        $layout = $event->venueLayout;
        if (! $layout || $layout->published_json === null || $layout->published_json === '') {
            return $emptyPayload;
        }

        $decoded = json_decode((string) $layout->published_json, true);
        if (! is_array($decoded)) {
            return $emptyPayload;
        }

        $displayFills = $this->extractSeatDisplayFillsFromJson((string) $layout->published_json);
        $displayLabels = $this->extractSeatDisplayLabelsFromJson((string) $layout->published_json);

        $targetTtId = (string) $ticketType->id;

        $seats = $layout->seats()
            ->with(['ticketType'])
            ->get(['id', 'seat_ref', 'x_pos', 'y_pos', 'status', 'ticket_type_id', 'is_open_space'])
            ->map(function ($s) use ($displayFills, $displayLabels, $targetTtId) {
                $ref = $s->seat_ref;
                $fillFromLayout = isset($displayFills[$ref]) ? $displayFills[$ref] : null;
                $label = $displayLabels[$ref] ?? $this->fallbackLabelFromSeatRef((string) $ref);

                $seatTtIdStr = $s->ticket_type_id !== null ? (string) $s->ticket_type_id : '';

                $effectiveStatus = (string) $s->status;
                if ($seatTtIdStr !== '' && $seatTtIdStr !== $targetTtId) {
                    $effectiveStatus = 'blocked';
                }

                $tt = $s->ticketType;

                return [
                    'id' => $s->id,
                    'seat_ref' => $ref,
                    'label' => $label,
                    'x_pos' => (float) $s->x_pos,
                    'y_pos' => (float) $s->y_pos,
                    'status' => $effectiveStatus,
                    'is_open_space' => (bool) $s->is_open_space,
                    'category_name' => $tt?->name,
                    'category_color' => $seatTtIdStr !== '' ? SeatMapPalette::hexForTicketTypeId($seatTtIdStr) : null,
                    'display_fill' => $fillFromLayout,
                    'price_cents' => $tt?->price_cents,
                    'ticket_type_id' => $s->ticket_type_id,
                    'sales_note' => null,
                ];
            })
            ->all();

        $baseMax = $ticketType->max_per_order;
        $selectionCap = $baseMax === null ? $qty : min($qty, (int) $baseMax);

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->whereKey($ticketType->id)
            ->get(['id', 'name', 'max_per_order', 'price_cents', 'seat_enabled', 'quantity_total', 'quantity_sold', 'sales_start_at', 'sales_end_at', 'is_active'])
            ->map(function (TicketType $tt) use ($selectionCap) {
                $arr = $tt->toArray();
                $arr['max_per_order'] = max(1, $selectionCap);

                return $arr;
            })
            ->values()
            ->all();

        return [
            'layout' => $decoded,
            'seats' => $seats,
            'currency' => 'USD',
            'hold_expires_minutes' => $holdMinutes,
            'ticket_types' => $ticketTypes,
        ];
    }

    /**
     * Organizer operational payload for manual seat block/unblock.
     * Uses DB seat status (no buyer-facing "sales_closed" override) and includes all seated ticket types.
     *
     * @return array{layout: ?array<string, mixed>, seats: list<array<string, mixed>>, currency: string, hold_expires_minutes: int, ticket_types: list<array<string, mixed>>}
     */
    public function publishedPayloadForOrganizerBlocking(Event $event): array
    {
        $holdMinutes = (int) config('seating.online_hold_minutes', 15);
        $basePayload = [
            'layout' => null,
            'seats' => [],
            'currency' => 'USD',
            'hold_expires_minutes' => $holdMinutes,
            'ticket_types' => [],
        ];

        $layout = $event->venueLayout;
        if (! $layout || $layout->published_json === null || $layout->published_json === '') {
            return $basePayload;
        }

        $decoded = json_decode((string) $layout->published_json, true);
        if (! is_array($decoded)) {
            return $basePayload;
        }

        $displayFills = $this->extractSeatDisplayFillsFromJson((string) $layout->published_json);
        $displayLabels = $this->extractSeatDisplayLabelsFromJson((string) $layout->published_json);

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('seat_enabled', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'price_cents', 'max_per_order', 'seat_enabled', 'quantity_total', 'quantity_sold', 'is_active', 'sales_start_at', 'sales_end_at'])
            ->map(fn (TicketType $t) => $t->toArray())
            ->values()
            ->all();

        $seats = $layout->seats()
            ->with(['ticketType'])
            ->get(['id', 'seat_ref', 'x_pos', 'y_pos', 'status', 'ticket_type_id', 'is_open_space'])
            ->map(function ($s) use ($displayFills, $displayLabels) {
                $ref = $s->seat_ref;
                $fillFromLayout = isset($displayFills[$ref]) ? $displayFills[$ref] : null;
                $label = $displayLabels[$ref] ?? $this->fallbackLabelFromSeatRef((string) $ref);

                $tt = $s->ticketType;
                $tidStr = $s->ticket_type_id !== null ? (string) $s->ticket_type_id : '';

                return [
                    'id' => $s->id,
                    'seat_ref' => $ref,
                    'label' => $label,
                    'x_pos' => (float) $s->x_pos,
                    'y_pos' => (float) $s->y_pos,
                    'status' => (string) $s->status,
                    'is_open_space' => (bool) $s->is_open_space,
                    'category_name' => $tt?->name,
                    'category_color' => $tidStr !== '' ? SeatMapPalette::hexForTicketTypeId($tidStr) : null,
                    'display_fill' => $fillFromLayout,
                    'price_cents' => $tt?->price_cents,
                    'ticket_type_id' => $s->ticket_type_id,
                    'sales_note' => null,
                ];
            })
            ->all();

        return [
            'layout' => $decoded,
            'seats' => $seats,
            'currency' => 'USD',
            'hold_expires_minutes' => $holdMinutes,
            'ticket_types' => $ticketTypes,
        ];
    }
}
