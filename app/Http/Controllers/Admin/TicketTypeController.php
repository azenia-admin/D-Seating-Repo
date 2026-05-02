<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TicketTypeRequest;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketTypeController extends Controller
{
    public function index(Request $request): View
    {
        $query = TicketType::query()->orderBy('sort_order')->orderBy('name');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $visibility = $request->query('visibility');
        if (in_array($visibility, ['public', 'hidden', 'invite_only'], true)) {
            $query->where('visibility', $visibility);
        }

        $isActive = $request->query('is_active');
        if ($isActive === '1' || $isActive === '0') {
            $query->where('is_active', $isActive === '1');
        }

        $ticketScope = (string) $request->query('ticket_scope', '');
        if ($ticketScope === 'generic') {
            $query->whereNull('event_id');
        } elseif ($ticketScope === 'event') {
            $query->whereNotNull('event_id');
        }

        $eventId = trim((string) $request->query('event_id', ''));
        if ($eventId !== '') {
            $query->where('event_id', $eventId);
        }

        $eventsForFilter = Event::query()
            ->orderByDesc('starts_at')
            ->orderBy('name')
            ->limit(400)
            ->get(['id', 'name', 'slug', 'status']);

        $ticketTypes = $query
            ->with(['event' => static fn ($q) => $q->select(['id', 'name', 'slug'])])
            ->paginate(15)
            ->withQueryString();

        return view('admin.ticket-types.index', [
            'ticketTypes' => $ticketTypes,
            'search' => $search,
            'visibility' => $visibility,
            'isActive' => $isActive,
            'eventId' => $eventId,
            'ticketScope' => $ticketScope,
            'eventsForFilter' => $eventsForFilter,
        ]);
    }

    public function create(): View
    {
        $ticketType = new TicketType([
            'price_cents' => 0,
            'seat_enabled' => false,
            'min_per_order' => 1,
            'visibility' => 'public',
            'fee_percent' => 0,
            'fee_type' => 'absorb',
            'requires_approval' => false,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $events = Event::query()
            ->orderByDesc('starts_at')
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'slug', 'status']);

        return view('admin.ticket-types.create', compact('ticketType', 'events'));
    }

    public function store(TicketTypeRequest $request): RedirectResponse
    {
        TicketType::create($request->validatedForPersistence());

        return redirect()
            ->route('admin.ticket-types.index')
            ->with('toast_success', __('Ticket type created.'));
    }

    public function edit(TicketType $ticketType): View
    {
        $events = Event::query()
            ->orderByDesc('starts_at')
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'slug', 'status']);

        return view('admin.ticket-types.edit', compact('ticketType', 'events'));
    }

    public function update(TicketTypeRequest $request, TicketType $ticketType): RedirectResponse
    {
        $ticketType->update($request->validatedForPersistence());

        return redirect()
            ->route('admin.ticket-types.index')
            ->with('toast_success', __('Ticket type updated.'));
    }

    public function destroy(TicketType $ticketType): RedirectResponse
    {
        $ticketType->delete();

        return redirect()
            ->route('admin.ticket-types.index')
            ->with('toast_success', __('Ticket type deleted.'));
    }
}
