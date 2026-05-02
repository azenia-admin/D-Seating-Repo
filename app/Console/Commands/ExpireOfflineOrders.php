<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderLine;
use App\Models\TicketType;
use App\Models\VenueSeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireOfflineOrders extends Command
{
    protected $signature = 'orders:expire-offline-holds';

    protected $description = 'Expire offline pending-payment orders past expires_at and release held_offline seats.';

    public function handle(): int
    {
        $expired = 0;
        $releasedSeats = 0;

        try {
            [$expired, $releasedSeats] = DB::transaction(function (): array {
                $now = now();

                $orders = Order::query()
                    ->where('status', 'pending_payment')
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<', $now)
                    ->whereIn('payment_method', ['cash', 'check'])
                    ->lockForUpdate()
                    ->get(['id']);

                if ($orders->isEmpty()) {
                    return [0, 0];
                }

                $orderIds = $orders->pluck('id')->values()->all();

                Order::query()
                    ->whereIn('id', $orderIds)
                    ->update(['status' => 'expired']);

                $counts = OrderLine::query()
                    ->selectRaw('ticket_type_id, count(*) as qty')
                    ->whereIn('order_id', $orderIds)
                    ->where('status', 'active')
                    ->groupBy('ticket_type_id')
                    ->get();

                foreach ($counts as $row) {
                    $ttId = (string) $row->ticket_type_id;
                    $qty = (int) $row->qty;
                    if ($ttId !== '' && $qty > 0) {
                        TicketType::query()
                            ->whereKey($ttId)
                            ->update([
                                // MySQL UNSIGNED underflow protection.
                                'quantity_held' => DB::raw('CASE WHEN quantity_held >= '.(int) $qty.' THEN quantity_held - '.(int) $qty.' ELSE 0 END'),
                            ]);
                    }
                }

                $seatIds = OrderLine::query()
                    ->whereIn('order_id', $orderIds)
                    ->whereNotNull('seat_id')
                    ->pluck('seat_id')
                    ->unique()
                    ->values()
                    ->all();

                $released = 0;
                if (! empty($seatIds)) {
                    $released = VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->where('status', 'held_offline')
                        ->update([
                            'status' => 'available',
                            'held_until' => null,
                            'held_by_order_id' => null,
                        ]);
                }

                return [count($orderIds), (int) $released];
            });
        } catch (\Throwable $e) {
            report($e);
            $this->error('Failed expiring offline holds.');

            return self::FAILURE;
        }

        $this->info("Expired {$expired} offline order(s); released {$releasedSeats} seat(s).");

        return self::SUCCESS;
    }
}
