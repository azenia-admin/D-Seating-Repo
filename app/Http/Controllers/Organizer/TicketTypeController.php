<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\StoreTicketTypeRequest;
use App\Models\Event;
use App\Support\EventVenueMapTicketPreview;
use App\Models\TicketType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketTypeController extends Controller
{
    use AuthorizesOrganizerEvent;

    private function redirectAfterChange(Event $event, Request $request): RedirectResponse
    {
        $redirect = redirect()->route('organizer.events.registration.tickets', $event);

        // When ticket types are edited inside the Registration "drawer", we redirect with a marker
        // so the parent page can close the panel and refresh. Non-embed behavior is unchanged.
        if ($request->boolean('embed')) {
            $redirect = redirect()->route('organizer.events.registration.tickets', [
                'event' => $event->id,
                'drawer_done' => 1,
            ]);
        }

        return $redirect;
    }

    public function index(Event $event): View
    {
        $this->authorizeEventBrowseTicketCatalog($event);

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->withCount('venueSeats')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $venuePreview = EventVenueMapTicketPreview::organizerTicketSurfaces($event);

        return view('events.ticket-types.index', array_merge(
            compact('event', 'ticketTypes'),
            $venuePreview,
        ));
    }

    public function create(Event $event): View
    {
        $this->authorizeEventConfigure($event);

        $editId = request()->query('edit');
        if ($editId) {
            $ticketType = TicketType::query()
                ->where('event_id', $event->id)
                ->findOrFail($editId);
        } else {
            $ticketType = new TicketType([
                'min_per_order' => 1,
                'visibility' => 'public',
                'fee_percent' => 0,
                'fee_type' => 'absorb',
                'requires_approval' => false,
                'is_active' => true,
            ]);
        }

        return view('events.ticket-types.create', compact('event', 'ticketType'));
    }

    public function store(Event $event, StoreTicketTypeRequest $request): RedirectResponse
    {
        $this->authorizeEventConfigure($event);

        $validated = $request->validated();

        $ticketType = TicketType::create([
            'event_id' => $event->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_cents' => (int) round(((float) $validated['price']) * 100),
            'seat_enabled' => (bool) ($validated['seat_enabled'] ?? false),
            'quantity_total' => $validated['quantity_total'] ?? null,
            'sales_start_at' => $validated['sales_start_at'] ?? null,
            'sales_end_at' => $validated['sales_end_at'] ?? null,
            'min_per_order' => $validated['min_per_order'] ?? 1,
            'max_per_order' => $validated['max_per_order'] ?? null,
            'visibility' => $validated['visibility'] ?? 'public',
            'fee_percent' => $validated['fee_percent'] ?? 0,
            'fee_type' => $validated['fee_type'] ?? 'absorb',
            'requires_approval' => false,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return $this->redirectAfterChange($event, $request)
            ->with('toast_success', "Ticket type \"{$ticketType->name}\" created.")
            ->with('success', 'Ticket created successfully.');
    }

    public function edit(Event $event, TicketType $ticketType): View
    {
        $this->authorizeEventConfigure($event);
        abort_if($ticketType->event_id !== $event->id, 404);

        return view('events.ticket-types.edit', compact('event', 'ticketType'));
    }

    public function update(Event $event, TicketType $ticketType, StoreTicketTypeRequest $request): RedirectResponse
    {
        $this->authorizeEventConfigure($event);
        abort_if($ticketType->event_id !== $event->id, 404);

        $validated = $request->validated();

        $ticketType->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_cents' => (int) round(((float) $validated['price']) * 100),
            'seat_enabled' => (bool) ($validated['seat_enabled'] ?? false),
            'quantity_total' => $validated['quantity_total'] ?? null,
            'sales_start_at' => $validated['sales_start_at'] ?? null,
            'sales_end_at' => $validated['sales_end_at'] ?? null,
            'min_per_order' => $validated['min_per_order'] ?? 1,
            'max_per_order' => $validated['max_per_order'] ?? null,
            'visibility' => $validated['visibility'] ?? 'public',
            'fee_percent' => $validated['fee_percent'] ?? 0,
            'fee_type' => $validated['fee_type'] ?? 'absorb',
            'requires_approval' => false,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return $this->redirectAfterChange($event, $request)
            ->with('toast_success', "Ticket type \"{$ticketType->name}\" updated.")
            ->with('success', 'Ticket updated successfully.');
    }

    public function destroy(Request $request, Event $event, TicketType $ticketType): RedirectResponse|JsonResponse
    {
        $this->authorizeEventConfigure($event);
        abort_if($ticketType->event_id !== $event->id, 404);

        $hasSoldLines = $ticketType->orderLines()
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['paid', 'free']))
            ->exists();

        if ($hasSoldLines) {
            $msg = "Cannot delete \"{$ticketType->name}\" — it has sold order lines.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return $this->redirectAfterChange($event, $request)->with('toast_error', $msg);
        }

        $name = $ticketType->name;
        $ticketType->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Ticket type \"{$name}\" deleted.",
                'redirect' => null,
            ]);
        }

        return $this->redirectAfterChange($event, $request)
            ->with('toast_success', "Ticket type \"{$name}\" deleted.")
            ->with('success', 'Ticket deleted successfully.');
    }
}
