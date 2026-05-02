<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalUsers = User::query()->count();
        $totalEvents = Event::query()->count();
        $totalOrders = Order::query()->count();

        $organizerAgg = Event::query()
            ->select([
                'organizer_id',
                DB::raw('COUNT(*) as events_count'),
                DB::raw('MAX(created_at) as last_event_at'),
            ])
            ->whereNotNull('organizer_id')
            ->groupBy('organizer_id');

        $users = User::query()
            ->select('users.*')
            ->leftJoinSub($organizerAgg, 'organizer_events', function ($join): void {
                $join->on('organizer_events.organizer_id', '=', 'users.id');
            })
            ->addSelect([
                DB::raw('COALESCE(organizer_events.events_count, 0) as events_count'),
                'organizer_events.last_event_at',
            ])
            ->orderByRaw('CASE WHEN organizer_events.last_event_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('organizer_events.last_event_at')
            ->orderByDesc('users.created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.dashboard', [
            'users' => $users,
            'totalUsers' => $totalUsers,
            'totalEvents' => $totalEvents,
            'totalOrders' => $totalOrders,
        ]);
    }
}
