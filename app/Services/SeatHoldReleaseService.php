<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderLine;
use App\Models\VenueSeat;
use Illuminate\Support\Facades\DB;

class SeatHoldReleaseService
{
    /**
     * Release legacy held_online seats past held_until and expire stale draft checkout orders.
     * Draft online checkout does not increment ticket_types.quantity_held, so expiring a draft
     * must not decrement quantity_held (only pending_payment / manual offline paths increment it).
     *
     * @return int Number of seats released from timed held_online rows
     */
    public function releaseExpiredOnlineHolds(): int
    {
        return (int) DB::transaction(function (): int {
            $now = now();

            $expiredSeats = VenueSeat::where('status', 'held_online')
                ->where('held_until', '<', $now)
                ->lockForUpdate()
                ->get(['id']);

            $seatIds = $expiredSeats->pluck('id')->values()->all();
            if (! empty($seatIds)) {
                VenueSeat::whereIn('id', $seatIds)
                    ->update(['status' => 'available', 'held_until' => null, 'held_by_order_id' => null]);
            }

            // PRD 15.1.2: When holds expire, release reserved seats but allow GA selections to persist.
            // Implementation: for expired draft orders, deactivate seat lines and keep GA-only orders alive by extending expires_at.
            $expiredOrders = Order::query()
                ->where('status', 'draft')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $now)
                ->lockForUpdate()
                ->get();

            if ($expiredOrders->isEmpty()) {
                return count($seatIds);
            }

            $holdMinutes = (int) config('seating.online_hold_minutes', 10);

            foreach ($expiredOrders as $order) {
                $order->loadMissing('lines');
                $active = $order->lines->where('status', 'active');
                $seatLineIds = $active->whereNotNull('seat_id')->pluck('id')->values()->all();
                $gaLineIds = $active->whereNull('seat_id')->pluck('id')->values()->all();
                $seatIdsForRelease = $active->whereNotNull('seat_id')->pluck('seat_id')->filter()->unique()->values()->all();

                if (! empty($seatIdsForRelease)) {
                    VenueSeat::query()
                        ->whereIn('id', $seatIdsForRelease)
                        ->where('status', 'held_online')
                        ->update(['status' => 'available', 'held_until' => null, 'held_by_order_id' => null]);
                }

                if (! empty($seatLineIds)) {
                    OrderLine::query()
                        ->whereIn('id', $seatLineIds)
                        ->where('order_id', $order->id)
                        ->where('status', 'active')
                        ->update(['status' => 'cancelled']);
                }

                // If GA lines exist, keep the order draft and extend the session timeout.
                if (! empty($gaLineIds)) {
                    $subtotal = (int) $order->lines->whereIn('id', $gaLineIds)->sum(fn ($l) => (int) ($l->unit_price_cents ?? 0));
                    $fees = (int) $order->lines->whereIn('id', $gaLineIds)->sum(fn ($l) => (int) ($l->fee_cents ?? 0));

                    $order->forceFill([
                        'expires_at' => now()->addMinutes($holdMinutes),
                        // Clear discount when selection changed.
                        'discount_code_id' => null,
                        'discount_cents' => 0,
                        'subtotal_cents' => $subtotal,
                        'fee_cents' => $fees,
                        'total_cents' => max(0, $subtotal + $fees),
                    ])->save();

                    continue;
                }

                // No GA left; expire the order completely.
                $order->forceFill(['status' => 'expired'])->save();
            }

            return count($seatIds);
        });
    }
}
