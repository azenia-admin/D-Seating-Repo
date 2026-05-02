<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Models\Event;
use App\Models\EventTeamMember;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\TicketType;
use App\Services\EventPublishReadinessService;
use App\Services\EventService;
use App\Services\EventValidationService;
use App\Services\PublicAccessCodeService;
use App\Services\PublicEventDisplayLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function __construct(
        private readonly EventService $events,
        private readonly EventValidationService $validator,
        private readonly EventPublishReadinessService $publishReadiness,
        private readonly PublicEventDisplayLinkService $publicDisplayLinks,
        private readonly PublicAccessCodeService $publicAccessCodes,
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $now = now();

        $query = $this->events->eventsAccessibleByUser((string) $user->getAuthIdentifier());
        $upcoming = (clone $query)->where(function ($q) use ($now) {
            $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
        })->paginate(10, ['*'], 'upcoming_page');

        $past = (clone $query)->where('ends_at', '<', $now)->paginate(10, ['*'], 'past_page');

        return view('events.index', [
            'upcoming' => $upcoming,
            'past' => $past,
        ]);
    }

    public function dashboard(Event $event): View
    {
        $this->authorize('viewOrganizerDashboard', $event);
        $user = Auth::user();
        $gate = $user ? Gate::forUser($user) : null;

        $canConfigure = (bool) ($gate?->allows('configure', $event) ?? false);
        $canViewOrders = (bool) ($gate?->allows('viewOrders', $event) ?? false);
        $canBrowseTicketCatalog = (bool) ($gate?->allows('browseTicketCatalog', $event) ?? false);
        $canDesignEvent = (bool) ($gate?->allows('designEvent', $event) ?? false);
        $canBrowseSeatPlanner = (bool) ($gate?->allows('browseSeatPlanner', $event) ?? false);
        $canBrowseSessions = (bool) ($gate?->allows('browseSessions', $event) ?? false);
        $canBrowseSpeakers = (bool) ($gate?->allows('browseSpeakers', $event) ?? false);
        $canViewTeam = (bool) ($gate?->allows('manageAsOwner', $event) ?? false);

        $completedOrdersCount = 0;
        $ticketsSold = 0;
        $grossRevenueCents = 0;
        $activeAttendeeCount = 0;
        $seatStats = [];

        if ($canViewOrders) {
            // Completed orders (paid + free)
            $completedOrders = Order::where('event_id', $event->id)
                ->whereIn('status', ['paid', 'free'])
                ->get(['id', 'total_cents']);

            $completedOrdersCount = $completedOrders->count();

            $ticketsSold = OrderLine::whereIn('order_id', $completedOrders->pluck('id'))
                ->where('status', 'active')
                ->count();

            $grossRevenueCents = (int) $completedOrders->sum('total_cents');

            // Active attendees: registrations that still count toward attendance (exclude cancelled/expired/refunded).
            // Prefer distinct attendee_id if present; fall back to line count when attendee records aren't created yet.
            $activeOrderIds = Order::query()
                ->where('event_id', $event->id)
                ->whereIn('status', ['paid', 'free', 'pending_payment'])
                ->pluck('id');

            $activeAttendeeCount = OrderLine::query()
                ->whereIn('order_id', $activeOrderIds)
                ->where('status', 'active')
                ->whereNotNull('attendee_id')
                ->distinct('attendee_id')
                ->count('attendee_id');

            if ($activeAttendeeCount < 1) {
                $activeAttendeeCount = OrderLine::query()
                    ->whereIn('order_id', $activeOrderIds)
                    ->where('status', 'active')
                    ->count();
            }

            // Seat availability summary
            $venueLayout = $event->venueLayout;
            $seatStats = $venueLayout
                ? $venueLayout->seats()
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->toArray()
                : [];
        }

        $event->loadMissing(['organizer']);
        $eventOrganizerDisplayName = trim((string) ($event->organizer?->name ?? ''));
        if ($eventOrganizerDisplayName === '' && $event->organizer) {
            $eventOrganizerDisplayName = trim((string) ($event->organizer->email ?? ''));
        }
        if ($eventOrganizerDisplayName === '') {
            $eventOrganizerDisplayName = trim((string) ($event->organizer_name ?? ''));
        }

        return view('events.dashboard', [
            'event' => $event,
            'totalAttendees' => $completedOrdersCount,
            'activeAttendees' => $activeAttendeeCount,
            'ticketsSold' => $ticketsSold,
            'grossRevenueCents' => $grossRevenueCents,
            'seatStats' => $seatStats,
            'publishReadiness' => $this->publishReadiness->evaluate($event),
            'eventOrganizerDisplayName' => $eventOrganizerDisplayName,
            'dashboardTeam' => $this->buildDashboardTeamPanel($event, $eventOrganizerDisplayName),
            'canConfigureDashboard' => $canConfigure,
            'canViewOrdersDashboard' => $canViewOrders,
            'canBrowseTicketCatalogDashboard' => $canBrowseTicketCatalog,
            'canDesignEventDashboard' => $canDesignEvent,
            'canBrowseSeatPlannerDashboard' => $canBrowseSeatPlanner,
            'canBrowseSessionsDashboard' => $canBrowseSessions,
            'canBrowseSpeakersDashboard' => $canBrowseSpeakers,
            'canViewTeamDashboard' => $canViewTeam,
        ]);
    }

    /**
     * @return array{
     *     roster: list<array{name: string, role: string}>,
     *     access_count: int,
     *     pending_invite_count: int
     * }
     */
    private function buildDashboardTeamPanel(Event $event, string $eventOrganizerDisplayName): array
    {
        $ownerLabel = $eventOrganizerDisplayName !== ''
            ? $eventOrganizerDisplayName
            : __('Event owner');

        $organizer = $event->organizer;
        $organizerEmailNorm = $organizer
            ? EventTeamMember::normalizeInviteEmail((string) $organizer->email)
            : '';

        $accepted = $event->teamMembers()
            ->accepted()
            ->with(['user', 'eventRole'])
            ->orderBy('accepted_at')
            ->get()
            ->filter(function (EventTeamMember $m) use ($organizerEmailNorm, $event): bool {
                if ($m->user_id && (string) $m->user_id === (string) $event->organizer_id) {
                    return false;
                }
                if ($organizerEmailNorm !== '' && EventTeamMember::normalizeInviteEmail((string) $m->invite_email) === $organizerEmailNorm) {
                    return false;
                }

                return true;
            })
            ->values();

        $roster = [];
        $roster[] = ['name' => $ownerLabel, 'role' => __('Owner')];

        foreach ($accepted as $m) {
            $name = '';
            if ($m->user) {
                $name = trim($m->user->first_name.' '.$m->user->last_name);
            }
            if ($name === '' && ($m->invite_first_name || $m->invite_last_name)) {
                $name = trim(($m->invite_first_name ?? '').' '.($m->invite_last_name ?? ''));
            }
            if ($name === '') {
                $name = (string) ($m->invite_email ?: __('Team member'));
            }

            if ($m->event_role_id && $m->eventRole) {
                $roleLabel = (string) $m->eventRole->name;
            } elseif ($m->role === EventTeamMember::ROLE_EVENT_ADMIN) {
                $roleLabel = __('Event admin');
            } else {
                $roleLabel = __('Event staff');
            }

            $roster[] = ['name' => $name, 'role' => $roleLabel];
        }

        return [
            'roster' => $roster,
            'access_count' => count($roster),
            'pending_invite_count' => (int) $event->teamMembers()->pending()->count(),
        ];
    }

    public function details(Event $event): View
    {
        $this->authorizeEventConfigure($event);

        return view('events.details', [
            'event' => $event,
        ]);
    }

    public function updateDetails(Request $request, Event $event): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof \App\Models\User, 403);

        $configureAccess = Gate::forUser($user)->inspect('configure', $event);
        if ($configureAccess->denied()) {
            $member = $event->teamMembers()
                ->where('user_id', (string) $user->id)
                ->latest('created_at')
                ->first(['id', 'role', 'event_role_id', 'accepted_at', 'revoked_at']);

            $debug = [
                'user_id' => (string) $user->id,
                'user_email' => (string) ($user->email ?? ''),
                'event_id' => (string) $event->id,
                'has_team_row' => $member !== null,
                'member_row_id' => $member?->id,
                'member_role' => $member?->role,
                'member_event_role_id' => $member?->event_role_id,
                'member_accepted_at' => $member?->accepted_at?->toIso8601String(),
                'member_revoked_at' => $member?->revoked_at?->toIso8601String(),
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            ];

            Log::warning('Event details update unauthorized.', $debug);

            return back()
                ->withInput()
                ->with('toast_error', 'Access denied while saving event details. Check debug in logs.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'timezone' => ['required', 'string', 'max:64'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'location_address' => ['nullable', 'string'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $this->events->updateEvent($event, [
            ...$data,
            // Prefer request->boolean: unchecked checkbox + hidden "0" yields string "0", and (bool)"0" is true in PHP.
            'is_private' => $request->boolean('is_private'),
        ]);

        return redirect()->route('events.details', ['event' => $event->id])
            ->with('toast_success', 'Event details updated.');
    }

    public function design(Event $event): View
    {
        $this->authorizeEventConfigure($event);

        $website = $event->website()->first();

        return view('events.design', [
            'event' => $event,
            'website' => $website,
        ]);
    }

    public function updateDesign(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'about_content' => ['nullable', 'string'],
            'hero_image_path' => ['nullable', 'string', 'max:255'],
            'visible_tabs_string' => ['nullable', 'string'],
        ]);

        $tabs = [];
        $rawTabs = (string) ($data['visible_tabs_string'] ?? '');
        if (trim($rawTabs) !== '') {
            $tabs = array_values(array_filter(array_map(static fn ($t) => trim((string) $t), explode(',', $rawTabs))));
            $tabs = array_values(array_unique($tabs));
        }

        $this->events->updateDesign($event, [
            'about_content' => $data['about_content'] ?? null,
            'hero_image_path' => $data['hero_image_path'] ?? null,
            'visible_tabs' => $tabs,
        ]);

        // The organizer "Design" flow lives under /organizer/events/{id}/design
        return redirect()->route('organizer.events.design', ['event' => $event->id])
            ->with('toast_success', 'Event design updated.');
    }

    public function publish(Event $event): RedirectResponse
    {
        $this->authorizeEventOwner($event);

        $errors = $this->validator->validateBeforePublish($event);
        if (count($errors) > 0) {
            throw ValidationException::withMessages([
                'publish' => $errors,
            ]);
        }

        $this->events->publishEvent($event);

        return redirect()->route('events.dashboard', ['event' => $event->id])
            ->with('toast_success', 'Event published.');
    }

    public function publicBrowse(): View
    {
        $sections = $this->events->publicBrowseEventSections(48);

        return view('public.events-index', [
            'eventsOnSale' => $sections['on_sale'],
            'eventsUpcoming' => $sections['upcoming'],
        ]);
    }

    public function publicShow(Request $request, string $slug): View
    {
        $event = $this->events->getEventBySlug($slug);
        if (! $event || $event->status !== 'published') {
            abort(404);
        }
        if ($event->is_private) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked()) {
            return response()
                ->view('public.pre-event-locked', ['event' => $event], 403);
        }

        $event->loadMissing([
            'website',
            'galleries',
            'carousels',
        ]);
        $website = $event->website;
        $event->loadMissing('organizer');
        $event->loadMissing('venueLayout');
        $publishedJson = $event->venueLayout?->published_json;
        $event->loadApplicableTicketTypes();
        $event->load([
            'speakers' => fn ($q) => $q
                ->whereIn('status', ['confirmed', 'invited'])
                ->orderBy('sort_order')
                ->orderBy('last_name')
                ->orderBy('first_name'),
        ]);

        $displayContext = $this->publicDisplayLinks->applyToRequest($request, $event);
        if ($displayContext['link'] !== null) {
            $filtered = $this->publicDisplayLinks->filterTicketTypes($event->ticketTypes, $displayContext['link']);
            $event->setRelation('ticketTypes', $filtered);
        }

        $limitedDisplayLinkActive = $displayContext['link'] !== null;
        $requirePublicTicketVisibility = ! $limitedDisplayLinkActive;
        $displayToken = $displayContext['token'];

        $appliedAccessCode = $this->publicAccessCodes->resolveFromSession($request, $event);
        $buyerAccessCodeUnlockTypeIds = [];
        if ($appliedAccessCode) {
            $buyerAccessCodeUnlockTypeIds = array_values(array_filter(array_map('strval', (array) ($appliedAccessCode->unlocks_ticket_type_ids ?? []))));
        }
        if ($buyerAccessCodeUnlockTypeIds !== []) {
            $existingIds = $event->ticketTypes->pluck('id')->map(fn ($id) => (string) $id)->all();
            $missingIds = array_values(array_diff($buyerAccessCodeUnlockTypeIds, $existingIds));
            if ($missingIds !== []) {
                $unlockTts = TicketType::query()
                    ->forEvent((string) $event->id)
                    ->whereIn('id', $missingIds)
                    ->get();
                if ($unlockTts->isNotEmpty()) {
                    $merged = $event->ticketTypes
                        ->concat($unlockTts)
                        ->sortBy(fn (TicketType $t) => sprintf('%05d-%s', (int) ($t->sort_order ?? 0), (string) $t->name));
                    $event->setRelation('ticketTypes', $merged->values());
                }
            }
        }

        $now = now();
        $reqPubListing = function (TicketType $t) use ($requirePublicTicketVisibility, $buyerAccessCodeUnlockTypeIds): bool {
            if (! $requirePublicTicketVisibility) {
                return false;
            }
            if ($buyerAccessCodeUnlockTypeIds !== [] && in_array((string) $t->id, $buyerAccessCodeUnlockTypeIds, true)) {
                return false;
            }

            return true;
        };
        $ticketsOnSale = $event->ticketTypes->contains(fn (TicketType $t) => $t->isPurchasableAt($now, $reqPubListing($t)));
        $ticketSalesBlockMessage = null;
        if (! $ticketsOnSale) {
            foreach ($event->ticketTypes as $tt) {
                $rp = $reqPubListing($tt);
                if (! $tt->isPurchasableAt($now, $rp)) {
                    $ticketSalesBlockMessage = $tt->buyerFacingSalesBlockReason($now, $event->timezone, $rp);
                    if ($ticketSalesBlockMessage) {
                        break;
                    }
                }
            }
            $ticketSalesBlockMessage = $ticketSalesBlockMessage ?? __('No tickets are on sale at this time.');
        }

        $onSubdomain = $request->routeIs('public.event.show.subdomain');

        if ($onSubdomain) {
            $publicAccessCodeApplyUrl = $this->publicDisplayLinks->appendDlQuery(
                route('public.event.access-code.apply.subdomain', ['slug' => $event->slug]),
                $displayToken,
            ) ?? route('public.event.access-code.apply.subdomain', ['slug' => $event->slug]);
            $publicAccessCodeClearUrl = $this->publicDisplayLinks->appendDlQuery(
                route('public.event.access-code.clear.subdomain', ['slug' => $event->slug]),
                $displayToken,
            ) ?? route('public.event.access-code.clear.subdomain', ['slug' => $event->slug]);
        } else {
            $publicAccessCodeApplyUrl = $this->publicDisplayLinks->appendDlQuery(
                route('public.event.access-code.apply', ['slug' => $event->slug]),
                $displayToken,
            ) ?? route('public.event.access-code.apply', ['slug' => $event->slug]);
            $publicAccessCodeClearUrl = $this->publicDisplayLinks->appendDlQuery(
                route('public.event.access-code.clear', ['slug' => $event->slug]),
                $displayToken,
            ) ?? route('public.event.access-code.clear', ['slug' => $event->slug]);
        }

        $hasSeatMap = is_string($publishedJson) && trim($publishedJson) !== '';

        $showRoute = $onSubdomain ? 'public.event.show.subdomain' : 'public.event.show';
        $seatMapRoute = $onSubdomain ? 'public.event.seat-map.subdomain' : 'public.event.seat-map';
        $virtualTicketsRoute = $onSubdomain ? 'public.event.virtual-tickets.subdomain' : 'public.event.virtual-tickets';
        $attendRoute = $onSubdomain ? 'public.event.attend.subdomain' : 'public.event.attend';

        $publicEventShowUrl = route($showRoute, ['slug' => $event->slug]);
        $publicEventShowUrl = $this->publicDisplayLinks->appendDlQuery($publicEventShowUrl, $displayToken)
            ?? $publicEventShowUrl;

        $publicSeatMapUrl = $this->publicDisplayLinks->appendDlQuery(
            route($seatMapRoute, ['slug' => $event->slug]),
            $displayToken,
        ) ?? route($seatMapRoute, ['slug' => $event->slug]);

        $publicVirtualTicketsUrl = $this->publicDisplayLinks->appendDlQuery(
            route($virtualTicketsRoute, ['slug' => $event->slug]),
            $displayToken,
        ) ?? route($virtualTicketsRoute, ['slug' => $event->slug]);

        $publicAttendUrl = $this->publicDisplayLinks->appendDlQuery(
            route($attendRoute, ['slug' => $event->slug]),
            $displayToken,
        ) ?? route($attendRoute, ['slug' => $event->slug]);

        $ctaState = $this->publicEventRegistrationCtaState($event, false, $hasSeatMap, $limitedDisplayLinkActive, $buyerAccessCodeUnlockTypeIds, $onSubdomain);
        $ctaState['publicCtaHref'] = $this->publicDisplayLinks->appendDlQuery($ctaState['publicCtaHref'], $displayToken);

        return view('public.event', array_merge([
            'event' => $event,
            'website' => $website,
            'isPreview' => false,
            'is_preview' => false,
            'hasSeatMap' => $hasSeatMap,
            'ticketsOnSale' => $ticketsOnSale,
            'ticketSalesBlockMessage' => $ticketSalesBlockMessage,
            'buyerDisplayLinkNotice' => $displayContext['notice'],
            'buyerDisplayLinkLabel' => $displayContext['link']?->label,
            'buyerDisplayLinkActive' => $limitedDisplayLinkActive,
            'buyerAppliedAccessCode' => $appliedAccessCode,
            'buyerAccessCodeUnlockTypeIds' => $buyerAccessCodeUnlockTypeIds,
            'publicAccessCodeApplyUrl' => $publicAccessCodeApplyUrl,
            'publicAccessCodeClearUrl' => $publicAccessCodeClearUrl,
            'publicEventShowUrl' => $publicEventShowUrl,
            'publicSeatMapUrl' => $publicSeatMapUrl,
            'publicVirtualTicketsUrl' => $publicVirtualTicketsUrl,
            'publicAttendUrl' => $publicAttendUrl,
        ], $ctaState));
    }

    public function preview(Request $request, string $slug): View
    {
        $event = $this->events->getEventBySlug($slug);
        if (! $event) {
            abort(404);
        }

        $onSubdomain = $request->routeIs('public.event.preview.subdomain');
        $seatMapRoute = $onSubdomain ? 'public.event.seat-map.subdomain' : 'public.event.seat-map';
        $publicSeatMapUrl = route($seatMapRoute, ['slug' => $event->slug]);

        $event->loadMissing([
            'website',
            'galleries',
            'carousels',
        ]);
        $website = $event->website;
        $event->loadMissing('organizer');
        $event->loadMissing('venueLayout');
        $layout = $event->venueLayout;
        $draftJson = $layout?->draft_json;
        $publishedJson = $layout?->published_json;
        $hasSeatMapPreview = (is_string($draftJson) && trim($draftJson) !== '')
            || (is_string($publishedJson) && trim($publishedJson) !== '');
        $event->loadApplicableTicketTypes();
        $event->load([
            'speakers' => fn ($q) => $q
                ->whereIn('status', ['confirmed', 'invited'])
                ->orderBy('sort_order')
                ->orderBy('last_name')
                ->orderBy('first_name'),
        ]);

        return view('public.event', array_merge([
            'event' => $event,
            'website' => $website,
            'isPreview' => true,
            'is_preview' => true,
            'hasSeatMap' => $hasSeatMapPreview,
            'ticketsOnSale' => $event->hasPurchasableTicketTypeAt(),
            'ticketSalesBlockMessage' => $event->buyerFacingTicketSalesBlockMessage(now(), $event->timezone),
            'publicSeatMapUrl' => $publicSeatMapUrl,
        ], $this->publicEventRegistrationCtaState($event, true, $hasSeatMapPreview, false, [], $onSubdomain)));
    }

    /**
     * @return array{
     *     publicCtaHref: ?string,
     *     publicCtaLabel: string,
     *     publicCtaDisabled: bool,
     *     publicCtaDisabledReason: ?string
     * }
     */
    private function publicEventRegistrationCtaState(
        Event $event,
        bool $isPreview,
        bool $hasSeatMapForFlow,
        bool $limitedDisplayLinkActive = false,
        array $buyerAccessCodeUnlockTypeIds = [],
        bool $useSubdomainRoutes = false,
    ): array {
        $eventFormat = (string) ($event->event_format ?? 'in_person');
        if ($eventFormat === '') {
            $eventFormat = 'in_person';
        }

        $requirePublicTicketVisibility = ! $limitedDisplayLinkActive;
        $now = now();

        $reqPubForBuyer = function (TicketType $t) use ($requirePublicTicketVisibility, $buyerAccessCodeUnlockTypeIds): bool {
            if (! $requirePublicTicketVisibility) {
                return false;
            }
            if ($buyerAccessCodeUnlockTypeIds !== [] && in_array((string) $t->id, $buyerAccessCodeUnlockTypeIds, true)) {
                return false;
            }

            return true;
        };

        $typesForBuyer = $event->relationLoaded('ticketTypes')
            ? $event->ticketTypes
            : TicketType::query()->forEvent((string) $event->id)->orderBy('sort_order')->orderBy('name')->get();

        $ticketsOnSale = $typesForBuyer->contains(fn (TicketType $t) => $t->isPurchasableAt($now, $reqPubForBuyer($t)));

        $ticketSalesBlockMessage = null;
        if (! $ticketsOnSale) {
            foreach ($typesForBuyer as $tt) {
                $rp = $reqPubForBuyer($tt);
                if (! $tt->isPurchasableAt($now, $rp)) {
                    $ticketSalesBlockMessage = $tt->buyerFacingSalesBlockReason(
                        $now,
                        $event->timezone ?? config('app.timezone'),
                        $rp,
                    );
                    if ($ticketSalesBlockMessage) {
                        break;
                    }
                }
            }
            $ticketSalesBlockMessage = $ticketSalesBlockMessage ?? __('No tickets are on sale at this time.');
        }

        $nextOpensAt = null;
        if (! $ticketsOnSale) {
            $nextOpensAt = $typesForBuyer
                ->filter(function (TicketType $t) use ($now, $requirePublicTicketVisibility, $buyerAccessCodeUnlockTypeIds) {
                    if (! (bool) $t->is_active || ! $t->sales_start_at || ! $t->sales_start_at->gt($now)) {
                        return false;
                    }
                    if ($requirePublicTicketVisibility && (string) ($t->visibility ?? 'public') !== 'public') {
                        if ($buyerAccessCodeUnlockTypeIds === [] || ! in_array((string) $t->id, $buyerAccessCodeUnlockTypeIds, true)) {
                            return false;
                        }
                    }

                    return true;
                })
                ->map(fn (TicketType $t) => $t->sales_start_at)
                ->sort()
                ->first();
        }

        $venueLayout = $event->venueLayout;
        $availableSeatCount = $venueLayout
            ? (int) $venueLayout->seats()->where('status', 'available')->count()
            : 0;

        $hasPurchasableGa = $typesForBuyer->contains(
            fn (TicketType $t) => ! $t->seat_enabled && $t->isPurchasableAt($now, $reqPubForBuyer($t)),
        );

        $tz = $event->timezone ?: 'UTC';
        $eventEnded = $event->ends_at && $event->ends_at->lt(now()->timezone($tz));

        $inPersonBlockedNoMap = $eventFormat === 'in_person' && ! $hasSeatMapForFlow && ! $hasPurchasableGa;
        $seatPathSoldOut = in_array($eventFormat, ['in_person', 'hybrid'], true)
            && $hasSeatMapForFlow
            && $availableSeatCount === 0
            && ! $hasPurchasableGa;

        $ctaDisabled = ! $isPreview && (
            $eventEnded
            || ! $ticketsOnSale
            || ($eventFormat === 'in_person' && ($inPersonBlockedNoMap || $seatPathSoldOut))
        );

        $ctaDisabledReason = null;
        if ($ctaDisabled) {
            if ($eventEnded) {
                $ctaDisabledReason = 'This event has ended.';
            } elseif (! $ticketsOnSale && $nextOpensAt) {
                $ctaDisabledReason = 'Registration opens soon';
            } elseif (! $ticketsOnSale && $ticketSalesBlockMessage) {
                $ctaDisabledReason = $ticketSalesBlockMessage;
            } elseif ($inPersonBlockedNoMap) {
                $ctaDisabledReason = 'Ticket sales are not available yet for this event.';
            } elseif ($seatPathSoldOut) {
                $ctaDisabledReason = 'This event is sold out.';
            } else {
                $ctaDisabledReason = 'Ticket sales are not available right now.';
            }
        }

        $ctaHref = null;
        $ctaLabel = 'Tickets';
        $virtualRoute = $useSubdomainRoutes ? 'public.event.virtual-tickets.subdomain' : 'public.event.virtual-tickets';
        $attendRoute = $useSubdomainRoutes ? 'public.event.attend.subdomain' : 'public.event.attend';
        $seatMapRoute = $useSubdomainRoutes ? 'public.event.seat-map.subdomain' : 'public.event.seat-map';
        if ($event->status === 'published') {
            if ($eventFormat === 'virtual') {
                $ctaLabel = 'Register now';
                $ctaHref = route($virtualRoute, ['slug' => $event->slug]);
            } elseif ($eventFormat === 'hybrid') {
                $ctaLabel = 'Get your ticket';
                $ctaHref = route($attendRoute, ['slug' => $event->slug]);
            } else {
                $ctaLabel = 'Select your seat';
                $ctaHref = route($seatMapRoute, ['slug' => $event->slug]);
            }
        }

        // PRD CTA states: opens soon / active / closed (do not change preview behavior).
        if (! $isPreview && $event->status === 'published' && ! $eventEnded && ! $ticketsOnSale) {
            if ($nextOpensAt) {
                $ctaDisabled = true;
                $ctaLabel = 'Registration opens soon';
                $ctaDisabledReason = 'Registration opens soon ('.$nextOpensAt->timezone($tz)->format('M j, Y g:i A T').')';
            } else {
                $ctaDisabled = true;
                $ctaLabel = 'Registration Closed';
                $ctaDisabledReason = $ctaDisabledReason ?: 'Registration Closed';
            }
        }

        if ($isPreview && $event->status !== 'published') {
            $ctaHref = null;
            if (! $ctaDisabled) {
                $ctaDisabled = true;
            }
            $ctaDisabledReason = 'Publish the event to enable public registration links.';
        }

        return [
            'publicCtaHref' => $ctaHref,
            'publicCtaLabel' => $ctaLabel,
            'publicCtaDisabled' => $ctaDisabled,
            'publicCtaDisabledReason' => $ctaDisabledReason,
        ];
    }
}
