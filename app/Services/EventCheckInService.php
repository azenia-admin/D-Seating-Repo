<?php

namespace App\Services;

use App\Models\Attendee;
use App\Models\CheckinLog;
use App\Models\Event;
use App\Models\EventSetting;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\User;
use App\Models\VenueSeat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EventCheckInService
{
    /**
     * @return array{ok: bool, message?: string, order_id?: string, attendee_id?: string}
     */
    public function checkInAttendee(
        Event $event,
        Attendee $attendee,
        ?User $actor,
        string $method,
        ?Request $request = null,
    ): array {
        if ((string) $attendee->event_id !== (string) $event->id) {
            return ['ok' => false, 'message' => 'Attendee not found for this event.'];
        }

        $allowUnpaid = $this->eventAllowsUnpaidCheckin($event);

        if (in_array((string) ($attendee->registration_status ?? ''), ['cancelled', 'refunded'], true)) {
            return ['ok' => false, 'message' => 'This registration is not active for check-in.'];
        }

        try {
            $out = ['ok' => true, 'order_id' => (string) $attendee->order_id, 'attendee_id' => (string) $attendee->id];
            DB::transaction(function () use ($event, $attendee, $actor, $method, $request, $allowUnpaid): void {
                $order = Order::query()
                    ->whereKey($attendee->order_id)
                    ->lockForUpdate()
                    ->first();

                if (! $order || (string) $order->event_id !== (string) $event->id) {
                    throw new InvalidArgumentException('Order not found.');
                }

                if (! $this->orderAllowsCheckIn($order, $allowUnpaid)) {
                    throw new InvalidArgumentException('Cannot check in: this order is not eligible for check-in.');
                }

                $line = OrderLine::query()
                    ->where('order_id', $order->id)
                    ->where('attendee_id', $attendee->id)
                    ->whereNull('checked_in_at')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (! $line) {
                    throw new InvalidArgumentException('This attendee is already checked in (or has no active ticket line).');
                }

                $line->update([
                    'checked_in_at' => now(),
                ]);

                $this->syncAttendeeRegistrationStatusFromLines((string) $attendee->id);

                $this->syncOrderCheckinCount($order);

                CheckinLog::query()->create([
                    'order_id' => $order->id,
                    'event_id' => $event->id,
                    'performed_by_user_id' => $actor?->id,
                    'quantity_checked_in' => 1,
                    'method' => $method === 'qr_scan' ? 'qr_scan' : 'manual_search',
                    'is_override' => false,
                    'override_reason' => null,
                    'device_info' => $this->truncateDeviceInfo($request),
                    'checked_in_at' => now(),
                ]);
            });
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return $out;
    }

    /**
     * @return array{
     *   ok: bool,
     *   message?: string,
     *   quantity?: int,
     *   order_id?: string,
     *   order_number?: string,
     *   remaining_before?: int,
     *   remaining_after?: int,
     *   attendee_id?: string,
     *   attendee_name?: string,
     *   ticket_name?: string,
     *   seat_ref?: string
     * }
     */
    public function checkInByQrOrder(
        Event $event,
        string $qr,
        int $qty,
        ?User $actor,
        ?Request $request = null,
    ): array {
        $allowUnpaid = $this->eventAllowsUnpaidCheckin($event);
        $qty = max(1, min(500, $qty));

        try {
            $quantityChecked = 0;
            $orderId = null;
            $orderNumber = null;
            $remainingBefore = null;
            $remainingAfter = null;
            $firstAttendeeId = null;
            $firstTicketName = null;
            $firstSeatId = null;

            DB::transaction(function () use ($event, $qr, $qty, $actor, $request, $allowUnpaid, &$quantityChecked, &$orderId, &$orderNumber, &$remainingBefore, &$remainingAfter, &$firstAttendeeId, &$firstTicketName, &$firstSeatId): void {
                $order = Order::query()
                    ->where('event_id', $event->id)
                    ->where(function ($sub) use ($qr): void {
                        $sub->where('qr_code', $qr)->orWhere('order_number', $qr);
                    })
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    throw new InvalidArgumentException('Order not found for that QR code.');
                }

                if (! $this->orderAllowsCheckIn($order, $allowUnpaid)) {
                    throw new InvalidArgumentException('Cannot check in: payment is due for this order.');
                }

                $remainingLines = OrderLine::query()
                    ->where('order_id', $order->id)
                    ->where('status', 'active')
                    ->whereNull('checked_in_at')
                    ->orderBy('created_at')
                    ->lockForUpdate()
                    ->get(['id', 'attendee_id']);

                if ($remainingLines->isEmpty()) {
                    throw new InvalidArgumentException('All attendees for this order are already checked in.');
                }

                $orderId = (string) $order->id;
                $orderNumber = (string) ($order->order_number ?? '');
                $remainingBefore = (int) $remainingLines->count();

                $take = min($qty, $remainingLines->count());
                $lineIds = $remainingLines->take($take)->pluck('id')->all();
                $attendeeIds = $remainingLines->take($take)->pluck('attendee_id')->filter()->unique()->values()->all();
                $firstLine = $remainingLines->first();
                $firstAttendeeId = (string) ($firstLine?->attendee_id ?? '');
                $firstSeatId = (string) ($firstLine?->seat_id ?? '');
                $firstTicketName = (string) ($firstLine?->ticket_name_snapshot ?? '');

                OrderLine::query()
                    ->whereIn('id', $lineIds)
                    ->update(['checked_in_at' => now()]);

                foreach ($attendeeIds as $aid) {
                    $this->syncAttendeeRegistrationStatusFromLines((string) $aid);
                }

                $this->syncOrderCheckinCount($order);

                $quantityChecked = $take;
                $remainingAfter = max(0, $remainingBefore - $take);

                CheckinLog::query()->create([
                    'order_id' => $order->id,
                    'event_id' => $event->id,
                    'performed_by_user_id' => $actor?->id,
                    'quantity_checked_in' => $take,
                    'method' => 'qr_scan',
                    'is_override' => false,
                    'override_reason' => null,
                    'device_info' => $this->truncateDeviceInfo($request),
                    'checked_in_at' => now(),
                ]);
            });

            $attendeeName = null;
            if (is_string($firstAttendeeId) && $firstAttendeeId !== '') {
                $attendee = Attendee::query()->whereKey($firstAttendeeId)->first();
                if ($attendee) {
                    $attendeeName = trim((string) (($attendee->first_name ?? '').' '.($attendee->last_name ?? '')));
                }
            }
            $seatRef = null;
            if (is_string($firstSeatId) && $firstSeatId !== '') {
                $seatRef = VenueSeat::query()->whereKey($firstSeatId)->value('seat_ref');
            }

            return [
                'ok' => true,
                'quantity' => $quantityChecked,
                'order_id' => is_string($orderId) ? $orderId : null,
                'order_number' => is_string($orderNumber) ? $orderNumber : null,
                'remaining_before' => is_int($remainingBefore) ? $remainingBefore : null,
                'remaining_after' => is_int($remainingAfter) ? $remainingAfter : null,
                'attendee_id' => is_string($firstAttendeeId) && $firstAttendeeId !== '' ? $firstAttendeeId : null,
                'attendee_name' => is_string($attendeeName) && $attendeeName !== '' ? $attendeeName : null,
                'ticket_name' => is_string($firstTicketName) && $firstTicketName !== '' ? $firstTicketName : null,
                'seat_ref' => is_string($seatRef) && $seatRef !== '' ? $seatRef : null,
            ];
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function orderAllowsCheckIn(Order $order, bool $allowUnpaidCheckin): bool
    {
        if (in_array($order->status, ['draft', 'cancelled', 'refunded', 'expired'], true)) {
            return false;
        }

        if (in_array($order->status, ['paid', 'free', 'partially_refunded'], true)) {
            return true;
        }

        if ($allowUnpaidCheckin && $order->status === 'pending_payment') {
            return true;
        }

        return false;
    }

    public function eventAllowsUnpaidCheckin(Event $event): bool
    {
        $row = EventSetting::query()
            ->where('event_id', $event->id)
            ->first();

        return (bool) ($row?->allow_unpaid_checkin ?? false);
    }

    /**
     * Align attendee.registration_status with order_lines: fully checked in only when
     * every active line for that attendee has checked_in_at set; refunded/cancelled when
     * no active lines remain.
     */
    public function syncAttendeeRegistrationStatusFromLines(string $attendeeId): void
    {
        $attendee = Attendee::query()->whereKey($attendeeId)->first();
        if (! $attendee) {
            return;
        }

        if (in_array((string) ($attendee->registration_status ?? ''), ['cancelled'], true)) {
            return;
        }

        $activeCount = OrderLine::query()
            ->where('attendee_id', $attendeeId)
            ->where('status', 'active')
            ->count();

        if ($activeCount === 0) {
            if (! OrderLine::query()->where('attendee_id', $attendeeId)->exists()) {
                return;
            }

            $hasRefundedLine = OrderLine::query()
                ->where('attendee_id', $attendeeId)
                ->where('status', 'refunded')
                ->exists();

            $allCancelled = ! OrderLine::query()
                ->where('attendee_id', $attendeeId)
                ->where('status', '!=', 'cancelled')
                ->exists();

            if ($hasRefundedLine) {
                $attendee->forceFill(['registration_status' => 'refunded'])->save();
            } elseif ($allCancelled) {
                $attendee->forceFill(['registration_status' => 'cancelled'])->save();
            }

            return;
        }

        $hasUnchecked = OrderLine::query()
            ->where('attendee_id', $attendeeId)
            ->where('status', 'active')
            ->whereNull('checked_in_at')
            ->exists();

        $next = $hasUnchecked ? 'registered' : 'checked_in';
        if ($next === 'registered' && $attendee->isVirtual() && ! $attendee->hasVirtualLink()) {
            $next = 'pending_link';
        }

        $attendee->forceFill([
            'registration_status' => $next,
        ])->save();
    }

    private function syncOrderCheckinCount(Order $order): void
    {
        $this->refreshOrderCheckinCount($order);
    }

    /**
     * Recompute {@see Order::checkin_count} from active lines (e.g. after partial refund).
     */
    public function refreshOrderCheckinCount(Order $order): void
    {
        $count = OrderLine::query()
            ->where('order_id', $order->id)
            ->where('status', 'active')
            ->whereNotNull('checked_in_at')
            ->count();

        Order::query()->whereKey($order->id)->update(['checkin_count' => $count]);
    }

    private function truncateDeviceInfo(?Request $request): ?string
    {
        if (! $request) {
            return null;
        }

        $ua = (string) $request->userAgent();

        return $ua !== '' ? mb_substr($ua, 0, 255) : null;
    }
}
