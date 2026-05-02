<?php

namespace App\Console\Commands;

use App\Services\SeatHoldReleaseService;
use Illuminate\Console\Command;

class ReleaseExpiredSeatHolds extends Command
{
    protected $signature = 'seats:release-expired-holds';

    protected $description = 'Release held seats whose hold window has expired and mark associated orders as expired.';

    public function handle(SeatHoldReleaseService $releases): int
    {
        $released = $releases->releaseExpiredOnlineHolds();

        $this->info("Released {$released} expired seat hold(s).");

        return self::SUCCESS;
    }
}
