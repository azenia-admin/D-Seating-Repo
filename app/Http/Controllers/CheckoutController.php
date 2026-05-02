<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteCheckoutRequest;
use App\Http\Requests\HoldSeatsRequest;
use App\Http\Requests\StoreCheckoutAttendeeDetailsRequest;
use App\Models\Attendee;
use App\Models\Buyer;
use App\Models\DiscountCode;
use App\Models\Event;
use App\Models\EventSetting;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\TicketType;
use App\Models\VenueSeat;
use App\Services\CheckoutConfirmationMailService;
use App\Services\CheckoutConstraintService;
use App\Services\OrderService;
use App\Services\PublicAccessCodeService;
use App\Services\PublicEventDisplayLinkService;
use App\Services\SeatHoldReleaseService;
use App\Services\SeatPlannerLayoutService;
use App\Services\SquareService;
use App\Services\StripeCheckoutService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\CardException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly SeatHoldReleaseService $seatHoldRelease,
        private readonly StripeCheckoutService $stripeCheckout,
        private readonly SquareService $square,
        private readonly SeatPlannerLayoutService $seatLayouts,
        private readonly CheckoutConstraintService $checkoutConstraints,
        private readonly PublicEventDisplayLinkService $publicDisplayLinks,
        private readonly PublicAccessCodeService $publicAccessCodes,
        private readonly CheckoutConfirmationMailService $checkoutMails,
    ) {}

    /**
     * Card checkout options for the event’s connected Stripe / Square seller.
     *
     * @return array{stripe: bool, square: bool, stripe_connect_account_id: ?string, setting: ?EventSetting}
     */
    private function eventCardPaymentContext(Event $event): array
    {
        $event->loadMissing('setting');
        $s = $event->setting;
        $stripe = (bool) ($s?->stripeConnected())
            && $this->stripeCheckout->publishableKeyConfigured()
            && $this->stripeCheckout->secretConfigured();
        $appId = trim((string) config('services.square.app_id'));
        $square = (bool) ($s?->squareCheckoutReady()) && $appId !== '';

        return [
            'stripe' => $stripe,
            'square' => $square,
            'stripe_connect_account_id' => $stripe && $s ? (string) $s->stripe_connect_account_id : null,
            'setting' => $s,
        ];
    }

    public function hold(HoldSeatsRequest $request, string $slug): JsonResponse
    {
        $event = Event::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();
        if ($event->isPreEventAccessLocked()) {
            return response()->json(['message' => __('This event is not available yet.')], 403);
        }

        $seatIds = $request->validated('seat_ids', []);
        $seatIds = is_array($seatIds) ? $seatIds : [];
        /** @var array<string, int> $gaQuantities */
        $gaQuantities = $request->validated('ga_quantities', []);
        $gaQuantities = is_array($gaQuantities) ? $gaQuantities : [];
        $gaQuantities = array_filter($gaQuantities, fn ($v) => is_numeric($v) && (int) $v > 0);

        $this->seatHoldRelease->releaseExpiredOnlineHolds();

        return DB::transaction(function () use ($request, $event, $seatIds, $gaQuantities): JsonResponse {

            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($lockedEvent->status !== 'published') {
                return response()->json(['message' => __('This event is not available for purchase.')], 422);
            }

            $displayCtx = $this->publicDisplayLinks->checkoutContext($request, $lockedEvent);
            $requirePublicVis = $displayCtx['require_public_visibility'];
            $acCtx = $this->publicAccessCodes->checkoutContext($request, $lockedEvent);
            $accessRow = $acCtx['access_code'];
            $unlockIds = is_array($acCtx['unlocked_ticket_type_ids']) ? $acCtx['unlocked_ticket_type_ids'] : [];
            $reqPubForTicket = function (?TicketType $tt) use ($requirePublicVis, $unlockIds): bool {
                if (! $tt) {
                    return $requirePublicVis;
                }
                if ($unlockIds !== [] && in_array((string) $tt->id, $unlockIds, true)) {
                    return false;
                }

                return $requirePublicVis;
            };

            $format = (string) ($lockedEvent->event_format ?? 'in_person');
            if ($format === '') {
                $format = 'in_person';
            }
            $payloadAttendee = $request->input('attendee_type');
            $payloadAttendee = is_string($payloadAttendee) ? $payloadAttendee : null;

            if ($format === 'hybrid' && $payloadAttendee === 'virtual') {
                $sessKey = PublicEventAttendController::sessionKey((string) $lockedEvent->id);
                if ($request->session()->get($sessKey) !== 'virtual') {
                    return response()->json([
                        'message' => 'Choose online attendance from the event page before reserving these tickets.',
                    ], 422);
                }
            }

            if ($format === 'hybrid') {
                $sessKey = PublicEventAttendController::sessionKey((string) $lockedEvent->id);
                if ($request->session()->get($sessKey) === 'in_person' && count($seatIds) === 0 && $gaQuantities === []) {
                    return response()->json([
                        'message' => 'Select at least one seat or general-admission ticket quantity to continue.',
                    ], 422);
                }
            }

            if ($format === 'in_person' && count($seatIds) === 0 && $gaQuantities === []) {
                return response()->json([
                    'message' => 'Select at least one seat or general-admission ticket quantity to continue.',
                ], 422);
            }

            $venueLayout = $lockedEvent->venueLayout;
            if (count($seatIds) > 0 && ! $venueLayout) {
                return response()->json(['message' => 'This event has no published seat layout.'], 422);
            }

            // Event capacity follows published seat count; GA / non-seated tickets are limited by ticket inventory only.
            $seatedAdditional = count($seatIds);
            $occupied = $venueLayout ? $this->checkoutConstraints->countOccupiedSeatsForLayout($venueLayout->id) : 0;
            if ($capacityMsg = $this->checkoutConstraints->validateEventCapacity($lockedEvent->capacity, $occupied, $seatedAdditional)) {
                return response()->json(['message' => $capacityMsg], 422);
            }

            $seats = collect();
            if (count($seatIds) > 0 && $venueLayout) {
                $seats = VenueSeat::whereIn('id', $seatIds)
                    ->where('venue_layout_id', $venueLayout->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->load('ticketType');

                if ($seats->count() !== count($seatIds)) {
                    return response()->json([
                        'message' => 'One or more seats not found for this event.',
                    ], 422);
                }

                $unavailable = $seats->where('status', '!=', 'available');
                if ($unavailable->isNotEmpty()) {
                    return response()->json([
                        'message' => 'Some seats are no longer available.',
                        'unavailable_refs' => $unavailable->pluck('seat_ref')->values(),
                    ], 422);
                }
            }

            $now = now();
            $eventTz = $lockedEvent->timezone;
            foreach ($seats as $seat) {
                $tt = $seat->ticketType;
                $rp = $reqPubForTicket($tt);
                if ($tt && ! $tt->isPurchasableAt($now, $rp)) {
                    return response()->json([
                        'message' => $tt->buyerFacingSalesBlockReason($now, $eventTz, $rp) ?? 'This ticket is not on sale.',
                    ], 422);
                }
            }

            $countsByType = [];
            foreach ($seats as $seat) {
                $ttId = $seat->ticket_type_id;
                if ($ttId) {
                    $countsByType[$ttId] = ($countsByType[$ttId] ?? 0) + 1;
                }
            }
            foreach ($gaQuantities as $ttId => $qty) {
                $countsByType[(string) $ttId] = ($countsByType[(string) $ttId] ?? 0) + (int) $qty;
            }

            $sortedTypeIds = array_keys($countsByType);
            sort($sortedTypeIds);
            foreach ($sortedTypeIds as $ttId) {
                TicketType::query()
                    ->whereKey($ttId)
                    ->forEvent((string) $lockedEvent->id)
                    ->lockForUpdate()
                    ->first();
            }

            if ($msg = $this->publicDisplayLinks->assertHoldTicketTypesAllowed($displayCtx['allowed_type_ids'], $countsByType)) {
                return response()->json(['message' => $msg], 422);
            }

            if ($msg = $this->publicAccessCodes->assertHoldTicketTypesAllowedForAccessCode($accessRow, $countsByType, (string) $lockedEvent->id)) {
                return response()->json(['message' => $msg], 422);
            }

            if ($invMsg = $this->checkoutConstraints->validateTicketInventoryForNewHold($lockedEvent, $countsByType)) {
                return response()->json(['message' => $invMsg], 422);
            }

            foreach ($countsByType as $ttId => $count) {
                $tt = TicketType::query()->forEvent((string) $lockedEvent->id)->whereKey($ttId)->first();
                if (! $tt) {
                    continue;
                }
                if ($tt->max_per_order && $count > $tt->max_per_order) {
                    return response()->json([
                        'message' => "You can select a maximum of {$tt->max_per_order} seat(s) of type \"{$tt->name}\".",
                    ], 422);
                }
                $min = max(1, (int) ($tt->min_per_order ?? 1));
                if ($count < $min) {
                    return response()->json([
                        'message' => "You must select at least {$min} seat(s) or ticket(s) of type \"{$tt->name}\".",
                    ], 422);
                }
            }

            // Validate GA ticket types are purchasable now.
            foreach (array_keys($gaQuantities) as $ttId) {
                $tt = TicketType::query()->forEvent((string) $lockedEvent->id)->whereKey($ttId)->first();
                if (! $tt) {
                    return response()->json(['message' => 'One or more ticket types are invalid.'], 422);
                }
                $rp = $reqPubForTicket($tt);
                if (! $tt->isPurchasableAt($now, $rp)) {
                    return response()->json([
                        'message' => $tt->buyerFacingSalesBlockReason($now, $eventTz, $rp) ?? 'This ticket is not on sale.',
                    ], 422);
                }
            }

            $rawSeatTitles = $request->validated('seat_titles', []);
            $rawSeatTitles = is_array($rawSeatTitles) ? $rawSeatTitles : [];
            $allowedSeatIds = array_flip(array_map('strval', $seatIds));
            $seatTitlesFromClient = [];
            foreach ($rawSeatTitles as $k => $v) {
                $kid = (string) $k;
                if (! isset($allowedSeatIds[$kid]) || ! is_string($v)) {
                    continue;
                }
                $t = trim($v);
                if ($t !== '') {
                    $seatTitlesFromClient[$kid] = mb_substr($t, 0, 200);
                }
            }
            $buyerSeatLabels = $seats->isNotEmpty()
                ? $this->seatLayouts->buyerDisplayLabelsForSeats($seats)
                : [];

            $subtotalCents = (int) $seats->sum(fn ($s) => $s->ticketType?->price_cents ?? 0);
            foreach ($gaQuantities as $ttId => $qty) {
                $tt = TicketType::find($ttId);
                $subtotalCents += ((int) ($tt?->price_cents ?? 0)) * (int) $qty;
            }
            $feeCents = 0;
            foreach ($seats as $seat) {
                $tt = $seat->ticketType;
                if (! $tt) {
                    continue;
                }
                $price = (int) ($tt->price_cents ?? 0);
                $percent = (float) ($tt->fee_percent ?? 0);
                if ($percent <= 0) {
                    continue;
                }
                // Only pass-through fees affect buyer totals.
                if (($tt->fee_type ?? 'absorb') === 'pass_through') {
                    $feeCents += (int) round(($price * $percent) / 100);
                }
            }
            foreach ($gaQuantities as $ttId => $qty) {
                $tt = TicketType::find($ttId);
                if (! $tt) {
                    continue;
                }
                $price = (int) ($tt->price_cents ?? 0);
                $percent = (float) ($tt->fee_percent ?? 0);
                if ($percent > 0 && ($tt->fee_type ?? 'absorb') === 'pass_through') {
                    $feeCents += (int) round(($price * $percent) / 100) * (int) $qty;
                }
            }
            $holdMinutes = (int) config('seating.online_hold_minutes', 15);
            $expiresAt = now()->addMinutes($holdMinutes);

            $seatLineAttendeeType = $format === 'virtual' ? 'virtual' : 'in_person';
            $gaLineAttendeeType = match ($format) {
                'virtual' => 'virtual',
                'hybrid' => $payloadAttendee === 'virtual' ? 'virtual' : 'in_person',
                default => 'in_person',
            };

            $order = Order::create([
                'event_id' => $lockedEvent->id,
                'access_code_id' => $accessRow?->id,
                'order_number' => $this->orderService->generateOrderNumber(),
                'order_type' => 'online',
                'status' => 'draft',
                'subtotal_cents' => $subtotalCents,
                'fee_cents' => $feeCents,
                'total_cents' => $subtotalCents + $feeCents,
                'qr_code' => $this->orderService->generateQrCode(),
                'expires_at' => $expiresAt,
            ]);

            foreach ($seats as $seat) {
                $tt = $seat->ticketType;
                $lineFee = 0;
                if ($tt) {
                    $price = (int) ($tt->price_cents ?? 0);
                    $percent = (float) ($tt->fee_percent ?? 0);
                    if ($percent > 0 && ($tt->fee_type ?? 'absorb') === 'pass_through') {
                        $lineFee = (int) round(($price * $percent) / 100);
                    }
                }
                $sid = (string) $seat->id;
                $seatTitle = $seatTitlesFromClient[$sid] ?? null;
                if ($seatTitle === null || $seatTitle === '') {
                    $seatTitle = $buyerSeatLabels[$sid] ?? null;
                }
                OrderLine::create([
                    'order_id' => $order->id,
                    'ticket_type_id' => $tt?->id,
                    'seat_id' => $seat->id,
                    'attendee_type' => $seatLineAttendeeType,
                    'ticket_name_snapshot' => $tt?->name ?? 'Seat',
                    'seat_title_snapshot' => $seatTitle,
                    'unit_price_cents' => $tt?->price_cents ?? 0,
                    'fee_cents' => $lineFee,
                    'status' => 'active',
                ]);
            }

            // GA order lines (seat_id null)
            foreach ($gaQuantities as $ttId => $qty) {
                $tt = TicketType::find($ttId);
                if (! $tt) {
                    continue;
                }
                $lineFee = 0;
                $price = (int) ($tt->price_cents ?? 0);
                $percent = (float) ($tt->fee_percent ?? 0);
                if ($percent > 0 && ($tt->fee_type ?? 'absorb') === 'pass_through') {
                    $lineFee = (int) round(($price * $percent) / 100);
                }

                for ($i = 0; $i < (int) $qty; $i++) {
                    OrderLine::create([
                        'order_id' => $order->id,
                        'ticket_type_id' => $tt->id,
                        'seat_id' => null,
                        'attendee_type' => $gaLineAttendeeType,
                        'ticket_name_snapshot' => $tt->name,
                        'unit_price_cents' => $price,
                        'fee_cents' => $lineFee,
                        'status' => 'active',
                    ]);
                }
            }

            return response()->json([
                'ok' => true,
                'checkout_url' => route('checkout.show', $order->id),
            ]);
        });
    }

    public function show(Order $order): View|RedirectResponse
    {
        if (in_array($order->status, ['paid', 'free'], true)) {
            return redirect()->route('checkout.confirmation', $order->id);
        }

        if ($order->status === 'expired' || ($order->expires_at && $order->expires_at < now())) {
            return view('public.checkout-expired', ['order' => $order]);
        }

        abort_if($order->status !== 'draft', 404);

        $order->load(['lines.seat.ticketType', 'lines.seat.layout', 'lines.ticketType', 'event.setting']);

        $invalidCheckout = false;
        foreach ($order->lines->where('status', 'active') as $line) {
            $atype = (string) ($line->attendee_type ?? '');
            if ($atype === 'virtual' && $line->seat_id !== null && $line->seat_id !== '') {
                $invalidCheckout = true;
                break;
            }
            if ($atype === 'in_person' && $line->ticketType?->seat_enabled && ($line->seat_id === null || $line->seat_id === '')) {
                $invalidCheckout = true;
                break;
            }
        }
        if ($invalidCheckout) {
            return redirect()
                ->route('public.event.show', ['slug' => $order->event->slug])
                ->with('toast_error', 'This checkout session is no longer valid. Please start again from the event page.');
        }

        $seatLabels = $this->seatLayouts->buyerDisplayLabelsForSeats(
            $order->lines->pluck('seat')->filter(),
        );

        $checkoutEventFormat = (string) ($order->event?->event_format ?? 'in_person');
        if ($checkoutEventFormat === '') {
            $checkoutEventFormat = 'in_person';
        }

        $linesActive = $order->lines->where('status', 'active');
        $orderUsesLineLevelAttendeeTypes = $linesActive->isNotEmpty()
            && $linesActive->every(fn ($l) => filled($l->attendee_type));

        $slug = (string) ($order->event->slug ?? '');
        $hasSeatLines = $linesActive->contains(fn ($l) => filled($l->seat_id));
        $publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
        $useSubdomain = is_string($publicBaseDomain) && trim($publicBaseDomain) !== '';
        $eventShowRoute = $useSubdomain ? 'public.event.show.subdomain' : 'public.event.show';
        $seatMapRoute = $useSubdomain ? 'public.event.seat-map.subdomain' : 'public.event.seat-map';
        $checkoutBackUrl = $hasSeatLines
            ? route($seatMapRoute, ['slug' => $slug, 'attendee_type' => 'in_person'])
            : (($checkoutEventFormat === 'virtual' || $checkoutEventFormat === 'hybrid')
                ? route($eventShowRoute, ['slug' => $slug])
                : route($eventShowRoute, ['slug' => $slug]));
        $checkoutBackLabel = $hasSeatLines ? 'Back to seat map' : 'Back to event';

        // Offline payments: default to enabled + cash/check when settings are missing or incomplete.
        $offlineEnabled = (bool) (($order->event?->setting?->allow_offline_payments) ?? true);
        $offlineMethods = $order->event?->setting
            ? array_values(array_filter(array_map('strval', (array) ($order->event->setting->offline_payment_methods ?? []))))
            : ['cash', 'check'];
        if ($offlineEnabled && $offlineMethods === []) {
            $offlineMethods = ['cash', 'check'];
        }

        $cardCtx = $this->eventCardPaymentContext($order->event);
        $checkoutStripeEnabled = $cardCtx['stripe'];
        $checkoutSquareEnabled = $cardCtx['square'];
        $stripeConnectAccountId = $cardCtx['stripe_connect_account_id'];
        $squareLocationId = $checkoutSquareEnabled && $cardCtx['setting']?->square_location_id
            ? (string) $cardCtx['setting']->square_location_id
            : null;
        $squareAppId = trim((string) config('services.square.app_id'));
        $squareEnvironment = config('services.square.environment') === 'sandbox' ? 'sandbox' : 'production';

        return view('public.checkout', [
            'order' => $order,
            'lines' => $order->lines,
            'seatLabels' => $seatLabels,
            'checkoutEventFormat' => $checkoutEventFormat,
            'orderUsesLineLevelAttendeeTypes' => $orderUsesLineLevelAttendeeTypes,
            'checkoutBackUrl' => $checkoutBackUrl,
            'checkoutBackLabel' => $checkoutBackLabel,
            'subtotalCents' => (int) ($order->subtotal_cents ?? 0),
            'discountCents' => (int) ($order->discount_cents ?? 0),
            'totalCents' => $order->total_cents,
            'feeCents' => $order->fee_cents ?? 0,
            'isFree' => $order->total_cents === 0,
            'expiresAt' => $order->expires_at?->toIso8601String(),
            'stripeKey' => config('services.stripe.key'),
            'stripePublishableConfigured' => $this->stripeCheckout->publishableKeyConfigured(),
            'checkoutStripeEnabled' => $checkoutStripeEnabled,
            'checkoutSquareEnabled' => $checkoutSquareEnabled,
            'stripeConnectAccountId' => $stripeConnectAccountId,
            'squareAppId' => $squareAppId,
            'squareLocationId' => $squareLocationId,
            'squareEnvironment' => $squareEnvironment,
            'offlineEnabled' => $offlineEnabled,
            'offlineMethods' => $offlineMethods,
            'holdMinutes' => (int) config('seating.online_hold_minutes', 15),
        ]);
    }

    public function storeAttendees(StoreCheckoutAttendeeDetailsRequest $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'draft') {
            return redirect()
                ->route('checkout.show', $order->id)
                ->with('toast_error', 'This checkout session is no longer active.');
        }

        if ($order->expires_at && $order->expires_at < now()) {
            return redirect()
                ->route('checkout.show', $order->id)
                ->with('toast_error', 'This checkout session has expired.');
        }

        $request->session()->put('checkout.attendee_details.'.$order->id, $request->validated());

        return redirect()
            ->route('checkout.show', $order->id)
            ->with('toast_success', 'Attendee details saved. Continue to payment.');
    }

    public function applyDiscount(Request $request, Order $order): JsonResponse
    {
        if ($order->status !== 'draft') {
            return response()->json(['message' => 'Order is no longer active.'], 422);
        }

        if ($order->expires_at && $order->expires_at < now()) {
            return response()->json(['message' => 'This checkout session has expired. Please start over.'], 422);
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:100'],
        ]);

        $raw = (string) ($validated['code'] ?? '');
        $code = strtoupper(trim($raw));
        $code = preg_replace('/\s+/', '', $code) ?: $code;

        return DB::transaction(function () use ($order, $code): JsonResponse {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') {
                return response()->json(['message' => 'Order is no longer active.'], 422);
            }

            $locked->loadMissing(['event', 'lines']);

            $subtotalCents = (int) $locked->lines
                ->where('status', 'active')
                ->sum(fn ($l) => (int) ($l->unit_price_cents ?? 0));
            $feeCents = (int) ($locked->fee_cents ?? 0);

            // Clear code
            if ($code === '') {
                $locked->forceFill([
                    'discount_code_id' => null,
                    'discount_cents' => 0,
                    'subtotal_cents' => $subtotalCents,
                    'total_cents' => max(0, $subtotalCents + $feeCents),
                ])->save();

                return response()->json([
                    'ok' => true,
                    'code' => null,
                    'subtotal_cents' => (int) $locked->subtotal_cents,
                    'discount_cents' => (int) $locked->discount_cents,
                    'fee_cents' => (int) $locked->fee_cents,
                    'total_cents' => (int) $locked->total_cents,
                ]);
            }

            $discount = DiscountCode::query()
                ->where('event_id', $locked->event_id)
                ->where('code', $code)
                ->first();

            if (! $discount || ! $discount->is_active) {
                return response()->json(['message' => 'Invalid discount code.'], 422);
            }

            $now = now();
            if ($discount->valid_from && $discount->valid_from->isFuture()) {
                return response()->json(['message' => 'This discount code is not active yet.'], 422);
            }
            if ($discount->valid_until && $discount->valid_until->lt($now)) {
                return response()->json(['message' => 'This discount code has expired.'], 422);
            }
            if ($discount->max_uses !== null && (int) $discount->times_used >= (int) $discount->max_uses) {
                return response()->json(['message' => 'This discount code has reached its usage limit.'], 422);
            }

            $eligibleSubtotalCents = $subtotalCents;
            if (($discount->scope ?? 'order') === 'ticket_specific') {
                $ids = is_array($discount->applicable_ticket_type_ids) ? $discount->applicable_ticket_type_ids : [];
                $ids = array_values(array_filter($ids, fn ($v) => is_string($v) && $v !== ''));
                if (count($ids) === 0) {
                    return response()->json(['message' => 'This discount code is not configured for any ticket types.'], 422);
                }
                $eligibleSubtotalCents = (int) $locked->lines
                    ->where('status', 'active')
                    ->whereIn('ticket_type_id', $ids)
                    ->sum(fn ($l) => (int) ($l->unit_price_cents ?? 0));
            }

            $discountCents = 0;
            if ($eligibleSubtotalCents > 0) {
                if ($discount->discount_type === 'percent') {
                    $pct = (float) ($discount->discount_value ?? 0);
                    $pct = max(0.0, min(100.0, $pct));
                    $discountCents = (int) round(($eligibleSubtotalCents * $pct) / 100);
                } elseif ($discount->discount_type === 'fixed_cents') {
                    $fixed = (int) round((float) ($discount->discount_value ?? 0));
                    $discountCents = max(0, min($fixed, $eligibleSubtotalCents));
                }
            }

            $discountCents = max(0, min($discountCents, $subtotalCents));
            $totalCents = max(0, ($subtotalCents - $discountCents) + $feeCents);

            $locked->forceFill([
                'discount_code_id' => $discount->id,
                'discount_cents' => $discountCents,
                'subtotal_cents' => $subtotalCents,
                'total_cents' => $totalCents,
            ])->save();

            return response()->json([
                'ok' => true,
                'code' => $discount->code,
                'subtotal_cents' => (int) $locked->subtotal_cents,
                'discount_cents' => (int) $locked->discount_cents,
                'fee_cents' => (int) $locked->fee_cents,
                'total_cents' => (int) $locked->total_cents,
            ]);
        });
    }

    public function complete(CompleteCheckoutRequest $request, Order $order): JsonResponse|SymfonyResponse
    {
        if (in_array($order->status, ['paid', 'free'], true)) {
            return response()->json([
                'ok' => true,
                'confirmation_url' => route('checkout.confirmation', $order->id),
            ]);
        }

        if ($order->status !== 'draft') {
            return response()->json(['message' => 'Order is no longer active.'], 422);
        }

        if ($order->expires_at && $order->expires_at < now()) {
            return response()->json(['message' => 'This checkout session has expired. Please start over.'], 422);
        }

        $this->seatHoldRelease->releaseExpiredOnlineHolds();

        $sendToGuests = $request->boolean('send_to_guests');

        $validated = $request->validated();

        $paymentMethod = (string) ($validated['payment_method'] ?? 'stripe');

        $order->loadMissing(['event', 'lines.ticketType', 'accessCode']);
        $order->loadMissing('event.setting');
        // Default for events without settings (or missing method list): allow offline payments.
        $offlineEnabled = (bool) (($order->event?->setting?->allow_offline_payments) ?? true);
        $offlineMethods = $order->event?->setting
            ? array_values(array_filter(array_map('strval', (array) ($order->event->setting->offline_payment_methods ?? []))))
            : ['cash', 'check'];
        if ($offlineEnabled && $offlineMethods === []) {
            $offlineMethods = ['cash', 'check'];
        }

        $cardCtx = $this->eventCardPaymentContext($order->event);

        if (in_array($paymentMethod, ['cash', 'check'], true)) {
            if (! $offlineEnabled) {
                return response()->json(['message' => 'This payment method is not available.'], 422);
            }
            if (! in_array($paymentMethod, $offlineMethods, true)) {
                return response()->json(['message' => 'This payment method is not available.'], 422);
            }
        } elseif ($paymentMethod === 'stripe') {
            if ($order->total_cents > 0 && ! $cardCtx['stripe']) {
                return response()->json(['message' => __('Stripe checkout is not enabled for this event.')], 422);
            }
        } elseif ($paymentMethod === 'square') {
            if ($order->total_cents > 0 && ! $cardCtx['square']) {
                return response()->json(['message' => __('Square checkout is not enabled for this event.')], 422);
            }
        } else {
            return response()->json(['message' => 'Invalid payment method.'], 422);
        }

        $now = now();
        $eventTz = $order->event?->timezone;
        $displayCtx = $order->event
            ? $this->publicDisplayLinks->checkoutContext($request, $order->event)
            : [
                'allowed_type_ids' => null,
                'require_public_visibility' => true,
                'token' => null,
            ];
        $requirePublicVis = $displayCtx['require_public_visibility'];
        $unlockIds = $order->accessCode
            ? array_values(array_filter(array_map('strval', (array) ($order->accessCode->unlocks_ticket_type_ids ?? []))))
            : [];
        if ($order->access_code_id) {
            $ac = $order->accessCode;
            if (! $ac || ! $this->publicAccessCodes->isAccessCodeStillValid($ac)) {
                return response()->json([
                    'message' => __('Your access code is no longer valid. Please start over.'),
                ], 422);
            }
        }
        $countsByTypePre = [];
        foreach ($order->lines->where('status', 'active') as $line) {
            if ($line->ticket_type_id) {
                $tid = (string) $line->ticket_type_id;
                $countsByTypePre[$tid] = ($countsByTypePre[$tid] ?? 0) + 1;
            }
        }
        if ($msg = $this->publicAccessCodes->assertHoldTicketTypesAllowedForAccessCode(
            $order->accessCode,
            $countsByTypePre,
            (string) $order->event_id,
        )) {
            return response()->json(['message' => $msg], 422);
        }
        $reqPubForLine = function (?TicketType $tt) use ($requirePublicVis, $unlockIds): bool {
            if (! $tt) {
                return $requirePublicVis;
            }
            if ($unlockIds !== [] && in_array((string) $tt->id, $unlockIds, true)) {
                return false;
            }

            return $requirePublicVis;
        };
        foreach ($order->lines as $line) {
            $tt = $line->ticketType;
            if ($displayCtx['allowed_type_ids'] !== null && $tt) {
                $allowed = array_map('strval', $displayCtx['allowed_type_ids']);
                if (! in_array((string) $tt->id, $allowed, true)) {
                    return response()->json([
                        'message' => __('This registration link does not allow one or more tickets in your order.'),
                    ], 422);
                }
            }
            $rp = $reqPubForLine($tt);
            if ($tt && ! $tt->isPurchasableAt($now, $rp)) {
                return response()->json([
                    'message' => $tt->buyerFacingSalesBlockReason($now, $eventTz, $rp) ?? 'This ticket is not on sale.',
                ], 422);
            }
        }

        $paymentResult = null;
        $squarePaymentId = null;

        if ($order->total_cents > 0 && $paymentMethod === 'stripe') {
            $hasIntentId = filled($validated['stripe_payment_intent_id'] ?? null);
            $hasPm = filled($validated['stripe_payment_method'] ?? null);

            if (! $hasIntentId && ! $hasPm) {
                return response()->json(['message' => 'Payment method is required.'], 422);
            }

            if ($hasIntentId && $hasPm) {
                return response()->json(['message' => 'Invalid payment request.'], 422);
            }

            if (! $this->stripeCheckout->secretConfigured()) {
                return response()->json([
                    'message' => 'Payment is not integrated right now. Please try again later.',
                ], 503);
            }

            try {
                $paymentResult = $this->stripeCheckout->processCheckoutPayment(
                    $order,
                    $hasPm ? $validated['stripe_payment_method'] : null,
                    $hasIntentId ? $validated['stripe_payment_intent_id'] : null,
                    $cardCtx['stripe_connect_account_id'],
                );
            } catch (CardException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            } catch (ApiErrorException $e) {
                $message = config('app.debug') ? $e->getMessage() : 'Payment failed. Please try again.';

                return response()->json(['message' => $message], 422);
            } catch (InvalidArgumentException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            } catch (RuntimeException $e) {
                if ($e->getMessage() === 'stripe_not_configured') {
                    return response()->json([
                        'message' => 'Payment is not integrated right now. Please try again later.',
                    ], 503);
                }
                throw $e;
            }

            if (! empty($paymentResult['requires_action'])) {
                return response()->json([
                    'requires_action' => true,
                    'payment_intent_client_secret' => $paymentResult['client_secret'],
                    'payment_intent_id' => $paymentResult['payment_intent_id'] ?? null,
                ]);
            }
        }

        if ($order->total_cents > 0 && $paymentMethod === 'square') {
            $setting = $cardCtx['setting'];
            if (! $setting?->squareCheckoutReady()) {
                return response()->json(['message' => __('Square checkout is not available for this event.')], 422);
            }

            $token = trim((string) ($validated['square_source_id'] ?? ''));
            if ($token === '') {
                return response()->json(['message' => 'Square card token is required.'], 422);
            }

            $access = $setting->square_access_token;
            $access = is_string($access) ? $access : '';
            $locationId = (string) ($setting->square_location_id ?? '');
            if ($access === '' || $locationId === '') {
                return response()->json(['message' => __('Square checkout is not available for this event.')], 422);
            }

            $sqResult = $this->square->createPayment(
                $access,
                $locationId,
                $order->total_cents,
                (string) config('services.square.currency', 'USD'),
                $token,
                'Order '.(string) ($order->order_number ?? ''),
                'ord-'.$order->id,
            );

            if (! $sqResult['ok']) {
                return response()->json(['message' => (string) ($sqResult['error'] ?? 'Payment failed.')], 422);
            }

            $pay = $sqResult['data']['payment'] ?? null;
            $pid = is_array($pay) && isset($pay['id']) ? (string) $pay['id'] : '';
            if ($pid === '') {
                return response()->json(['message' => 'Invalid response from payment processor.'], 422);
            }
            $squarePaymentId = $pid;
        }

        $buyer = null;
        $finalOrder = null;
        $justCompleted = false;

        try {
            DB::transaction(function () use ($validated, $order, &$buyer, &$finalOrder, &$justCompleted, $sendToGuests, $paymentMethod, $paymentResult, $squarePaymentId): void {
                $locked = Order::where('id', $order->id)->lockForUpdate()->first();

                if (! $locked) {
                    abort(404);
                }

                if (in_array($locked->status, ['paid', 'free'], true)) {
                    $finalOrder = $locked;

                    return;
                }

                if ($locked->status !== 'draft') {
                    abort(422, 'Order is no longer active.');
                }

                /** @var Event $lockedEvent */
                $lockedEvent = Event::query()->whereKey($locked->event_id)->lockForUpdate()->firstOrFail();
                if ($msg = $this->checkoutConstraints->validateEventAllowsCompletion($lockedEvent)) {
                    throw new HttpResponseException(response()->json(['message' => $msg], 422));
                }

                $locked->loadMissing(['lines', 'accessCode']);
                $countsByType = [];
                foreach ($locked->lines->where('status', 'active') as $line) {
                    if ($line->ticket_type_id) {
                        $tid = (string) $line->ticket_type_id;
                        $countsByType[$tid] = ($countsByType[$tid] ?? 0) + 1;
                    }
                }

                if ($locked->access_code_id) {
                    $ac = $locked->accessCode;
                    if (! $ac || ! $this->publicAccessCodes->isAccessCodeStillValid($ac)) {
                        throw new HttpResponseException(response()->json([
                            'message' => __('Your access code is no longer valid. Please start over.'),
                        ], 422));
                    }
                    if ($msg = $this->publicAccessCodes->assertHoldTicketTypesAllowedForAccessCode(
                        $ac,
                        $countsByType,
                        (string) $lockedEvent->id,
                    )) {
                        throw new HttpResponseException(response()->json(['message' => $msg], 422));
                    }
                }

                $sortedTypeIds = array_keys($countsByType);
                sort($sortedTypeIds);
                foreach ($sortedTypeIds as $ttId) {
                    TicketType::query()
                        ->whereKey($ttId)
                        ->forEvent((string) $lockedEvent->id)
                        ->lockForUpdate()
                        ->first();
                }

                if ($msg = $this->checkoutConstraints->validateTicketInventoryForCompletion($lockedEvent, $countsByType)) {
                    throw new HttpResponseException(response()->json(['message' => $msg], 422));
                }

                $venueLayout = $lockedEvent->venueLayout;
                if ($venueLayout && ($capMsg = $this->checkoutConstraints->validateCapacityStillHonored($lockedEvent, $venueLayout->id))) {
                    throw new HttpResponseException(response()->json(['message' => $capMsg], 422));
                }

                $seatIdsForClaim = $locked->lines
                    ->where('status', 'active')
                    ->pluck('seat_id')
                    ->filter(fn ($id) => $id !== null && $id !== '')
                    ->unique()
                    ->values();
                if ($seatIdsForClaim->isNotEmpty()) {
                    if (! $venueLayout) {
                        throw new HttpResponseException(response()->json(['message' => 'This event has no published seat layout.'], 422));
                    }
                    $seatsToClaim = VenueSeat::query()
                        ->whereIn('id', $seatIdsForClaim->all())
                        ->where('venue_layout_id', $venueLayout->id)
                        ->lockForUpdate()
                        ->orderBy('id')
                        ->get();
                    if ($seatsToClaim->count() !== $seatIdsForClaim->count()) {
                        throw new HttpResponseException(response()->json([
                            'message' => 'One or more seats are no longer available. Please start again from the seat map.',
                        ], 422));
                    }
                    foreach ($seatsToClaim as $seatRow) {
                        if ($seatRow->status !== 'available') {
                            throw new HttpResponseException(response()->json([
                                'message' => 'One or more seats are no longer available. Please start again from the seat map.',
                            ], 422));
                        }
                    }
                }

                try {
                    $buyer = Buyer::firstOrCreate(
                        ['event_id' => $locked->event_id, 'email' => $validated['email']],
                        [
                            'first_name' => $validated['first_name'],
                            'last_name' => $validated['last_name'],
                            'phone' => $validated['phone'] ?? null,
                        ]
                    );
                } catch (UniqueConstraintViolationException) {
                    $buyer = Buyer::where('event_id', $locked->event_id)
                        ->where('email', $validated['email'])
                        ->firstOrFail();
                }

                // Update buyer contact fields (safe: only overwrites when provided)
                $buyer->forceFill(array_filter([
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'phone' => $validated['phone'] ?? null,
                    'address_line1' => $validated['address_line1'] ?? null,
                    'address_city' => $validated['address_city'] ?? null,
                    'address_country' => $validated['address_country'] ?? null,
                ], fn ($v) => $v !== null && $v !== ''))->save();

                $locked->buyer_id = $buyer->id;
                $locked->send_to_guests = $sendToGuests;

                if ($locked->total_cents === 0) {
                    $locked->status = 'free';
                } elseif (in_array($paymentMethod, ['cash', 'check'], true)) {
                    $locked->payment_method = $paymentMethod;
                    $locked->amount_paid_cents = 0;
                    $locked->status = 'pending_payment';
                    $locked->expires_at = now()->addHours((int) config('seating.offline_hold_hours', 48));
                } elseif ($paymentMethod === 'stripe') {
                    $locked->payment_method = 'stripe';
                    $locked->amount_paid_cents = $locked->total_cents;
                    $locked->status = 'paid';
                    // Persist Stripe PaymentIntent when available (needed for refunds).
                    $intentId = (string) ($validated['stripe_payment_intent_id'] ?? (is_array($paymentResult) ? ($paymentResult['payment_intent_id'] ?? '') : ''));
                    if ($intentId !== '') {
                        $locked->stripe_payment_intent_id = $intentId;
                    }
                } elseif ($paymentMethod === 'square') {
                    $locked->payment_method = 'square';
                    $locked->amount_paid_cents = $locked->total_cents;
                    $locked->status = 'paid';
                    if ($squarePaymentId !== null && $squarePaymentId !== '') {
                        $locked->square_payment_id = $squarePaymentId;
                    }
                }

                $locked->save();

                // Discount usage tracking (PRD: usage limit). Count usage only when fully paid/free.
                if (in_array($locked->status, ['paid', 'free'], true) && $locked->discount_code_id) {
                    DiscountCode::query()
                        ->whereKey($locked->discount_code_id)
                        ->where('event_id', $locked->event_id)
                        ->lockForUpdate()
                        ->increment('times_used');
                }

                if (in_array($locked->status, ['paid', 'free'], true) && $locked->access_code_id) {
                    $this->publicAccessCodes->incrementTimesUsedIfEligible($locked);
                }

                $locked->load('lines');
                $seatIds = $locked->lines->where('status', 'active')->pluck('seat_id')->filter();
                $ticketTypeIds = $locked->lines->where('status', 'active')->pluck('ticket_type_id')->filter()->unique();

                if ($locked->status === 'pending_payment') {
                    // Offline: reserve seats until paid or expiry (inventory via quantity_held).
                    VenueSeat::whereIn('id', $seatIds)->update(['status' => 'held_offline', 'held_until' => $locked->expires_at]);
                } else {
                    VenueSeat::whereIn('id', $seatIds)->update(['status' => 'sold', 'held_until' => null]);
                }

                foreach ($ticketTypeIds as $ttId) {
                    $count = $locked->lines->where('status', 'active')->where('ticket_type_id', $ttId)->count();
                    if ($count < 1) {
                        continue;
                    }

                    if (in_array($locked->status, ['paid', 'free'], true)) {
                        TicketType::where('id', $ttId)->increment('quantity_sold', $count);
                    } elseif ($locked->status === 'pending_payment') {
                        TicketType::where('id', $ttId)->increment('quantity_held', $count);
                    }
                }

                $finalOrder = $locked;
                $justCompleted = true;
            });
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        }

        if ($justCompleted && $finalOrder && $buyer) {
            $request->session()->forget(PublicEventAttendController::sessionKey((string) $finalOrder->event_id));
            $finalOrder->loadMissing('event');
            if ($finalOrder->event) {
                $this->publicAccessCodes->forget($request, $finalOrder->event);
            }

            $finalOrder->load(['event', 'buyer', 'lines.seat.ticketType', 'lines.ticketType']);

            // Create attendee rows (buyer-as-attendee default) and link to lines, if not already created.
            // This is additive and keeps the existing single-step checkout intact.
            try {
                $existingCount = Attendee::query()
                    ->where('order_id', $finalOrder->id)
                    ->count();

                if ($existingCount === 0) {
                    $finalOrder->loadMissing(['lines', 'event']);

                    $payloadAttendees = is_array($validated['attendees'] ?? null) ? $validated['attendees'] : [];
                    $useGuestDetails = $finalOrder->send_to_guests && count($payloadAttendees) > 0;

                    $eventFormat = (string) ($finalOrder->event?->event_format ?? 'in_person');
                    if ($eventFormat === '') {
                        $eventFormat = 'in_person';
                    }
                    $fallbackHybridType = $request->resolvedAttendeeTypeForOrder($finalOrder);

                    foreach ($finalOrder->lines->values() as $idx => $line) {
                        $row = $useGuestDetails ? ($payloadAttendees[$idx] ?? null) : null;

                        $lineType = (string) ($line->attendee_type ?? '');
                        if ($lineType === '') {
                            $lineType = match ($eventFormat) {
                                'virtual' => 'virtual',
                                'hybrid' => $fallbackHybridType,
                                default => 'in_person',
                            };
                        }

                        $seatId = $lineType === 'virtual' ? null : $line->seat_id;
                        // Virtual join URLs are set only by organisers (attendees / orders), not during buyer checkout.
                        $virtualLink = null;
                        $registrationStatus = $lineType === 'virtual' ? 'pending_link' : 'registered';

                        $attendee = Attendee::create([
                            'order_id' => $finalOrder->id,
                            'event_id' => $finalOrder->event_id,
                            'attendee_type' => $lineType,
                            'seat_id' => $seatId,
                            'virtual_link' => $virtualLink,
                            'first_name' => $row['first_name'] ?? $buyer->first_name,
                            'last_name' => $row['last_name'] ?? $buyer->last_name,
                            'email' => $row['email'] ?? $buyer->email,
                            'phone' => $row['phone'] ?? $buyer->phone,
                            'address_line1' => $row['address_line1'] ?? null,
                            'address_city' => $row['address_city'] ?? null,
                            'address_country' => $row['address_country'] ?? null,
                            'registration_status' => $registrationStatus,
                            'form_responses' => null,
                            'confirmation_sent_at' => null,
                        ]);

                        $line->update([
                            'attendee_id' => $attendee->id,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // Best-effort only: attendee rows are operational; order must remain successful.
                report($e);
            }

            $this->checkoutMails->sendCheckoutEmails($finalOrder, $buyer);
        }

        if ($finalOrder === null) {
            return response()->json(['message' => 'Could not complete order. Please try again.'], 500);
        }

        return response()->json([
            'ok' => true,
            'confirmation_url' => route('checkout.confirmation', $finalOrder->id),
        ]);
    }

    public function confirmation(Order $order): View|RedirectResponse
    {
        if ($order->status === 'draft') {
            return redirect()->route('checkout.show', $order->id);
        }

        abort_if(! in_array($order->status, ['paid', 'free', 'pending_payment'], true), 404);

        $order->load(['event', 'buyer', 'lines.seat.ticketType', 'lines.seat.layout', 'lines.ticketType']);

        $seatLabels = $this->seatLayouts->buyerDisplayLabelsForSeats(
            $order->lines->pluck('seat')->filter(),
        );

        return view('public.checkout-confirmation', [
            'order' => $order,
            'event' => $order->event,
            'buyer' => $order->buyer,
            'lines' => $order->lines,
            'seatLabels' => $seatLabels,
        ]);
    }

    public function emailQr(Request $request, Order $order): SymfonyResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403);
        }

        if (! filled($order->qr_code)) {
            abort(404);
        }

        $builder = Builder::create()
            ->data((string) $order->qr_code)
            ->size(320)
            ->margin(8);

        if (extension_loaded('gd')) {
            $png = $builder->writer(new PngWriter())->build()->getString();

            return response($png, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        $svg = $builder->writer(new SvgWriter())->build()->getString();

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function pay(Order $order): View|RedirectResponse
    {
        if (in_array($order->status, ['paid', 'free'], true)) {
            return redirect()->route('checkout.confirmation', $order->id);
        }

        if ($order->status === 'expired') {
            return view('public.checkout-expired', ['order' => $order]);
        }

        abort_if($order->status !== 'pending_payment', 404);

        $order->load(['event.setting', 'buyer', 'lines']);

        $paidCents = (int) ($order->amount_paid_cents ?? 0);
        $totalCents = (int) ($order->total_cents ?? 0);
        $dueCents = max(0, $totalCents - $paidCents);
        if ($dueCents < 1) {
            return redirect()->route('checkout.confirmation', $order->id);
        }

        // Offline payments: default to enabled + cash/check when settings are missing or incomplete.
        $offlineEnabled = (bool) (($order->event?->setting?->allow_offline_payments) ?? true);
        $offlineMethods = $order->event?->setting
            ? array_values(array_filter(array_map('strval', (array) ($order->event->setting->offline_payment_methods ?? []))))
            : ['cash', 'check'];
        if ($offlineEnabled && $offlineMethods === []) {
            $offlineMethods = ['cash', 'check'];
        }

        $order->loadMissing('event');
        $cardCtx = $order->event ? $this->eventCardPaymentContext($order->event) : ['stripe' => false, 'square' => false, 'stripe_connect_account_id' => null, 'setting' => null];

        return view('public.checkout-pay-balance', [
            'order' => $order,
            'event' => $order->event,
            'buyer' => $order->buyer,
            'dueCents' => $dueCents,
            'stripeKey' => config('services.stripe.key'),
            'stripePublishableConfigured' => $this->stripeCheckout->publishableKeyConfigured(),
            'checkoutStripeEnabled' => $cardCtx['stripe'],
            'checkoutSquareEnabled' => $cardCtx['square'],
            'stripeConnectAccountId' => $cardCtx['stripe_connect_account_id'],
            'squareAppId' => trim((string) config('services.square.app_id')),
            'squareLocationId' => ($cardCtx['square'] && $cardCtx['setting']?->square_location_id)
                ? (string) $cardCtx['setting']->square_location_id
                : null,
            'squareEnvironment' => config('services.square.environment') === 'sandbox' ? 'sandbox' : 'production',
            'offlineEnabled' => $offlineEnabled,
            'offlineMethods' => $offlineMethods,
        ]);
    }

    public function payComplete(Request $request, Order $order): JsonResponse
    {
        if (in_array($order->status, ['paid', 'free'], true)) {
            return response()->json([
                'ok' => true,
                'confirmation_url' => route('checkout.confirmation', $order->id),
            ]);
        }

        if ($order->status !== 'pending_payment') {
            return response()->json(['message' => 'Order is no longer active.'], 422);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:stripe,square,cash,check'],
            'stripe_payment_method' => ['nullable', 'string'],
            'stripe_payment_intent_id' => ['nullable', 'string'],
            'square_source_id' => ['nullable', 'string', 'max:512'],
        ]);

        $paymentMethod = (string) $validated['payment_method'];

        $order->loadMissing('event.setting');
        $cardCtx = $order->event ? $this->eventCardPaymentContext($order->event) : ['stripe' => false, 'square' => false, 'stripe_connect_account_id' => null, 'setting' => null];

        $offlineEnabled = (bool) (($order->event?->setting?->allow_offline_payments) ?? true);
        $offlineMethods = $order->event?->setting
            ? array_values(array_filter(array_map('strval', (array) ($order->event->setting->offline_payment_methods ?? []))))
            : ['cash', 'check'];
        if ($offlineEnabled && $offlineMethods === []) {
            $offlineMethods = ['cash', 'check'];
        }

        $paidCents = (int) ($order->amount_paid_cents ?? 0);
        $totalCents = (int) ($order->total_cents ?? 0);
        $dueCents = max(0, $totalCents - $paidCents);
        if ($dueCents < 1) {
            return response()->json([
                'ok' => true,
                'confirmation_url' => route('checkout.confirmation', $order->id),
            ]);
        }

        if (in_array($paymentMethod, ['cash', 'check'], true)) {
            if (! $offlineEnabled || ! in_array($paymentMethod, $offlineMethods, true)) {
                return response()->json(['message' => 'This payment method is not available.'], 422);
            }

            DB::transaction(function () use ($order, $paymentMethod): void {
                /** @var Order|null $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
                if (! $locked) {
                    abort(404);
                }
                if ($locked->status !== 'pending_payment') {
                    throw new HttpException(422, 'Order is no longer active.');
                }

                $locked->update([
                    'payment_method' => $paymentMethod,
                    'expires_at' => $locked->expires_at ?? now()->addHours((int) config('seating.offline_hold_hours', 48)),
                ]);
            });

            return response()->json([
                'ok' => true,
                'confirmation_url' => route('checkout.confirmation', $order->id),
            ]);
        }

        if ($paymentMethod === 'square') {
            if (! $cardCtx['square']) {
                return response()->json(['message' => __('Square checkout is not enabled for this event.')], 422);
            }
            $token = trim((string) ($validated['square_source_id'] ?? ''));
            if ($token === '') {
                return response()->json(['message' => 'Square card token is required.'], 422);
            }
            $setting = $cardCtx['setting'];
            if (! $setting?->squareCheckoutReady()) {
                return response()->json(['message' => __('Square checkout is not available for this event.')], 422);
            }
            $access = $setting->square_access_token;
            $access = is_string($access) ? $access : '';
            $locationId = (string) ($setting->square_location_id ?? '');
            if ($access === '' || $locationId === '') {
                return response()->json(['message' => __('Square checkout is not available for this event.')], 422);
            }

            $sqResult = $this->square->createPayment(
                $access,
                $locationId,
                $dueCents,
                (string) config('services.square.currency', 'USD'),
                $token,
                'Balance order '.(string) ($order->order_number ?? ''),
                'bal-'.$order->id,
            );

            if (! $sqResult['ok']) {
                return response()->json(['message' => (string) ($sqResult['error'] ?? 'Payment failed.')], 422);
            }

            $pay = $sqResult['data']['payment'] ?? null;
            $squarePaymentId = is_array($pay) && isset($pay['id']) ? (string) $pay['id'] : '';
            if ($squarePaymentId === '') {
                return response()->json(['message' => 'Invalid response from payment processor.'], 422);
            }

            DB::transaction(function () use ($order, $dueCents, $squarePaymentId): void {
                /** @var Order|null $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
                if (! $locked) {
                    abort(404);
                }

                if ($locked->status !== 'pending_payment') {
                    throw new HttpException(422, 'Order is no longer active.');
                }

                $locked->loadMissing(['event', 'lines']);

                $paidCentsLocked = (int) ($locked->amount_paid_cents ?? 0);
                $totalCentsLocked = (int) ($locked->total_cents ?? 0);
                $dueLocked = max(0, $totalCentsLocked - $paidCentsLocked);
                if ($dueLocked < 1) {
                    return;
                }

                $applyCents = min($dueCents, $dueLocked);

                $locked->payment_method = 'square';
                $locked->amount_paid_cents = min($totalCentsLocked, $paidCentsLocked + $applyCents);
                $locked->square_payment_id = $squarePaymentId;

                $stillDue = max(0, $totalCentsLocked - (int) $locked->amount_paid_cents);
                if ($stillDue < 1) {
                    $locked->status = 'paid';
                    $locked->expires_at = null;

                    $lines = $locked->lines->where('status', 'active');
                    $seatIds = $lines->pluck('seat_id')->filter()->values()->all();

                    if (! empty($seatIds)) {
                        $changed = VenueSeat::query()
                            ->whereIn('id', $seatIds)
                            ->whereIn('status', ['held_offline', 'held_online'])
                            ->update(['status' => 'sold', 'held_until' => null, 'held_by_order_id' => null]);

                        if ($changed > 0) {
                            $counts = $lines
                                ->groupBy('ticket_type_id')
                                ->map(fn ($g) => $g->count());

                            foreach ($counts as $ttId => $qty) {
                                $ttId = (string) $ttId;
                                $qty = (int) $qty;
                                if ($ttId === '' || $qty < 1) {
                                    continue;
                                }

                                TicketType::query()
                                    ->whereKey($ttId)
                                    ->forEvent((string) $locked->event_id)
                                    ->increment('quantity_sold', $qty);

                                TicketType::query()
                                    ->whereKey($ttId)
                                    ->forEvent((string) $locked->event_id)
                                    ->update([
                                        'quantity_held' => DB::raw('CASE WHEN quantity_held >= '.(int) $qty.' THEN quantity_held - '.(int) $qty.' ELSE 0 END'),
                                    ]);
                            }
                        }
                    }
                }

                $locked->save();
            });

            return response()->json([
                'ok' => true,
                'confirmation_url' => route('checkout.confirmation', $order->id),
            ]);
        }

        $hasIntentId = filled($validated['stripe_payment_intent_id'] ?? null);
        $hasPm = filled($validated['stripe_payment_method'] ?? null);
        if (! $hasIntentId && ! $hasPm) {
            return response()->json(['message' => 'Payment method is required.'], 422);
        }
        if ($hasIntentId && $hasPm) {
            return response()->json(['message' => 'Invalid payment request.'], 422);
        }

        if (! $cardCtx['stripe']) {
            return response()->json(['message' => __('Stripe checkout is not enabled for this event.')], 422);
        }

        if (! $this->stripeCheckout->secretConfigured()) {
            return response()->json([
                'message' => 'Payment is not integrated right now. Please try again later.',
            ], 503);
        }

        try {
            $paymentResult = $this->stripeCheckout->processBalancePayment(
                $order,
                $dueCents,
                $hasPm ? $validated['stripe_payment_method'] : null,
                $hasIntentId ? $validated['stripe_payment_intent_id'] : null,
                $cardCtx['stripe_connect_account_id'],
            );
        } catch (CardException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ApiErrorException $e) {
            $message = config('app.debug') ? $e->getMessage() : 'Payment failed. Please try again.';

            return response()->json(['message' => $message], 422);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'stripe_not_configured') {
                return response()->json([
                    'message' => 'Payment is not integrated right now. Please try again later.',
                ], 503);
            }
            throw $e;
        }

        if (! empty($paymentResult['requires_action'])) {
            return response()->json([
                'requires_action' => true,
                'payment_intent_client_secret' => $paymentResult['client_secret'],
                'payment_intent_id' => $paymentResult['payment_intent_id'] ?? null,
            ]);
        }

        DB::transaction(function () use ($order, $dueCents, $validated, $paymentResult): void {
            /** @var Order|null $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            if (! $locked) {
                abort(404);
            }

            if ($locked->status !== 'pending_payment') {
                throw new HttpException(422, 'Order is no longer active.');
            }

            $locked->loadMissing(['event', 'lines']);

            $paidCentsLocked = (int) ($locked->amount_paid_cents ?? 0);
            $totalCentsLocked = (int) ($locked->total_cents ?? 0);
            $dueLocked = max(0, $totalCentsLocked - $paidCentsLocked);
            if ($dueLocked < 1) {
                return;
            }

            // Only apply up to the current due (if totals changed concurrently).
            $applyCents = min($dueCents, $dueLocked);

            $locked->payment_method = 'stripe';
            $locked->amount_paid_cents = min($totalCentsLocked, $paidCentsLocked + $applyCents);
            $intentId = (string) (($validated['stripe_payment_intent_id'] ?? '') ?: ((string) ($paymentResult['payment_intent_id'] ?? '')));
            if ($intentId !== '') {
                $locked->stripe_payment_intent_id = $intentId;
            }

            $stillDue = max(0, $totalCentsLocked - (int) $locked->amount_paid_cents);
            if ($stillDue < 1) {
                $locked->status = 'paid';
                $locked->expires_at = null;

                $lines = $locked->lines->where('status', 'active');
                $seatIds = $lines->pluck('seat_id')->filter()->values()->all();

                if (! empty($seatIds)) {
                    // Convert holds to sold when applicable.
                    $changed = VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->whereIn('status', ['held_offline', 'held_online'])
                        ->update(['status' => 'sold', 'held_until' => null, 'held_by_order_id' => null]);

                    if ($changed > 0) {
                        // Inventory: held → sold (only when we actually had holds).
                        $counts = $lines
                            ->groupBy('ticket_type_id')
                            ->map(fn ($g) => $g->count());

                        foreach ($counts as $ttId => $qty) {
                            $ttId = (string) $ttId;
                            $qty = (int) $qty;
                            if ($ttId === '' || $qty < 1) {
                                continue;
                            }

                            TicketType::query()
                                ->whereKey($ttId)
                                ->forEvent((string) $locked->event_id)
                                ->increment('quantity_sold', $qty);

                            TicketType::query()
                                ->whereKey($ttId)
                                ->forEvent((string) $locked->event_id)
                                ->update([
                                    'quantity_held' => DB::raw('CASE WHEN quantity_held >= '.(int) $qty.' THEN quantity_held - '.(int) $qty.' ELSE 0 END'),
                                ]);
                        }
                    }
                }
            }

            $locked->save();
        });

        return response()->json([
            'ok' => true,
            'confirmation_url' => route('checkout.confirmation', $order->id),
        ]);
    }
}
