<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seat_categories')) {
            return;
        }

        /** @var array<string, string|null> $categoryIdToTicketTypeId */
        $categoryIdToTicketTypeId = DB::table('seat_categories')
            ->pluck('ticket_type_id', 'id')
            ->map(fn ($v) => $v !== null ? (string) $v : null)
            ->all();

        Schema::table('venue_seats', function (Blueprint $table) {
            $table->foreignUuid('ticket_type_id')->nullable()->constrained('ticket_types')->nullOnDelete();
        });

        Schema::table('venue_objects', function (Blueprint $table) {
            $table->foreignUuid('ticket_type_id')->nullable()->constrained('ticket_types')->nullOnDelete();
        });

        foreach (DB::table('venue_seats')->select('id', 'seat_category_id')->whereNotNull('seat_category_id')->cursor() as $row) {
            $cid = (string) $row->seat_category_id;
            $tt = $categoryIdToTicketTypeId[$cid] ?? null;
            if (is_string($tt) && $tt !== '') {
                DB::table('venue_seats')->where('id', $row->id)->update(['ticket_type_id' => $tt]);
            }
        }

        foreach (DB::table('venue_objects')->select('id', 'seat_category_id')->whereNotNull('seat_category_id')->cursor() as $row) {
            $cid = (string) $row->seat_category_id;
            $tt = $categoryIdToTicketTypeId[$cid] ?? null;
            if (is_string($tt) && $tt !== '') {
                DB::table('venue_objects')->where('id', $row->id)->update(['ticket_type_id' => $tt]);
            }
        }

        foreach (DB::table('venue_layouts')->select('id', 'draft_json', 'published_json')->cursor() as $layout) {
            $draft = $this->migrateLayoutJsonField($layout->draft_json, $categoryIdToTicketTypeId);
            $published = $this->migrateLayoutJsonField($layout->published_json, $categoryIdToTicketTypeId);
            $updates = [];
            if ($draft !== null) {
                $updates['draft_json'] = $draft;
            }
            if ($published !== null) {
                $updates['published_json'] = $published;
            }
            if ($updates !== []) {
                DB::table('venue_layouts')->where('id', $layout->id)->update($updates);
            }
        }

        Schema::table('venue_seats', function (Blueprint $table) {
            $table->dropForeign(['seat_category_id']);
            $table->dropColumn('seat_category_id');
        });

        Schema::table('venue_objects', function (Blueprint $table) {
            $table->dropForeign(['seat_category_id']);
            $table->dropColumn('seat_category_id');
        });

        Schema::dropIfExists('seat_categories');
        Schema::dropIfExists('seat_category_templates');
    }

    /**
     * @param  array<string, string|null>  $categoryIdToTicketTypeId
     */
    private function migrateLayoutJsonField(mixed $json, array $categoryIdToTicketTypeId): ?string
    {
        if (! is_string($json) || trim($json) === '') {
            return null;
        }

        $data = json_decode($json, true);
        if (! is_array($data)) {
            return null;
        }

        $changed = false;

        if (isset($data['children']) && is_array($data['children'])) {
            foreach ($data['children'] as &$group) {
                if (! is_array($group)) {
                    continue;
                }
                $attrs = &$group['attrs'];
                if (! is_array($attrs)) {
                    continue;
                }
                $objectType = $attrs['objectType'] ?? null;
                if (! in_array($objectType, ['row', 'table'], true)) {
                    continue;
                }
                if (isset($attrs['ticket_type']) && is_string($attrs['ticket_type']) && strlen($attrs['ticket_type']) === 36) {
                    if (isset($attrs['category'])) {
                        unset($attrs['category']);
                        $changed = true;
                    }

                    continue;
                }
                if (isset($attrs['category']) && is_string($attrs['category']) && strlen($attrs['category']) === 36) {
                    $cid = $attrs['category'];
                    $tt = $categoryIdToTicketTypeId[$cid] ?? null;
                    if (is_string($tt) && $tt !== '') {
                        $attrs['ticket_type'] = $tt;
                    }
                    unset($attrs['category']);
                    $changed = true;
                }
            }
            unset($group);
        }

        if (isset($data['reactFurniture']) && is_array($data['reactFurniture'])) {
            foreach ($data['reactFurniture'] as &$item) {
                if (! is_array($item)) {
                    continue;
                }
                $type = $item['type'] ?? '';
                if ($type !== 'row' && $type !== 'table') {
                    continue;
                }
                if (isset($item['ticket_type']) && is_string($item['ticket_type']) && strlen($item['ticket_type']) === 36) {
                    if (isset($item['category'])) {
                        unset($item['category']);
                        $changed = true;
                    }

                    continue;
                }
                if (isset($item['category']) && is_string($item['category']) && strlen($item['category']) === 36) {
                    $cid = $item['category'];
                    $tt = $categoryIdToTicketTypeId[$cid] ?? null;
                    if (is_string($tt) && $tt !== '') {
                        $item['ticket_type'] = $tt;
                    }
                    unset($item['category']);
                    $changed = true;
                }
            }
            unset($item);
        }

        if (! $changed) {
            return null;
        }

        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    public function down(): void
    {
        // Irreversible: seat_categories and templates are dropped.
    }
};
