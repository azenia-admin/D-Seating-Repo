# TASK-09 — Release Expired Seat Holds (Scheduled Command)

## Overview
When a buyer holds seats but abandons checkout, the hold expires after 15 minutes. This command finds expired holds and releases them: sets `venue_seats.status` back to `available` and marks the associated `Order` as `expired`. It runs on a schedule so the seat map stays accurate.

## Prerequisites
- TASK-06 complete (`venue_seats.held_until`, `orders.expires_at`, `orders.status = draft` exist)

## Acceptance Criteria
- [ ] Command releases all `venue_seats` where `status = held_online` AND `held_until < now()`
- [ ] Associated orders (via `order_lines.seat_id`) are marked `status = expired`
- [ ] Command is idempotent (safe to run multiple times)
- [ ] Command runs every minute via the scheduler
- [ ] Also triggered at the start of each `hold()` request as a "sweep" to clean up before checking availability

---

## Step 1 — Artisan Command

**Create:** `app/Console/Commands/ReleaseExpiredSeatHolds.php`

```php
namespace App\Console\Commands;

use App\Models\Order;
use App\Models\VenueSeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredSeatHolds extends Command
{
    protected $signature   = 'seats:release-expired-holds';
    protected $description = 'Release held seats whose hold window has expired and expire the associated orders.';

    public function handle(): int
    {
        $released = DB::transaction(function (): int {
            // 1. Find expired held seats
            $expiredSeats = VenueSeat::where('status', 'held_online')
                ->where('held_until', '<', now())
                ->lockForUpdate()
                ->get(['id', 'venue_layout_id']);

            if ($expiredSeats->isEmpty()) {
                return 0;
            }

            $seatIds = $expiredSeats->pluck('id');

            // 2. Release the seats
            VenueSeat::whereIn('id', $seatIds)
                ->update(['status' => 'available', 'held_until' => null]);

            // 3. Find draft orders that contain these seats and mark them expired
            $orderIds = \App\Models\OrderLine::whereIn('seat_id', $seatIds)
                ->whereHas('order', fn ($q) => $q->where('status', 'draft'))
                ->pluck('order_id')
                ->unique();

            if ($orderIds->isNotEmpty()) {
                Order::whereIn('id', $orderIds)
                    ->where('status', 'draft')
                    ->update(['status' => 'expired']);
            }

            return $seatIds->count();
        });

        $this->info("Released {$released} expired seat hold(s).");

        return self::SUCCESS;
    }
}
```

---

## Step 2 — Register in Scheduler

**Modify:** `routes/console.php` (Laravel 11+) or `app/Console/Kernel.php` (Laravel 10):

**Laravel 11 (`routes/console.php`):**
```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('seats:release-expired-holds')->everyMinute();
```

**Laravel 10 (`app/Console/Kernel.php`):**
```php
protected function schedule(Schedule $schedule): void
{
    $schedule->command('seats:release-expired-holds')->everyMinute();
}
```

---

## Step 3 — Sweep at Start of hold()

**Modify:** `app/Http/Controllers/CheckoutController.php` — at the top of the `hold()` method, before locking seats, dispatch a quick inline sweep:

```php
// Quick sweep: release any seats whose hold just expired before we check availability
VenueSeat::where('status', 'held_online')
    ->where('held_until', '<', now())
    ->update(['status' => 'available', 'held_until' => null]);
```

This ensures that if the scheduler hasn't run yet, a fresh buyer still sees newly available seats.

Note: This inline sweep does not need a transaction lock because it only affects seats that are past their expiry — they will not be in contention with any valid hold.

---

## Step 4 — Queue Worker Note

If the project uses `QUEUE_CONNECTION=sync` in development, the email in TASK-08 will send synchronously (fine for dev). For production, ensure a queue worker is running:

```
php artisan queue:work
```

The scheduler also requires the cron entry in production:
```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Step 5 — Offline Holds (held_offline)

The `venue_seats.status` enum also includes `held_offline` (for organizer-created manual holds). This command should NOT release `held_offline` seats — those have no expiry and must be manually released by the organizer. The command already handles this by filtering only `status = held_online`.

---

## Files Summary

| Action | File |
|--------|------|
| Create | `app/Console/Commands/ReleaseExpiredSeatHolds.php` |
| Modify | `routes/console.php` OR `app/Console/Kernel.php` |
| Modify | `app/Http/Controllers/CheckoutController.php` |
