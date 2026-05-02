<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\TicketType;
use App\Services\PublicAccessCodeService;
use App\Services\PublicEventDisplayLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicVirtualTicketsController extends Controller
{
    public function __construct(
        private readonly PublicEventDisplayLinkService $displayLinks,
        private readonly PublicAccessCodeService $accessCodes,
    ) {}

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        if ($event->status !== 'published') {
            abort(404);
        }
        if ($event->is_private) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked()) {
            return response()
                ->view('public.pre-event-locked', ['event' => $event], 403);
        }

        $format = (string) ($event->event_format ?? 'in_person');
        if ($format === 'virtual') {
            // Always allowed for fully virtual events.
        } elseif ($format === 'hybrid') {
            $choice = (string) $request->session()->get(PublicEventAttendController::sessionKey($event->id), '');
            if ($choice !== 'virtual') {
                return redirect()->route('public.event.attend', ['slug' => $slug]);
            }
        } else {
            abort(404);
        }

        $now = now();
        $ctx = $this->displayLinks->checkoutContext($request, $event);
        $requirePublic = $ctx['require_public_visibility'];
        $allowedIds = $ctx['allowed_type_ids'];
        $acCtx = $this->accessCodes->checkoutContext($request, $event);
        $unlockIds = is_array($acCtx['unlocked_ticket_type_ids']) ? $acCtx['unlocked_ticket_type_ids'] : [];
        $appliedAccessCode = $acCtx['access_code'];

        $query = TicketType::query()
            ->forEvent((string) $event->id)
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($allowedIds !== null) {
            $query->whereIn('id', $allowedIds);
        } elseif ($unlockIds !== []) {
            $query->where(function ($q) use ($unlockIds) {
                $q->where('visibility', 'public')
                    ->orWhereIn('id', $unlockIds);
            });
        } else {
            $query->where('visibility', 'public');
        }

        // Virtual and hybrid-online flows are quantity-only; no seat map for these ticket types.
        $query->where('seat_enabled', false);

        $reqPubFor = function (TicketType $t) use ($requirePublic, $unlockIds): bool {
            if (! $requirePublic) {
                return false;
            }
            if ($unlockIds !== [] && in_array((string) $t->id, $unlockIds, true)) {
                return false;
            }

            return true;
        };

        $purchasableTickets = $query
            ->get()
            ->filter(fn (TicketType $t) => $t->isPurchasableAt($now, $reqPubFor($t)))
            ->values();

        $holdUrl = $this->displayLinks->appendDlQuery(
            route('checkout.hold', ['slug' => $slug]),
            $ctx['token'],
        ) ?? route('checkout.hold', ['slug' => $slug]);

        $publicEventShowUrl = $this->displayLinks->appendDlQuery(
            route('public.event.show', ['slug' => $event->slug]),
            $ctx['token'],
        ) ?? route('public.event.show', ['slug' => $event->slug]);

        $publicAccessCodeApplyUrl = $this->displayLinks->appendDlQuery(
            route('public.event.access-code.apply', ['slug' => $event->slug]),
            $ctx['token'],
        ) ?? route('public.event.access-code.apply', ['slug' => $event->slug]);
        $publicAccessCodeClearUrl = $this->displayLinks->appendDlQuery(
            route('public.event.access-code.clear', ['slug' => $event->slug]),
            $ctx['token'],
        ) ?? route('public.event.access-code.clear', ['slug' => $event->slug]);

        return view('public.virtual-tickets', [
            'event' => $event,
            'holdUrl' => $holdUrl,
            'purchasableTickets' => $purchasableTickets,
            'publicEventShowUrl' => $publicEventShowUrl,
            'buyerAppliedAccessCode' => $appliedAccessCode,
            'publicAccessCodeApplyUrl' => $publicAccessCodeApplyUrl,
            'publicAccessCodeClearUrl' => $publicAccessCodeClearUrl,
        ]);
    }
}
