<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Requests\Organizer\UpdateSeatPlannerLayoutRequest;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\VenueLayout;
use App\Models\VenueSeat;
use App\Services\EventPublishReadinessService;
use App\Services\SeatLayoutEditGate;
use App\Services\SeatPlannerLayoutService;
use App\Support\SeatMapPalette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class EventSeatPlannerController extends Controller
{
    use AuthorizesOrganizerEvent;

    private const EDIT_BLOCKED_LIVE_MESSAGE = 'This seat map is locked while your event is live. Use “Enable editing” on this page to unlock changes.';

    public function __construct(
        private readonly SeatPlannerLayoutService $layouts,
        private readonly EventPublishReadinessService $publishReadiness,
        private readonly SeatLayoutEditGate $seatLayoutEditGate,
    ) {}

    public function edit(Request $request, Event $event): View|RedirectResponse
    {
        $this->authorizeEventBrowseSeatPlanner($event);

        $format = (string) ($event->event_format ?? 'in_person');
        if ($format === 'virtual') {
            return redirect()
                ->route('organizer.events.edit', ['event' => $event->id])
                ->with('toast_error', 'Seat builder is not available for virtual events.');
        }

        $record = $this->layouts->getOrCreateLayout($event);

        $initialLayout = $this->resolveInitialLayoutForEditor($record);
        $user = Auth::user();
        $canConfigure = $user ? Gate::forUser($user)->allows('configure', $event) : false;
        $readOnly = $this->seatLayoutEditGate->isEditingBlocked($event, $request)
            || ! $canConfigure;
        $showUnlockSeatLayoutEditing = $record->isLocked()
            && $event->status !== 'draft'
            && $readOnly;
        $showSeatLayoutEditingUnlockedNotice = $record->isLocked()
            && $event->status !== 'draft'
            && ! $readOnly
            && $this->seatLayoutEditGate->isUnlockedInSession($event, $request);

        // Include inactive reserved types so organizers can assign rows/tables before publishing the map.
        // Seat rows are written to `venue_seats` on publish; buyers still only see active types at checkout.
        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('seat_enabled', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'name'])
            ->map(static fn (TicketType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'color_hex' => SeatMapPalette::hexForTicketTypeId((string) $t->id),
            ])
            ->values()
            ->all();

        $draftForCount = is_string($record->draft_json) && trim($record->draft_json) !== ''
            ? (string) $record->draft_json
            : (is_string($record->published_json) ? (string) $record->published_json : '');
        $initialSeatCount = $this->layouts->countSeatsInLayoutJson($draftForCount !== '' ? $draftForCount : null);

        return view('events.seat-design', [
            'event' => $event,
            'showUnlockSeatLayoutEditing' => $showUnlockSeatLayoutEditing,
            'showSeatLayoutEditingUnlockedNotice' => $showSeatLayoutEditingUnlockedNotice,
            'unlockSeatLayoutEditingUrl' => route('events.seat-design.unlock-editing', $event),
            'seatPlannerConfig' => [
                'saveUrl' => route('events.seat-design.update', $event),
                'publishUrl' => route('events.seat-design.publish', $event),
                'initialLayout' => $initialLayout,
                'ticketTypes' => $ticketTypes,
                'readOnly' => $readOnly,
                'eventCapacity' => $event->capacity,
                'initialSeatCount' => $initialSeatCount,
            ],
        ]);
    }

    public function unlockEditing(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEventConfigure($event);

        $format = (string) ($event->event_format ?? 'in_person');
        if ($format === 'virtual') {
            return redirect()
                ->route('organizer.events.edit', ['event' => $event->id])
                ->with('toast_error', 'Seat builder is not available for virtual events.');
        }

        $record = $this->layouts->getOrCreateLayout($event);
        if (! $record->isLocked() || $event->status === 'draft') {
            return redirect()->route('events.seat-design', $event);
        }

        $this->seatLayoutEditGate->unlock($event, $request);

        return redirect()
            ->route('events.seat-design', $event)
            ->with('toast_success', __('Editing is enabled. Saving changes after tickets have sold may cause seat or order conflicts—review carefully.'));
    }

    public function update(UpdateSeatPlannerLayoutRequest $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $record = $this->layouts->getOrCreateLayout($event);
        if ($this->seatLayoutEditGate->isEditingBlocked($event, $request)) {
            return response()->json([
                'ok' => false,
                'message' => self::EDIT_BLOCKED_LIVE_MESSAGE,
            ], 403);
        }

        $request->validated();
        /** @var array<string, mixed>|null $layout */
        $layout = $request->input('layout');
        if (! is_array($layout)) {
            abort(422, 'Invalid layout payload.');
        }
        $sectionValidationError = $this->layouts->validateRowSectionLabelsInLayout($layout);
        if (is_string($sectionValidationError) && $sectionValidationError !== '') {
            return response()->json([
                'ok' => false,
                'message' => $sectionValidationError,
            ], 422);
        }
        if ($this->layouts->countSeatsInLayoutArray($layout) < 1) {
            return response()->json([
                'ok' => false,
                'message' => 'Add at least one seat to the map before saving.',
            ], 422);
        }
        $this->layouts->saveDraft($event, $layout);

        return response()->json([
            'ok' => true,
            'message' => 'Layout saved.',
            'publish_readiness' => $this->publishReadiness->evaluate($event),
        ]);
    }

    public function publish(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventOwner($event);

        $record = $this->layouts->getOrCreateLayout($event);

        if ($this->seatLayoutEditGate->isEditingBlocked($event, $request)) {
            return response()->json([
                'ok' => false,
                'message' => self::EDIT_BLOCKED_LIVE_MESSAGE,
            ], 403);
        }

        $format = (string) ($event->event_format ?? 'in_person');
        if ($format === 'virtual') {
            return response()->json([
                'ok' => false,
                'message' => 'Seat builder is not available for virtual events.',
            ], 422);
        }

        $draftJson = (string) ($record->draft_json ?? '');
        if ($draftJson === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Draw your seating layout before publishing.',
            ], 422);
        }

        $sectionValidationError = $this->layouts->validateRowSectionLabelsInLayoutJson($draftJson);
        if (is_string($sectionValidationError) && $sectionValidationError !== '') {
            return response()->json([
                'ok' => false,
                'message' => $sectionValidationError,
            ], 422);
        }

        $seatCount = $this->layouts->countSeatsInLayoutJson($draftJson);
        if ($seatCount < 1) {
            return response()->json([
                'ok' => false,
                'message' => 'Add at least one seat to the map before publishing.',
            ], 422);
        }

        if (! $this->layouts->hasAtLeastOneSectionInLayoutJson($draftJson)) {
            return response()->json([
                'ok' => false,
                'message' => 'Add at least one section name to the layout before publishing.',
            ], 422);
        }

        $inactiveTypeNames = [];
        foreach ($this->layouts->listTicketTypeIdsUsedInLayoutJson($draftJson) as $tid) {
            $tt = TicketType::query()->forEvent((string) $event->id)->whereKey($tid)->first();
            if (! $tt || ! $tt->is_active || ! $tt->seat_enabled) {
                $inactiveTypeNames[] = $tt?->name ?? 'Unknown ticket type';
            }
        }
        $inactiveTypeNames = array_values(array_unique(array_filter($inactiveTypeNames)));
        if ($inactiveTypeNames !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'The layout references ticket types that are inactive or not seat-enabled: '.implode(', ', $inactiveTypeNames).'.',
            ], 422);
        }

        $venueLayout = $this->layouts->publishDraft($event, Auth::user());

        Log::info('seat_layout_published', [
            'event_id' => $event->id,
            'venue_layout_id' => $venueLayout->id,
            'published_by' => Auth::id(),
        ]);

        // Detect orphaned sold/held seats whose seat_ref was removed from the layout
        $currentSeatRefs = $this->layouts->extractSeatRefsFromLayoutJson(
            $venueLayout->published_json ? (string) $venueLayout->published_json : null,
        );

        $orphanedCount = $venueLayout->seats()
            ->whereIn('status', ['sold', 'held_online', 'held_offline'])
            ->when(! empty($currentSeatRefs), fn ($q) => $q->whereNotIn('seat_ref', $currentSeatRefs))
            ->when(empty($currentSeatRefs), fn ($q) => $q)
            ->count();

        return response()->json([
            'ok' => true,
            'message' => 'Published seat map is now visible to buyers.',
            'publish_readiness' => $this->publishReadiness->evaluate($event->fresh()),
            'warning' => $orphanedCount > 0
                ? "{$orphanedCount} sold/held seat(s) are no longer in the layout. Their orders are unaffected."
                : null,
        ]);
    }

    public function blocking(Request $request, Event $event): View
    {
        $this->authorizeEventConfigure($event);

        $dataUrl = route('events.seat-blocking.data', ['event' => $event->id]);
        $toggleUrl = route('events.seat-blocking.toggle', ['event' => $event->id]);

        return view('events.seat-blocking', [
            'event' => $event,
            'dataUrl' => $dataUrl,
            'toggleUrl' => $toggleUrl,
        ]);
    }

    public function blockingData(Request $request, Event $event, SeatPlannerLayoutService $seatMaps): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        return response()->json($seatMaps->publishedPayloadForOrganizerBlocking($event));
    }

    public function toggleBlockedSeat(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'seat_id' => ['required', 'uuid'],
        ]);

        $seatId = (string) $data['seat_id'];

        /** @var VenueSeat|null $seat */
        $seat = DB::transaction(function () use ($event, $seatId): ?VenueSeat {
            $seat = VenueSeat::query()
                ->whereKey($seatId)
                ->with('layout')
                ->lockForUpdate()
                ->first();

            if (! $seat || ! $seat->layout || (string) $seat->layout->event_id !== (string) $event->id) {
                return null;
            }

            $current = (string) ($seat->status ?? '');
            if (in_array($current, ['sold', 'held_online', 'held_offline'], true)) {
                abort(422, 'This seat cannot be blocked because it is sold or reserved.');
            }

            if ($current === 'available') {
                $seat->status = 'blocked';
                $seat->held_until = null;
                $seat->held_by_order_id = null;
                $seat->save();

                return $seat;
            }

            if ($current === 'blocked') {
                $seat->status = 'available';
                $seat->held_until = null;
                $seat->held_by_order_id = null;
                $seat->save();

                return $seat;
            }

            abort(422, 'This seat cannot be blocked from its current state.');
        });

        if (! $seat) {
            return response()->json(['ok' => false, 'message' => 'Seat not found.'], 404);
        }

        return response()->json([
            'ok' => true,
            'seat_id' => $seat->id,
            'status' => $seat->status,
        ]);
    }

    /**
     * Prefer draft; if empty, fall back to published snapshot so reopening the editor matches the live map.
     *
     * @return array<string, mixed>|null
     */
    private function resolveInitialLayoutForEditor(VenueLayout $record): ?array
    {
        if ($record->draft_json !== null && $record->draft_json !== '') {
            $draft = json_decode((string) $record->draft_json, true);
            if (is_array($draft)) {
                return $draft;
            }
        }

        if ($record->published_json !== null && $record->published_json !== '') {
            $published = json_decode((string) $record->published_json, true);
            if (is_array($published)) {
                return $published;
            }
        }

        return null;
    }
}
