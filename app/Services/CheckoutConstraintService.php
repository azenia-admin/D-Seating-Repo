<?php

namespace App\Services;

use App\Models\Event;
use App\Models\TicketType;
use App\Models\VenueSeat;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class CheckoutConstraintService
{
    /**
     * Seats counted toward event capacity: sold, or legacy actively held_online (checkout no longer uses online holds).
     */
    public function countOccupiedSeatsForLayout(string $venueLayoutId, ?CarbonInterface $at = null): int
    {
        $at ??= now();

        return (int) VenueSeat::query()
            ->where('venue_layout_id', $venueLayoutId)
            ->where(function (Builder $q) use ($at): void {
                $q->where('status', 'sold')
                    ->orWhere(function (Builder $q2) use ($at): void {
                        $q2->where('status', 'held_online')
                            ->whereNotNull('held_until')
                            ->where('held_until', '>', $at);
                    });
            })
            ->count();
    }

    /**
     * Enforces venue seat cap: compare only seated commitments (sold/hold layout seats) plus new seat selections.
     * General-admission quantities are not included; those use ticket inventory limits.
     *
     * @return string|null Error message, or null if within capacity.
     */
    public function validateEventCapacity(?int $capacity, int $currentlyOccupied, int $additionalSeats): ?string
    {
        if ($capacity === null || $capacity < 1) {
            return null;
        }

        if ($currentlyOccupied + $additionalSeats > $capacity) {
            return __('This event has reached its maximum capacity.');
        }

        return null;
    }

    /**
     * @param  array<string, int>  $countsByTicketTypeId  ticket_type_id => number of seats in this request/order
     * @return string|null Error message, or null if OK.
     */
    public function validateTicketInventoryForNewHold(Event $event, array $countsByTicketTypeId): ?string
    {
        foreach ($countsByTicketTypeId as $typeId => $requested) {
            if (! $typeId || $requested < 1) {
                continue;
            }

            /** @var TicketType|null $tt */
            $tt = TicketType::query()
                ->forEvent((string) $event->id)
                ->where('id', $typeId)
                ->first();

            if (! $tt || $tt->quantity_total === null || $tt->quantity_total < 1) {
                continue;
            }

            // Draft checkout orders do not reserve inventory; sold + held_offline (etc.) reflects real commitments.
            $remaining = $tt->quantity_total - $tt->quantity_sold - $tt->quantity_held;

            if ($remaining < 0) {
                $remaining = 0;
            }

            if ($requested > $remaining) {
                return __('Not enough tickets remaining for :name.', ['name' => $tt->name]);
            }
        }

        return null;
    }

    /**
     * Re-validate before completing payment (caps, sold counts, and offline holds on ticket inventory).
     *
     * @param  array<string, int>  $countsByTicketTypeId
     */
    public function validateTicketInventoryForCompletion(Event $event, array $countsByTicketTypeId): ?string
    {
        foreach ($countsByTicketTypeId as $typeId => $needed) {
            if (! $typeId || $needed < 1) {
                continue;
            }

            /** @var TicketType|null $tt */
            $tt = TicketType::query()
                ->forEvent((string) $event->id)
                ->where('id', $typeId)
                ->first();

            if (! $tt || $tt->quantity_total === null || $tt->quantity_total < 1) {
                continue;
            }

            $allocated = $tt->quantity_sold + $tt->quantity_held + $needed;

            if ($allocated > $tt->quantity_total) {
                return __('Not enough tickets remaining for :name.', ['name' => $tt->name]);
            }
        }

        return null;
    }

    /**
     * @return string|null Error message if the event must not accept checkout completion.
     */
    public function validateEventAllowsCompletion(Event $event): ?string
    {
        if ($event->status !== 'published') {
            return $event->status === 'cancelled' || $event->status === 'ended'
                ? __('This event has ended or been cancelled.')
                : __('This event is no longer available for purchase.');
        }

        return null;
    }

    /**
     * If capacity was reduced below current occupancy, block completion.
     */
    public function validateCapacityStillHonored(Event $event, string $venueLayoutId): ?string
    {
        if ($event->capacity === null || $event->capacity < 1) {
            return null;
        }

        $occupied = $this->countOccupiedSeatsForLayout($venueLayoutId);

        if ($occupied > $event->capacity) {
            return __('This event is over capacity. Please contact the organizer.');
        }

        return null;
    }
}
