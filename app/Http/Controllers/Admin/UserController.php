<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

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
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($qq) use ($q): void {
                    $qq->where('email', 'like', '%'.$q.'%')
                        ->orWhere('first_name', 'like', '%'.$q.'%')
                        ->orWhere('last_name', 'like', '%'.$q.'%');
                });
            })
            ->orderByRaw('CASE WHEN organizer_events.last_event_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('organizer_events.last_event_at')
            ->orderByDesc('users.created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
        ]);
    }

    public function show(User $user): View
    {
        $events = Event::query()
            ->where('organizer_id', $user->id)
            ->with('venueLayout')
            ->orderByRaw('CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('starts_at')
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'slug', 'status', 'starts_at', 'ends_at']);

        return view('admin.users.show', [
            'user' => $user,
            'events' => $events,
        ]);
    }

    public function impersonate(Request $request, User $user)
    {
        // Keep admin guard session; also authenticate web guard as the selected organizer.
        session([
            'impersonating_admin_id' => (string) auth('admin')->id(),
            'impersonating_user_id' => (string) $user->id,
        ]);

        Auth::guard('web')->login($user);

        return redirect()->route('organizer.events.index');
    }
}

