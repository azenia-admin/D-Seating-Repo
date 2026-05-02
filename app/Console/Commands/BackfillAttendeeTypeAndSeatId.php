<?php

namespace App\Console\Commands;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\OrderLine;
use Illuminate\Console\Command;

class BackfillAttendeeTypeAndSeatId extends Command
{
    protected $signature = 'attendees:backfill-type-seat
                            {--dry-run : Show counts without writing}';

    protected $description = 'Backfill attendees.attendee_type, seat_id, virtual_link, and registration_status from events and order_lines (run after migrations).';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');

        $counts = [
            'in_person' => 0,
            'virtual' => 0,
            'hybrid_default' => 0,
        ];

        Attendee::query()->orderBy('id')->chunkById(200, function ($chunk) use ($dry, &$counts): void {
            $eventIds = $chunk->pluck('event_id')->unique()->filter()->values()->all();
            $events = Event::query()->whereIn('id', $eventIds)->get()->keyBy('id');

            foreach ($chunk as $attendee) {
                /** @var Attendee $attendee */
                $event = $events->get((string) $attendee->event_id);
                $format = $event?->event_format ?? 'in_person';

                $line = OrderLine::query()
                    ->where('attendee_id', $attendee->id)
                    ->orderBy('id')
                    ->first();

                if ($format === 'virtual') {
                    $counts['virtual']++;
                    $updates = [
                        'attendee_type' => 'virtual',
                        'seat_id' => null,
                    ];
                    $link = trim((string) ($attendee->virtual_link ?? ''));
                    if ($link === '' && ! in_array((string) ($attendee->registration_status ?? ''), ['cancelled', 'refunded', 'checked_in'], true)) {
                        $updates['registration_status'] = 'pending_link';
                    }
                } elseif ($format === 'hybrid') {
                    $counts['hybrid_default']++;
                    $updates = [
                        'attendee_type' => 'in_person',
                        'seat_id' => $line?->seat_id,
                        'virtual_link' => null,
                    ];
                } else {
                    $counts['in_person']++;
                    $updates = [
                        'attendee_type' => 'in_person',
                        'seat_id' => $line?->seat_id,
                        'virtual_link' => null,
                    ];
                }

                if (! $dry) {
                    $attendee->forceFill($updates)->save();
                }
            }
        });

        $this->info('Processed attendees by event_format:');
        $this->table(array_keys($counts), [array_values($counts)]);
        if ($dry) {
            $this->warn('Dry run — no rows updated.');
        } else {
            $this->info('Backfill complete.');
        }

        return self::SUCCESS;
    }
}
