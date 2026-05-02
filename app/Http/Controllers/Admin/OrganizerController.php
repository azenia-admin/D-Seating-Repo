<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizerController extends Controller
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

        $organizers = User::query()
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
            ->orderByDesc('users.created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.organizers.index', [
            'organizers' => $organizers,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        $organizer = new User();

        return view('admin.organizers.create', compact('organizer'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:191', 'unique:users,email'],
            'timezone' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::query()->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'timezone' => $data['timezone'],
            'is_active' => true,
            'password' => Hash::make((string) $data['password']),
        ]);

        return redirect()
            ->route('admin.organizers.index')
            ->with('toast_success', 'Organizer created.');
    }

    public function edit(User $organizer): View
    {
        return view('admin.organizers.edit', compact('organizer'));
    }

    public function dashboard(User $organizer): View
    {
        $eventsCount = Event::query()->where('organizer_id', $organizer->id)->count();
        $publishedEventsCount = Event::query()
            ->where('organizer_id', $organizer->id)
            ->where('status', 'published')
            ->count();
        $ordersCount = Order::query()
            ->whereHas('event', fn ($q) => $q->where('organizer_id', $organizer->id))
            ->count();
        $paidRevenueCents = (int) Order::query()
            ->whereHas('event', fn ($q) => $q->where('organizer_id', $organizer->id))
            ->whereIn('status', ['paid', 'partially_refunded'])
            ->sum('total_cents');

        $recentEvents = Event::query()
            ->where('organizer_id', $organizer->id)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(['id', 'name', 'status', 'starts_at', 'created_at']);

        return view('admin.organizers.dashboard', [
            'organizer' => $organizer,
            'eventsCount' => $eventsCount,
            'publishedEventsCount' => $publishedEventsCount,
            'ordersCount' => $ordersCount,
            'paidRevenueCents' => $paidRevenueCents,
            'recentEvents' => $recentEvents,
        ]);
    }

    public function update(Request $request, User $organizer): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email:rfc,dns',
                'max:191',
                Rule::unique('users', 'email')->ignore($organizer->id),
            ],
            'timezone' => ['required', 'string', 'max:64'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'timezone' => $data['timezone'],
            'is_active' => (bool) $data['is_active'],
        ];

        if (filled($data['password'] ?? null)) {
            $payload['password'] = Hash::make((string) $data['password']);
        }

        $organizer->update($payload);

        return redirect()
            ->route('admin.organizers.index')
            ->with('toast_success', 'Organizer updated.');
    }

    public function toggleStatus(User $organizer): RedirectResponse
    {
        $organizer->update([
            'is_active' => ! (bool) $organizer->is_active,
        ]);

        return redirect()
            ->route('admin.organizers.index')
            ->with('toast_success', $organizer->is_active ? 'Organizer activated.' : 'Organizer deactivated.');
    }
}

