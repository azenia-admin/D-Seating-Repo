<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Services\PublicAccessCodeService;
use App\Services\PublicEventDisplayLinkService;
use App\Services\SeatHoldReleaseService;
use App\Services\SeatPlannerLayoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PublicSeatMapController extends Controller
{
    public function __construct(
        private readonly SeatPlannerLayoutService $layouts,
        private readonly SeatHoldReleaseService $seatHoldRelease,
        private readonly PublicEventDisplayLinkService $displayLinks,
        private readonly PublicAccessCodeService $accessCodes,
    ) {}

    public function show(Request $request, string $slug): View|Response|RedirectResponse
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        $organizerPreview = $this->organizerMayPreviewSeatMapPage($request, $event);

        if ($event->status !== 'published' && ! $organizerPreview) {
            abort(404);
        }
        if ($event->is_private && ! $organizerPreview) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked() && ! $organizerPreview) {
            return response()
                ->view('public.pre-event-locked', ['event' => $event], 403);
        }

        if (($event->event_format ?? null) === 'virtual') {
            abort(404);
        }

        if (! $organizerPreview && ($redirect = $this->hybridSeatMapGuard($request, $event))) {
            return $redirect;
        }

        $this->seatHoldRelease->releaseExpiredOnlineHolds();

        $isHybrid = ($event->event_format ?? null) === 'hybrid';

        $ctx = $this->displayLinks->checkoutContext($request, $event);
        $dlToken = $ctx['token'];
        $dataUrl = $this->displayLinks->appendDlQuery(
            route('public.event.seat-map.data', ['slug' => $slug]),
            $dlToken,
        ) ?? route('public.event.seat-map.data', ['slug' => $slug]);
        $checkoutUrl = $this->displayLinks->appendDlQuery(
            route('checkout.hold', ['slug' => $slug]),
            $dlToken,
        ) ?? route('checkout.hold', ['slug' => $slug]);

        $seatMapBackUrl = $organizerPreview
            ? route('events.dashboard', ['event' => $event])
            : ($isHybrid
                ? ($this->displayLinks->appendDlQuery(
                    route('public.event.attend', ['slug' => $slug]),
                    $dlToken,
                ) ?? route('public.event.attend', ['slug' => $slug]))
                : ($this->displayLinks->appendDlQuery(
                    route('public.event.show', ['slug' => $slug]),
                    $dlToken,
                ) ?? route('public.event.show', ['slug' => $slug])));
        $seatMapBackLabel = $organizerPreview
            ? __('Back to dashboard')
            : ($isHybrid ? 'Back to attendance options' : 'Event details');

        return view('public.seat-map', [
            'event' => $event,
            'dataUrl' => $dataUrl,
            'checkoutUrl' => $checkoutUrl,
            'seatMapBackUrl' => $seatMapBackUrl,
            'seatMapBackLabel' => $seatMapBackLabel,
            'seatMapHoldAttendeeType' => 'in_person',
            'seatMapOrganizerPreview' => $organizerPreview,
        ]);
    }

    public function data(Request $request, string $slug): JsonResponse
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        $organizerPreview = $this->organizerMayPreviewSeatMapPage($request, $event);

        if ($event->status !== 'published' && ! $organizerPreview) {
            abort(404);
        }
        if ($event->is_private && ! $organizerPreview) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked() && ! $organizerPreview) {
            return response()->json(['message' => 'This event is not available yet.'], 403);
        }

        if (($event->event_format ?? null) === 'virtual') {
            abort(404);
        }

        if (! $organizerPreview && ($json = $this->hybridSeatMapDataBlock($request, $event))) {
            return $json;
        }

        $this->seatHoldRelease->releaseExpiredOnlineHolds();

        $ctx = $this->displayLinks->checkoutContext($request, $event);
        $acCtx = $this->accessCodes->checkoutContext($request, $event);
        $unlockIds = is_array($acCtx['unlocked_ticket_type_ids']) && $acCtx['unlocked_ticket_type_ids'] !== []
            ? $acCtx['unlocked_ticket_type_ids']
            : null;
        $payload = $this->layouts->publishedPayloadForBuyers($event, $ctx['allowed_type_ids'], $unlockIds);

        return response()->json($payload);
    }

    /**
     * Authenticated organizer / team member who may open the seat planner — allow previewing the public seat map while draft or gated.
     */
    private function organizerMayPreviewSeatMapPage(Request $request, Event $event): bool
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return false;
        }

        return Gate::forUser($user)->allows('browseSeatPlanner', $event);
    }

    private function hybridSeatMapDataBlock(Request $request, Event $event): ?JsonResponse
    {
        if (($event->event_format ?? null) !== 'hybrid') {
            return null;
        }

        $sessionKey = PublicEventAttendController::sessionKey($event->id);
        if ($request->query('attendee_type') === 'in_person') {
            $request->session()->put($sessionKey, 'in_person');
        }

        $choice = $request->session()->get($sessionKey);
        if ($choice === null || $choice === '') {
            return response()->json([
                'message' => 'Choose how you will attend before loading the seat map.',
            ], 409);
        }
        if ($choice === 'virtual') {
            return response()->json([
                'message' => 'Online tickets do not use the seat map.',
            ], 409);
        }

        return null;
    }

    private function hybridSeatMapGuard(Request $request, Event $event): ?RedirectResponse
    {
        if (($event->event_format ?? null) !== 'hybrid') {
            return null;
        }

        $sessionKey = PublicEventAttendController::sessionKey($event->id);
        if ($request->query('attendee_type') === 'in_person') {
            $request->session()->put($sessionKey, 'in_person');
        }

        $choice = $request->session()->get($sessionKey);
        $dlToken = $this->displayLinks->checkoutContext($request, $event)['token'];
        if ($choice === null || $choice === '') {
            $url = $this->displayLinks->appendDlQuery(
                route('public.event.attend', ['slug' => $event->slug]),
                $dlToken,
            ) ?? route('public.event.attend', ['slug' => $event->slug]);

            return redirect()->to($url);
        }
        if ($choice === 'virtual') {
            $url = $this->displayLinks->appendDlQuery(
                route('public.event.virtual-tickets', ['slug' => $event->slug]),
                $dlToken,
            ) ?? route('public.event.virtual-tickets', ['slug' => $event->slug]);

            return redirect()->to($url);
        }

        return null;
    }
}
