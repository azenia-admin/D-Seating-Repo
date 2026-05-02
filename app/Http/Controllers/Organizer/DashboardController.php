<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Services\EventService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly EventService $events) {}

    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $userId = (string) $user->id;

        $eventsForGate = Event::query()
            ->where(function ($q) use ($userId): void {
                $q->where('organizer_id', $userId)
                    ->orWhereIn('id', function ($sub) use ($userId): void {
                        $sub->select('event_id')
                            ->from('event_team_members')
                            ->where('user_id', $userId)
                            ->whereNotNull('accepted_at')
                            ->whereNull('revoked_at');
                    });
            })
            ->get(['id', 'organizer_id']);

        if ($eventsForGate->isNotEmpty()) {
            $allowed = false;
            foreach ($eventsForGate as $event) {
                if (Gate::forUser($user)->allows('viewOrganizerDashboard', $event)) {
                    $allowed = true;
                    break;
                }
            }
            abort_unless($allowed, 403);
        }

        $eventsQuery = $this->events->eventsAccessibleByUser($userId);

        $totalEvents = (int) (clone $eventsQuery)->count();
        $upcomingEvents = (int) (clone $eventsQuery)->whereIn('status', ['draft', 'published'])->count();

        $eventIds = (clone $eventsQuery)->pluck('id');
        $orders = Order::query()
            ->whereIn('event_id', $eventIds)
            ->whereIn('status', ['paid', 'free'])
            ->latest('created_at')
            ->limit(10)
            ->get(['id', 'event_id', 'order_number', 'status', 'total_cents', 'created_at']);

        $totalRevenueCents = (int) Order::query()
            ->whereIn('event_id', $eventIds)
            ->whereIn('status', ['paid', 'free'])
            ->sum('total_cents');

        $recentEvents = (clone $eventsQuery)->latest('created_at')->limit(5)->get(['id', 'name', 'slug', 'status', 'starts_at', 'ends_at', 'updated_at']);

        return view('organizer.dashboard', [
            'totalEvents' => $totalEvents,
            'upcomingEvents' => $upcomingEvents,
            'totalRevenueCents' => $totalRevenueCents,
            'orders' => $orders,
            'recentEvents' => $recentEvents,
        ]);
    }
}
