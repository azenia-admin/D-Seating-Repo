<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreManualAttendeeRequest;
use App\Http\Requests\UpdateVirtualLinkRequest;
use App\Mail\OrderPaymentLink;
use App\Models\Attendee;
use App\Models\Buyer;
use App\Models\DiscountCode;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Refund;
use App\Models\TicketType;
use App\Models\VenueSeat;
use App\Services\AuditLogService;
use App\Services\CheckoutConfirmationMailService;
use App\Services\EventCheckInService;
use App\Services\OrderService;
use App\Services\SeatPlannerLayoutService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Stripe\Exception\ApiErrorException;
use Stripe\Refund as StripeRefund;
use Stripe\Stripe;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class EventAttendeeController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function orders(Event $event): View
    {
        $this->authorizeEventViewOrders($event);

        $q = request()->string('q')->toString();
        $requestedStatus = request()->string('status')->toString();
        $allowedStatuses = ['paid', 'draft', 'expired', 'all'];
        $status = in_array($requestedStatus, $allowedStatuses, true) ? $requestedStatus : 'paid';

        $baseOrdersQuery = Order::query()
            ->where('event_id', $event->id)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('order_number', 'like', "%{$q}%")
                        ->orWhere('qr_code', 'like', "%{$q}%")
                        ->orWhereHas('buyer', function ($b) use ($q) {
                            $b->where('email', 'like', "%{$q}%")
                                ->orWhere('first_name', 'like', "%{$q}%")
                                ->orWhere('last_name', 'like', "%{$q}%");
                        });
                });
            });

        $orders = (clone $baseOrdersQuery)
            ->when($status === 'paid', fn ($query) => $query->whereIn('status', ['paid', 'free']))
            ->when($status === 'draft', fn ($query) => $query->where('status', 'draft'))
            ->when($status === 'expired', fn ($query) => $query->where('status', 'expired'))
            ->with([
                'buyer',
                'attendees',
                'lines' => fn ($q) => $q->with(['ticketType', 'seat', 'attendee']),
            ])
            ->withCount([
                'lines as qty' => fn ($q) => $q->where('status', 'active'),
            ])
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $statusCounts = [
            'paid' => (clone $baseOrdersQuery)->whereIn('status', ['paid', 'free'])->count(),
            'draft' => (clone $baseOrdersQuery)->where('status', 'draft')->count(),
            'expired' => (clone $baseOrdersQuery)->where('status', 'expired')->count(),
            'all' => (clone $baseOrdersQuery)->count(),
        ];

        $discountsById = DiscountCode::query()
            ->where('event_id', $event->id)
            ->whereIn('id', $orders->pluck('discount_code_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'seat_enabled', 'is_active']);

        return view('organizer.events.attendees.orders', [
            'event' => $event,
            'orders' => $orders,
            'filters' => ['q' => $q, 'status' => $status],
            'statusCounts' => $statusCounts,
            'discountsById' => $discountsById,
            'ticketTypes' => $ticketTypes,
            'canRefundOrderWithCheckinOverride' => Gate::allows('refundOrderWithCheckInOverride', $event),
        ]);
    }

    public function availableSeats(Event $event, Request $request, SeatPlannerLayoutService $seatLayouts): JsonResponse
    {
        $this->authorizeEventBrowseOrderAvailableSeats($event);

        $data = $request->validate([
            'ticket_type_id' => ['required', 'uuid'],
        ]);

        $ticketTypeId = (string) $data['ticket_type_id'];

        $layout = $event->venueLayout;
        if (! $layout) {
            return response()->json(['ok' => true, 'seats' => []]);
        }

        $seats = VenueSeat::query()
            ->where('venue_layout_id', $layout->id)
            ->where('status', 'available')
            ->where('ticket_type_id', $ticketTypeId)
            ->orderBy('seat_ref')
            ->with(['ticketType:id,name'])
            ->get(['id', 'seat_ref', 'seat_number', 'ticket_type_id', 'venue_layout_id', 'x_pos', 'y_pos']);

        $labels = $seatLayouts->buyerDisplayLabelsForSeats($seats);

        // Natural sort for dropdowns (B.1, B.2, ... B.10) instead of lexicographic (B.1, B.11, ... B.2).
        $seats = $seats->sortBy(function ($s) use ($labels) {
            $label = (string) ($labels[(string) $s->id] ?? $s->seat_ref ?? '');
            $label = trim($label);

            $rowKey = '';
            $num = null;

            if (preg_match('/^([A-Za-z]+)\.(\d+)$/', $label, $m)) {
                $rowKey = strtoupper($m[1]);
                $num = (int) $m[2];
            } elseif (preg_match('/^([A-Za-z]+)\s*[·\-]\s*Seat\s*(\d+)$/i', $label, $m)) {
                $rowKey = strtoupper($m[1]);
                $num = (int) $m[2];
            } else {
                $ref = (string) ($s->seat_ref ?? '');
                if (preg_match('/^([A-Za-z]+)\.(\d+)$/', $ref, $m2)) {
                    $rowKey = strtoupper($m2[1]);
                    $num = (int) $m2[2];
                } else {
                    $rowKey = strtoupper($ref);
                }
            }

            return [$rowKey, $num ?? PHP_INT_MAX, $label];
        })->values();

        $out = $seats->map(fn ($s) => [
            'id' => (string) $s->id,
            'seat_ref' => (string) ($s->seat_ref ?? ''),
            'label' => (string) ($labels[(string) $s->id] ?? $s->seat_ref ?? ''),
            'category_name' => (string) ($s->ticketType?->name ?? ''),
            'ticket_type_name' => (string) ($s->ticketType?->name ?? ''),
            'ticket_type_id' => (string) ($s->ticket_type_id ?? ''),
        ])->values();

        return response()->json(['ok' => true, 'seats' => $out]);
    }

    public function sendPaymentLink(Event $event, Order $order, Request $request, AuditLogService $audit): JsonResponse
    {
        $this->authorizeEventSendOrderPaymentLink($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        try {
            return DB::transaction(function () use ($event, $order, $request, $audit): JsonResponse {
                /** @var Order $locked */
                $locked = Order::query()
                    ->whereKey($order->id)
                    ->where('event_id', $event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $locked->loadMissing(['buyer', 'event']);

                $buyerEmail = (string) ($locked->buyer?->email ?? '');
                if ($buyerEmail === '') {
                    return response()->json(['message' => 'This order has no buyer email to send to.'], 422);
                }

                $total = (int) ($locked->total_cents ?? 0);
                $paid = (int) ($locked->amount_paid_cents ?? 0);
                $due = max(0, $total - $paid);
                if ($due < 1) {
                    return response()->json(['message' => 'No balance is due on this order.'], 422);
                }

                // If a previously-paid order now has a balance due (e.g., organizer changed ticket type),
                // convert it to pending_payment so the buyer can complete payment.
                if ($locked->status !== 'pending_payment') {
                    if (in_array((string) $locked->status, ['paid', 'free'], true)) {
                        $locked->forceFill([
                            'status' => 'pending_payment',
                            'expires_at' => $locked->expires_at ?? now()->addHours(48),
                        ])->save();
                    } else {
                        return response()->json(['message' => 'Payment link can only be sent for orders with balance due.'], 422);
                    }
                }

                // "Payment link" in MVP: a secure order confirmation link that shows the balance due + organizer payment instructions.
                // (Stripe-style hosted payment links would be a larger scope change.)
                Mail::to($buyerEmail)->send(new OrderPaymentLink($locked));

                $audit->log(
                    (string) $event->id,
                    'order_payment_link_sent',
                    'Order',
                    (string) $locked->id,
                    ['to' => $buyerEmail],
                    ['to' => $buyerEmail],
                    $request,
                );

                return response()->json(['ok' => true, 'message' => 'Payment link sent.']);
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not send payment link right now.'], 422);
        }
    }

    public function add(Event $event): View
    {
        $this->authorizeEventAddManualAttendees($event);

        $format = (string) ($event->event_format ?? 'in_person');
        if ($format === '') {
            $format = 'in_person';
        }

        $ticketTypesQuery = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($format === 'virtual') {
            $ticketTypesQuery->where('seat_enabled', false);
        }

        $hybridManualAttendance = null;
        if ($format === 'hybrid') {
            $qAtt = request()->query('attendee_type');
            if (is_string($qAtt) && in_array($qAtt, ['in_person', 'virtual'], true)) {
                $hybridManualAttendance = $qAtt;
            } else {
                $oldAtt = old('attendee_type');
                $hybridManualAttendance = is_string($oldAtt) && in_array($oldAtt, ['in_person', 'virtual'], true)
                    ? $oldAtt
                    : 'in_person';
            }
            if ($hybridManualAttendance === 'virtual') {
                $ticketTypesQuery->where('seat_enabled', false);
            }
        }

        $ticketTypes = $ticketTypesQuery->get();

        $selectedTicketTypeId = request()->string('ticket_type_id')->toString();
        if ($selectedTicketTypeId === '') {
            $oldTt = old('ticket_type_id');
            $selectedTicketTypeId = is_string($oldTt) || is_numeric($oldTt) ? (string) $oldTt : '';
        }
        $selectedTicketType = $selectedTicketTypeId !== ''
            ? $ticketTypes->firstWhere('id', $selectedTicketTypeId)
            : null;

        return view('organizer.events.attendees.add', [
            'event' => $event,
            'ticketTypes' => $ticketTypes,
            'selectedTicketType' => $selectedTicketType,
            'hybridManualAttendance' => $hybridManualAttendance,
        ]);
    }

    public function seatPicker(Event $event, Request $request): View
    {
        $this->authorizeEventAddManualAttendees($event);

        $ticketTypeId = $request->query('ticket_type_id', '');
        $qty = max(1, min(50, (int) $request->query('qty', 1)));

        $ticketType = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true)
            ->whereKey($ticketTypeId)
            ->first();

        abort_unless($ticketType && $ticketType->seat_enabled, 404);

        $dataUrl = route('organizer.events.attendees.seat-picker.data', [
            'event' => $event->id,
            'ticket_type_id' => $ticketType->id,
            'qty' => $qty,
        ]);

        return view('organizer.events.attendees.seat-picker', [
            'event' => $event,
            'ticketType' => $ticketType,
            'qty' => $qty,
            'dataUrl' => $dataUrl,
        ]);
    }

    public function seatPickerData(Event $event, Request $request, SeatPlannerLayoutService $seatMaps): JsonResponse
    {
        $this->authorizeEventAddManualAttendees($event);

        $data = $request->validate([
            'ticket_type_id' => ['required', 'uuid'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $qty = max(1, min(50, (int) ($data['qty'] ?? 1)));

        $ticketType = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true)
            ->whereKey($data['ticket_type_id'])
            ->firstOrFail();

        abort_unless($ticketType->seat_enabled, 404);

        return response()->json($seatMaps->organizerManualSeatPickerPayload($event, $ticketType, $qty));
    }

    public function storeManual(Event $event, StoreManualAttendeeRequest $request, OrderService $orders, SeatPlannerLayoutService $seatLayouts, CheckoutConfirmationMailService $checkoutMails): RedirectResponse|JsonResponse
    {
        $this->authorizeEventAddManualAttendees($event);

        $data = $request->validated();

        $ticketType = TicketType::query()
            ->forEvent((string) $event->id)
            ->whereKey($data['ticket_type_id'])
            ->firstOrFail();

        if (! $ticketType->is_active) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'This ticket type is inactive and cannot be used for new registrations.',
                    'errors' => ['ticket_type_id' => ['This ticket type is inactive and cannot be used for new registrations.']],
                ], 422);
            }

            return redirect()
                ->back()
                ->withErrors(['ticket_type_id' => 'This ticket type is inactive and cannot be used for new registrations.'])
                ->withInput();
        }

        if (! $ticketType->isPurchasableAt(now(), false)) {
            $at = now();
            $tz = $event->timezone ?? config('app.timezone');
            $salesMsg = 'This ticket type is outside its sales window.';
            if ($ticketType->sales_start_at && $at->lt($ticketType->sales_start_at)) {
                $salesMsg = (string) __('Sales open :when.', [
                    'when' => $ticketType->sales_start_at->timezone($tz)->format('M j, Y g:i A T'),
                ]);
            } elseif ($ticketType->sales_end_at && $at->gt($ticketType->sales_end_at)) {
                $salesMsg = (string) __('Sales ended :when.', [
                    'when' => $ticketType->sales_end_at->timezone($tz)->format('M j, Y g:i A T'),
                ]);
            }
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $salesMsg,
                    'errors' => ['ticket_type_id' => [$salesMsg]],
                ], 422);
            }

            return redirect()
                ->back()
                ->withErrors(['ticket_type_id' => $salesMsg])
                ->withInput();
        }

        $qty = (int) $data['qty'];
        $markPaid = $request->boolean('mark_paid');
        if (is_array($request->input('mark_paid'))) {
            $markPaid = collect($request->input('mark_paid'))->contains(
                fn ($v) => $v === true || $v === 1 || $v === '1' || $v === 'on' || $v === 'true'
            );
        }
        $sendToGuests = $request->boolean('send_to_guests');
        if (is_array($request->input('send_to_guests'))) {
            $sendToGuests = collect($request->input('send_to_guests'))->contains(
                fn ($v) => $v === true || $v === 1 || $v === '1' || $v === 'on' || $v === 'true'
            );
        }
        $effective = $request->resolvedAttendeeType($event);

        $seatIds = array_values(array_unique(array_filter($data['seat_ids'] ?? [], fn ($v) => is_string($v) && $v !== '')));
        if (! ($ticketType->seat_enabled && $effective === 'in_person')) {
            $seatIds = [];
        }

        if ($ticketType->seat_enabled && $effective === 'in_person') {
            if (count($seatIds) !== $qty) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Select exactly '.$qty.' seat(s) for this ticket type.',
                        'errors' => ['seat_ids' => ['Select exactly '.$qty.' seat(s) for this ticket type.']],
                    ], 422);
                }

                return redirect()
                    ->back()
                    ->withErrors(['seat_ids' => 'Select exactly '.$qty.' seat(s) for this ticket type.'])
                    ->withInput();
            }
        }

        $payloadAttendees = is_array($data['attendees'] ?? null) ? $data['attendees'] : [];
        if ($sendToGuests) {
            if (count($payloadAttendees) !== $qty) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Enter attendee details for each ticket.',
                        'errors' => ['attendees' => ['Enter attendee details for each ticket.']],
                    ], 422);
                }

                return redirect()
                    ->back()
                    ->withErrors(['attendees' => 'Enter attendee details for each ticket.'])
                    ->withInput();
            }
            foreach ($payloadAttendees as $idx => $row) {
                $row = is_array($row) ? $row : [];
                foreach (['first_name', 'last_name', 'email'] as $k) {
                    if (empty($row[$k])) {
                        if ($request->expectsJson()) {
                            return response()->json([
                                'message' => 'Attendee details are incomplete.',
                                'errors' => ['attendees' => ['Attendee details are incomplete.']],
                            ], 422);
                        }

                        return redirect()
                            ->back()
                            ->withErrors(['attendees' => 'Attendee details are incomplete.'])
                            ->withInput();
                    }
                }
            }
        }

        $optionalVirtualLink = null;
        if ($effective === 'virtual') {
            $raw = trim((string) ($data['virtual_link'] ?? ''));
            if ($raw !== '') {
                $optionalVirtualLink = $raw;
            }
        }

        try {
            $createdOrderId = null;

            DB::transaction(function () use ($event, $orders, $data, $ticketType, $qty, $seatIds, $markPaid, $sendToGuests, $payloadAttendees, $effective, $optionalVirtualLink, $seatLayouts, &$createdOrderId): void {
                $buyer = Buyer::firstOrCreate(
                    ['event_id' => $event->id, 'email' => $data['buyer_email']],
                    [
                        'first_name' => $data['buyer_first_name'],
                        'last_name' => $data['buyer_last_name'],
                        'phone' => $data['buyer_phone'] ?? null,
                    ]
                );

                $buyer->forceFill(array_filter([
                    'first_name' => $data['buyer_first_name'],
                    'last_name' => $data['buyer_last_name'],
                    'phone' => $data['buyer_phone'] ?? null,
                ], fn ($v) => $v !== null && $v !== ''))->save();

                $subtotalCents = $qty * (int) ($ticketType->price_cents ?? 0);
                $expiresAt = null;

                $status = $subtotalCents === 0 ? 'free' : ($markPaid ? 'paid' : 'pending_payment');
                $amountPaidCents = ($status === 'paid') ? $subtotalCents : 0;

                $paymentMethod = $subtotalCents === 0 ? null : ($data['payment_method'] ?? 'cash');
                // Manual offline unpaid orders should expire after 48h (both reserved seats and GA).
                if ($status === 'pending_payment' && in_array((string) $paymentMethod, ['cash', 'check'], true)) {
                    $expiresAt = now()->addHours((int) config('seating.offline_hold_hours', 48));
                }

                $order = Order::create([
                    'event_id' => $event->id,
                    'buyer_id' => $buyer->id,
                    'created_by_user_id' => Auth::id(),
                    'order_number' => $orders->generateOrderNumber(),
                    'order_type' => 'manual',
                    'status' => $status,
                    'payment_method' => $paymentMethod,
                    'subtotal_cents' => $subtotalCents,
                    'discount_cents' => 0,
                    // Manual orders do not apply ticket type pass-through fees by design; fee is always zero for organizer-initiated registrations (public checkout still uses fee_percent / fee_type).
                    'fee_cents' => 0,
                    'total_cents' => $subtotalCents,
                    'amount_paid_cents' => $amountPaidCents,
                    'qr_code' => $orders->generateQrCode(),
                    'checkin_count' => 0,
                    'expires_at' => $expiresAt,
                    'internal_notes' => $data['internal_notes'] ?? null,
                    'send_to_guests' => $sendToGuests,
                ]);

                // Seats: lock and update status if used
                $seats = collect();
                if (! empty($seatIds)) {
                    $seats = VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->whereHas('layout', fn ($q) => $q->where('event_id', $event->id))
                        ->where('ticket_type_id', $ticketType->id)
                        ->lockForUpdate()
                        ->get(['id', 'status']);

                    if ($seats->count() !== count($seatIds) || $seats->contains(fn ($s) => $s->status !== 'available')) {
                        abort(422, 'One or more selected seats are invalid or no longer available.');
                    }

                    $newSeatStatus = ($status === 'paid' || $status === 'free') ? 'sold' : 'held_offline';
                    VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->update([
                            'status' => $newSeatStatus,
                            'held_until' => $newSeatStatus === 'held_offline' ? $expiresAt : null,
                        ]);
                }

                $buyerSeatTitleBySeatId = [];
                if ($seatIds !== []) {
                    $seatModelsForTitles = VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->with('layout')
                        ->get();
                    $buyerSeatTitleBySeatId = $seatLayouts->buyerDisplayLabelsForSeats($seatModelsForTitles);
                }

                // Inventory counters for manual orders:
                // - paid/free: increment sold
                // - pending_payment: increment held
                if ($status === 'pending_payment') {
                    TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey($ticketType->id)
                        ->increment('quantity_held', $qty);
                } elseif (in_array($status, ['paid', 'free'], true)) {
                    TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey($ticketType->id)
                        ->increment('quantity_sold', $qty);
                }

                // Create order lines + attendees (buyer-as-attendee default for manual entry)
                for ($i = 0; $i < $qty; $i++) {
                    $row = $sendToGuests ? ($payloadAttendees[$i] ?? []) : [];
                    $seatIdForAttendee = $effective === 'in_person' ? ($seatIds[$i] ?? null) : null;
                    $virtualLink = $effective === 'virtual' ? $optionalVirtualLink : null;
                    $registrationStatus = ($effective === 'virtual' && ! $virtualLink) ? 'pending_link' : 'registered';

                    $attendee = Attendee::create([
                        'order_id' => $order->id,
                        'event_id' => $event->id,
                        'attendee_type' => $effective,
                        'seat_id' => $seatIdForAttendee,
                        'virtual_link' => $virtualLink,
                        'first_name' => $sendToGuests ? (string) ($row['first_name'] ?? '') : $buyer->first_name,
                        'last_name' => $sendToGuests ? (string) ($row['last_name'] ?? '') : $buyer->last_name,
                        'email' => $sendToGuests ? (string) ($row['email'] ?? '') : $buyer->email,
                        'phone' => $sendToGuests ? (($row['phone'] ?? null) ?: null) : $buyer->phone,
                        'address_line1' => $sendToGuests ? (($row['address_line1'] ?? null) ?: null) : null,
                        'address_city' => $sendToGuests ? (($row['address_city'] ?? null) ?: null) : null,
                        'address_country' => $sendToGuests ? (($row['address_country'] ?? null) ?: null) : null,
                        'registration_status' => $registrationStatus,
                        'form_responses' => null,
                        'confirmation_sent_at' => null,
                    ]);

                    $seatIdStr = $seatIdForAttendee !== null && $seatIdForAttendee !== '' ? (string) $seatIdForAttendee : '';
                    OrderLine::create([
                        'order_id' => $order->id,
                        'ticket_type_id' => $ticketType->id,
                        'seat_id' => $seatIdForAttendee,
                        'attendee_id' => $attendee->id,
                        'ticket_name_snapshot' => $ticketType->name,
                        'seat_title_snapshot' => $seatIdStr !== '' ? ($buyerSeatTitleBySeatId[$seatIdStr] ?? null) : null,
                        'unit_price_cents' => (int) ($ticketType->price_cents ?? 0),
                        'status' => 'active',
                    ]);
                }

                $createdOrderId = $order->id;
            });

            if ($createdOrderId !== null) {
                $fresh = Order::query()
                    ->whereKey($createdOrderId)
                    ->with(['buyer', 'event', 'lines.ticketType', 'lines.seat'])
                    ->first();
                if ($fresh && in_array((string) $fresh->status, ['paid', 'free'], true)) {
                    $checkoutMails->sendCheckoutEmails($fresh);
                }
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with('toast_error', 'Could not create the manual order. Please try again.')
                ->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Attendees registered.',
                'redirect_url' => route('organizer.events.attendees.orders', ['event' => $event->id]),
            ]);
        }

        return redirect()
            ->route('organizer.events.attendees.orders', ['event' => $event->id])
            ->with('toast_success', 'Attendees registered.');
    }

    public function checkin(Event $event): View
    {
        $this->authorizeEventCheckInAttendees($event);

        $q = request()->string('q')->toString();
        $normalizedPhone = preg_replace('/\D+/', '', $q);
        $qr = request()->string('qr')->toString();
        $qrFoundOrder = null;
        $qrRemaining = null;

        if ($qr !== '') {
            $qrFoundOrder = Order::query()
                ->where('event_id', $event->id)
                ->where(function ($sub) use ($qr) {
                    $sub->where('qr_code', $qr)->orWhere('order_number', $qr);
                })
                ->withCount([
                    'lines as lines_total' => fn ($q) => $q->where('status', 'active'),
                    'lines as lines_checked_in' => fn ($q) => $q->where('status', 'active')->whereNotNull('checked_in_at'),
                ])
                ->first();

            if ($qrFoundOrder) {
                $qrRemaining = max(0, (int) $qrFoundOrder->lines_total - (int) $qrFoundOrder->lines_checked_in);
            }
        }

        $rows = Attendee::query()
            ->where('attendees.event_id', $event->id)
            ->join('orders', 'orders.id', '=', 'attendees.order_id')
            ->leftJoin('buyers', 'buyers.id', '=', 'orders.buyer_id')
            ->select([
                'attendees.id as attendee_id',
                'attendees.first_name',
                'attendees.last_name',
                'attendees.email',
                'attendees.phone',
                'attendees.registration_status',
                'orders.id as order_id',
                'orders.order_number',
                'orders.status as order_status',
                'orders.checkin_count',
                'orders.qr_code',
                DB::raw("(select count(*) from order_lines ol where ol.attendee_id = attendees.id and ol.status = 'active') as active_lines_count"),
                DB::raw("(select count(*) from order_lines ol where ol.attendee_id = attendees.id and ol.status = 'active' and ol.checked_in_at is null) as unchecked_lines_count"),
                DB::raw('(select tt.name from order_lines ol inner join ticket_types tt on tt.id = ol.ticket_type_id where ol.attendee_id = attendees.id and ol.status = \'active\' order by ol.id asc limit 1) as ticket_name'),
                'buyers.first_name as buyer_first_name',
                'buyers.last_name as buyer_last_name',
                'buyers.email as buyer_email',
            ])
            ->when($q !== '', function ($query) use ($q, $normalizedPhone) {
                $query->where(function ($sub) use ($q, $normalizedPhone) {
                    $sub->where('orders.order_number', 'like', "%{$q}%")
                        ->orWhere('orders.qr_code', 'like', "%{$q}%")
                        ->orWhere('attendees.first_name', 'like', "%{$q}%")
                        ->orWhere('attendees.last_name', 'like', "%{$q}%")
                        ->orWhere('attendees.email', 'like', "%{$q}%")
                        ->orWhere('buyers.first_name', 'like', "%{$q}%")
                        ->orWhere('buyers.last_name', 'like', "%{$q}%")
                        ->orWhere('buyers.email', 'like', "%{$q}%");

                    if (is_string($normalizedPhone) && $normalizedPhone !== '') {
                        // Best-effort phone normalization: strip common separators on the column and compare digits.
                        $sub->orWhereRaw(
                            "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(attendees.phone,''), '+',''), ' ', ''), '-', ''), '(', ''), ')', '') LIKE ?",
                            ["%{$normalizedPhone}%"]
                        );
                        $sub->orWhereRaw(
                            "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(buyers.phone,''), '+',''), ' ', ''), '-', ''), '(', ''), ')', '') LIKE ?",
                            ["%{$normalizedPhone}%"]
                        );
                    }
                });
            })
            ->orderByDesc('orders.created_at')
            ->paginate(25)
            ->withQueryString();

        $checkInService = app(EventCheckInService::class);

        return view('organizer.events.attendees.checkin', [
            'event' => $event,
            'rows' => $rows,
            'filters' => ['q' => $q],
            'qr' => $qr,
            'qrFoundOrder' => $qrFoundOrder,
            'qrRemaining' => $qrRemaining,
            'allowUnpaidCheckin' => $checkInService->eventAllowsUnpaidCheckin($event),
        ]);
    }

    public function checkinScanner(Event $event): View
    {
        $this->authorizeEventCheckInAttendees($event);

        return view('organizer.events.attendees.scanner', [
            'event' => $event,
            'checkinUrl' => route('organizer.events.attendees.checkin.qr', ['event' => $event->id]),
            'manualCheckinUrl' => route('organizer.events.attendees.checkin', ['event' => $event->id]),
        ]);
    }

    public function checkinOne(Event $event, Attendee $attendee, Request $request, EventCheckInService $checkIn, AuditLogService $audit): RedirectResponse|JsonResponse
    {
        $this->authorizeEventCheckInAttendees($event);
        abort_if((string) $attendee->event_id !== (string) $event->id, 404);

        $old = [
            'attendee_id' => (string) $attendee->id,
            'order_id' => (string) ($attendee->order_id ?? ''),
            'registration_status' => (string) ($attendee->registration_status ?? ''),
        ];

        $result = $checkIn->checkInAttendee(
            $event,
            $attendee,
            $request->user(),
            'manual_search',
            $request,
        );

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $result['message'] ?? 'Check-in failed.'], 422);
            }

            return redirect()
                ->back()
                ->with('toast_error', $result['message'] ?? 'Check-in failed.');
        }

        $attendeeFresh = Attendee::query()->whereKey($attendee->id)->first();
        $new = [
            'attendee_id' => (string) $attendee->id,
            'order_id' => (string) ($result['order_id'] ?? $attendee->order_id ?? ''),
            'registration_status' => (string) ($attendeeFresh?->registration_status ?? $attendee->registration_status ?? ''),
            'method' => 'manual_search',
            'quantity_checked_in' => 1,
        ];

        $audit->log(
            (string) $event->id,
            'attendee_checked_in',
            Attendee::class,
            (string) $attendee->id,
            $old,
            $new,
            $request,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Attendee checked in.',
            ]);
        }

        return redirect()
            ->back()
            ->with('toast_success', 'Attendee checked in.');
    }

    public function checkinByQr(Event $event, Request $request, EventCheckInService $checkIn, AuditLogService $audit): RedirectResponse|JsonResponse
    {
        $this->authorizeEventCheckInAttendees($event);

        $data = $request->validate([
            'qr' => ['required', 'string', 'max:36'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $qr = trim((string) $data['qr']);
        $qty = (int) ($data['qty'] ?? 1);

        $old = [
            'qr' => $qr,
            'qty_requested' => $qty,
        ];

        $result = $checkIn->checkInByQrOrder($event, $qr, $qty, $request->user(), $request);

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $result['message'] ?? 'Check-in failed.'], 422);
            }

            return redirect()
                ->route('organizer.events.attendees.checkin', ['event' => $event->id, 'qr' => $qr])
                ->with('toast_error', $result['message'] ?? 'Check-in failed.');
        }

        $order = Order::query()
            ->where('event_id', $event->id)
            ->where(function ($sub) use ($qr) {
                $sub->where('qr_code', $qr)->orWhere('order_number', $qr);
            })
            ->first();

        $checked = (int) ($result['quantity'] ?? $qty);
        $orderLabel = $order?->order_number ?? $qr;

        $auditableId = (string) ($result['order_id'] ?? $order?->id ?? '');
        if ($auditableId !== '') {
            $audit->log(
                (string) $event->id,
                'order_checked_in_by_qr',
                'Order',
                $auditableId,
                $old,
                [
                    'qr' => $qr,
                    'qty_requested' => $qty,
                    'qty_checked_in' => $checked,
                    'order_id' => $auditableId,
                    'order_number' => (string) ($result['order_number'] ?? $order?->order_number ?? ''),
                    'remaining_before' => $result['remaining_before'] ?? null,
                    'remaining_after' => $result['remaining_after'] ?? null,
                    'method' => 'qr_scan',
                ],
                $request,
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Checked in {$checked} attendee(s) for order {$orderLabel}.",
                'quantity' => $checked,
                'order_number' => (string) ($result['order_number'] ?? $order?->order_number ?? ''),
                'attendee' => [
                    'id' => $result['attendee_id'] ?? null,
                    'name' => $result['attendee_name'] ?? null,
                    'ticket' => $result['ticket_name'] ?? null,
                    'seat' => $result['seat_ref'] ?? null,
                ],
            ]);
        }

        return redirect()
            ->route('organizer.events.attendees.checkin', ['event' => $event->id, 'qr' => $qr])
            ->with('toast_success', "Checked in {$checked} attendee(s) for order {$orderLabel}.");
    }

    public function management(Event $event): View
    {
        $this->authorizeEventBrowseAttendeeManagement($event);

        $q = request()->string('q')->toString();

        $attendees = Attendee::query()
            ->where('attendees.event_id', $event->id)
            ->with([
                'order.buyer',
                'seat',
                'order.lines' => fn ($q) => $q->where('status', 'active')->with(['ticketType', 'seat']),
            ])
            ->orderByDesc('attendees.created_at')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('attendees.first_name', 'like', "%{$q}%")
                        ->orWhere('attendees.last_name', 'like', "%{$q}%")
                        ->orWhere('attendees.email', 'like', "%{$q}%")
                        ->orWhereHas('order', function ($o) use ($q) {
                            $o->where('order_number', 'like', "%{$q}%")
                                ->orWhere('qr_code', 'like', "%{$q}%");
                        });
                });
            })
            ->paginate(25)
            ->withQueryString();

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'seat_enabled', 'is_active']);

        return view('organizer.events.attendees.management', [
            'event' => $event,
            'attendees' => $attendees,
            'filters' => ['q' => $q],
            'ticketTypes' => $ticketTypes,
        ]);
    }

    public function updateVirtualLink(
        Event $event,
        Attendee $attendee,
        UpdateVirtualLinkRequest $request,
        CheckoutConfirmationMailService $checkoutMails,
    ): JsonResponse {
        $this->authorizeEventEditOrderAttendees($event);
        abort_if((string) $attendee->event_id !== (string) $event->id, 404);
        if (! $attendee->isVirtual()) {
            return response()->json([
                'message' => 'Virtual links can only be assigned to online attendees.',
            ], 422);
        }

        $newStatus = (string) ($attendee->registration_status ?? '') === 'checked_in'
            ? 'checked_in'
            : 'registered';

        $attendee->forceFill([
            'virtual_link' => $request->validated('virtual_link'),
            'registration_status' => $newStatus,
        ])->save();

        $message = 'Virtual link saved.';
        $order = $attendee->order;
        if ($order) {
            // One email to this attendee only (ticket template includes join link when set).
            if ($checkoutMails->sendAttendeeTicketOnly($order, $attendee)) {
                $message = 'Virtual link saved and ticket email sent to the attendee.';
            } else {
                $message = 'Virtual link saved, but the email could not be sent. Try resend from Orders.';
            }
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'virtual_link' => $attendee->virtual_link,
            'registration_status' => $attendee->registration_status,
        ]);
    }

    public function resendOrderConfirmation(Event $event, Order $order, Request $request, CheckoutConfirmationMailService $checkoutMails): JsonResponse|RedirectResponse
    {
        $this->authorizeEventResendOrderConfirmation($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $order->loadMissing(['buyer', 'event', 'lines.seat.ticketType', 'lines.ticketType']);

        $recipients = [];
        if ($order->buyer?->email) {
            $recipients[] = $order->buyer->email;
        }

        $attendeeEmails = Attendee::query()
            ->where('order_id', $order->id)
            ->whereNotNull('email')
            ->pluck('email')
            ->map(fn ($e) => trim((string) $e))
            ->filter(fn ($e) => $e !== '')
            ->unique()
            ->values()
            ->all();

        $recipients = array_values(array_unique(array_merge($recipients, $attendeeEmails)));

        if (count($recipients) === 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No recipient emails found for this order.'], 422);
            }

            return redirect()
                ->back()
                ->with('toast_error', 'No recipient emails found for this order.');
        }

        try {
            $checkoutMails->sendCheckoutEmails($order);
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Could not resend confirmation right now.'], 422);
            }

            return redirect()
                ->back()
                ->with('toast_error', 'Could not resend confirmation right now.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Confirmation email sent to '.count($recipients).' recipient(s).',
            ]);
        }

        return redirect()
            ->back()
            ->with('toast_success', 'Confirmation email resent.');
    }

    public function cancelOrder(Request $request, Event $event, Order $order, AuditLogService $audit): RedirectResponse|JsonResponse
    {
        $this->authorizeEventCancelOrder($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        // PRD rule: do not cancel paid/free orders here (refund flow is separate).
        if (in_array($order->status, ['paid', 'free'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Paid orders cannot be cancelled here.',
                ], 422);
            }

            return redirect()
                ->back()
                ->with('toast_error', 'Paid orders cannot be cancelled here.');
        }

        try {
            DB::transaction(function () use ($order, $event, $request, $audit): void {
                /** @var Order|null $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
                if (! $locked) {
                    abort(404);
                }

                if (in_array($locked->status, ['paid', 'free'], true)) {
                    abort(422, 'Paid orders cannot be cancelled.');
                }

                $old = [
                    'status' => (string) ($locked->status ?? ''),
                    'cancelled_at' => $locked->cancelled_at?->toIso8601String(),
                ];

                // Cancel order + lines (keep records for audit).
                $locked->forceFill([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ])->save();

                $lines = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->lockForUpdate()
                    ->get(['id', 'seat_id', 'status', 'checked_in_at']);

                if ($lines->where('status', 'active')->contains(fn ($l) => $l->checked_in_at !== null)) {
                    abort(422, 'Cannot cancel checked-in registrations.');
                }

                OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->update(['status' => 'cancelled']);

                // Inventory: decrement held counts for cancelled orders (draft/pending_payment).
                $counts = OrderLine::query()
                    ->selectRaw('ticket_type_id, count(*) as qty')
                    ->where('order_id', $locked->id)
                    ->where('status', 'cancelled')
                    ->groupBy('ticket_type_id')
                    ->get();

                foreach ($counts as $row) {
                    $ttId = (string) $row->ticket_type_id;
                    $qty = (int) $row->qty;
                    if ($ttId !== '' && $qty > 0) {
                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey($ttId)
                            ->update([
                                // MySQL UNSIGNED underflow protection: avoid `quantity_held - n` going negative before GREATEST().
                                'quantity_held' => DB::raw('CASE WHEN quantity_held >= '.(int) $qty.' THEN quantity_held - '.(int) $qty.' ELSE 0 END'),
                            ]);
                    }
                }

                $seatIds = $lines->pluck('seat_id')->filter()->values()->all();
                if (! empty($seatIds)) {
                    // Release only seats that are not sold.
                    VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->whereIn('status', ['held_online', 'held_offline'])
                        ->update([
                            'status' => 'available',
                            'held_until' => null,
                        ]);
                }

                $cancelledAttendeeIds = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->whereNotNull('attendee_id')
                    ->pluck('attendee_id')
                    ->unique()
                    ->values()
                    ->all();
                $checkIn = app(EventCheckInService::class);
                foreach ($cancelledAttendeeIds as $aid) {
                    $checkIn->syncAttendeeRegistrationStatusFromLines((string) $aid);
                }

                $audit->log(
                    (string) $event->id,
                    'order_cancelled',
                    'Order',
                    (string) $locked->id,
                    $old,
                    [
                        'status' => (string) ($locked->status ?? ''),
                        'cancelled_at' => $locked->cancelled_at?->toIso8601String(),
                    ],
                    $request,
                );
            });
        } catch (\Throwable $e) {
            // Preserve intended HTTP errors from `abort(…)` inside the transaction.
            if ($e instanceof HttpExceptionInterface) {
                $status = (int) $e->getStatusCode();
                $msg = $e->getMessage() !== '' ? $e->getMessage() : 'Could not cancel this order.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg], $status);
                }

                return redirect()
                    ->back()
                    ->with('toast_error', $msg);
            }

            report($e);

            if ($request->expectsJson()) {
                $msg = config('app.debug') ? ($e->getMessage() ?: 'Could not cancel this order right now.') : 'Could not cancel this order right now.';

                return response()->json([
                    'message' => $msg,
                ], 500);
            }

            return redirect()
                ->back()
                ->with('toast_error', 'Could not cancel this order right now.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Order cancelled.',
            ]);
        }

        return redirect()
            ->back()
            ->with('toast_success', 'Order cancelled.');
    }

    public function refundOrder(Event $event, Order $order, Request $request, AuditLogService $audit): JsonResponse
    {
        $this->authorizeEventRefundOrder($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'type' => ['required', 'in:full,partial'],
            'reason' => ['nullable', 'string', 'max:500'],
            'line_ids' => ['array'],
            'line_ids.*' => ['uuid'],
            'admin_override' => ['sometimes', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $type = (string) $data['type'];
        $lineIds = is_array($data['line_ids'] ?? null) ? $data['line_ids'] : [];
        $adminOverrideRequested = (bool) ($data['admin_override'] ?? false);
        $overrideReason = isset($data['override_reason']) ? trim((string) $data['override_reason']) : '';

        if ($type === 'partial' && count($lineIds) === 0) {
            return response()->json(['message' => 'Select at least one line item to refund.'], 422);
        }

        $eventForRules = Event::query()->whereKey($event->id)->first(['id', 'starts_at', 'timezone']) ?? $event;

        try {
            $result = DB::transaction(function () use ($event, $eventForRules, $order, $request, $audit, $type, $lineIds, $data, $adminOverrideRequested, $overrideReason): array {
                /** @var Order $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

                if (! in_array($locked->status, ['paid', 'free', 'partially_refunded'], true)) {
                    abort(422, 'Only paid/free orders can be refunded.');
                }

                $lines = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get(['id', 'ticket_type_id', 'seat_id', 'attendee_id', 'unit_price_cents', 'fee_cents', 'discount_cents', 'checked_in_at', 'status']);

                $target = $type === 'partial'
                    ? $lines->whereIn('id', $lineIds)->values()
                    : $lines->values();

                if ($target->isEmpty()) {
                    abort(422, 'No refundable line items found.');
                }

                if ($type === 'partial' && $target->contains(fn ($l) => $l->checked_in_at !== null)) {
                    abort(422, 'Cannot refund checked-in registrations. Choose only ticket lines that are not checked in.');
                }

                $hasCheckedInAmongTarget = $target->contains(fn ($l) => $l->checked_in_at !== null);
                if ($type === 'full' && $hasCheckedInAmongTarget) {
                    if (! $adminOverrideRequested) {
                        abort(422, 'Full refund is blocked because one or more attendees are already checked in. Use an admin override with a documented reason, or issue a partial refund for unchecked tickets only.');
                    }
                    $this->authorizeEventRefundOrderWithCheckinOverride($event);
                    if ($overrideReason === '') {
                        abort(422, 'Override reason is required when refunding checked-in tickets on a full refund.');
                    }
                }

                $eventHasStarted = $eventForRules->hasOfficiallyStarted();
                $linesReleasingInventory = $target->filter(
                    fn ($l) => $l->checked_in_at === null && ! $eventHasStarted,
                )->values();

                $old = [
                    'order_status' => $locked->status,
                    'refundable_line_ids' => $lines->pluck('id')->values()->all(),
                    'amount_paid_cents' => (int) ($locked->amount_paid_cents ?? 0),
                    'total_cents' => (int) ($locked->total_cents ?? 0),
                    'discount_cents' => (int) ($locked->discount_cents ?? 0),
                ];

                $refundBreakdown = $this->monetaryRefundDetailsForLineSubset(
                    $target,
                    $lines,
                    (int) ($locked->discount_cents ?? 0),
                );
                $refundAmountFromLines = (int) ($refundBreakdown['refund_cents'] ?? 0);
                $allocatedOrderDiscountCents = (int) ($refundBreakdown['allocated_order_discount_cents'] ?? 0);

                $capPaid = max(0, (int) ($locked->amount_paid_cents ?? 0));
                $refundAmountCents = min($refundAmountFromLines, $capPaid);
                if ($refundAmountFromLines > 0 && $refundAmountCents < $refundAmountFromLines) {
                    $allocatedOrderDiscountCents = (int) floor($allocatedOrderDiscountCents * $refundAmountCents / $refundAmountFromLines);
                }

                if ($refundAmountCents < 1) {
                    abort(422, 'Refund amount must be greater than zero.');
                }

                $stripeRefundId = null;
                $stripeManualSettlement = false;

                // Stripe refund (PRD): when a PaymentIntent id exists, refund via Stripe API.
                // If the order is marked Stripe-paid but no PI was stored (imports, legacy, edge cases),
                // record the refund in-app only — organizer settles funds with the attendee outside Stripe.
                if (($locked->payment_method ?? null) === 'stripe' && (int) ($locked->total_cents ?? 0) > 0) {
                    $pi = (string) ($locked->stripe_payment_intent_id ?? '');
                    if ($pi === '') {
                        $stripeManualSettlement = true;
                    } elseif (! is_string(config('services.stripe.secret')) || trim((string) config('services.stripe.secret')) === '') {
                        abort(422, 'Stripe is not configured on this server.');
                    } else {
                        $stripeAmount = min($refundAmountCents, $capPaid);
                        if ($stripeAmount < 1) {
                            abort(422, 'No card balance remains to refund on this order (amount may already have been refunded).');
                        }

                        Stripe::setApiKey(config('services.stripe.secret'));

                        try {
                            $stripeRefund = StripeRefund::create([
                                'payment_intent' => $pi,
                                'amount' => $stripeAmount,
                                'metadata' => [
                                    'order_id' => (string) $locked->id,
                                    'event_id' => (string) $event->id,
                                    'type' => $type,
                                ],
                            ]);
                            $stripeRefundId = is_string($stripeRefund->id ?? null) ? $stripeRefund->id : null;
                        } catch (ApiErrorException $e) {
                            abort(422, $e->getMessage() ?: 'Stripe refund failed.');
                        }
                    }
                }

                $refundMeta = [
                    'line_ids' => $target->pluck('id')->values()->all(),
                    'admin_override' => $type === 'full' && $hasCheckedInAmongTarget && $adminOverrideRequested,
                    'override_reason' => ($type === 'full' && $hasCheckedInAmongTarget && $adminOverrideRequested) ? $overrideReason : null,
                    'event_has_started' => $eventHasStarted,
                    'inventory_released_line_ids' => $linesReleasingInventory->pluck('id')->values()->all(),
                    'refund_from_lines_cents' => $refundAmountFromLines,
                    'allocated_order_discount_cents' => $allocatedOrderDiscountCents,
                    'capped_by_amount_paid' => $refundAmountFromLines > $refundAmountCents,
                ];
                if ($stripeManualSettlement) {
                    $refundMeta['manual_stripe_settlement'] = true;
                    $refundMeta['stripe_refund_skipped_reason'] = 'missing_payment_intent';
                }

                $refund = Refund::create([
                    'order_id' => $locked->id,
                    'event_id' => $event->id,
                    'created_by_user_id' => Auth::id(),
                    'type' => $type,
                    'amount_cents' => max(0, $refundAmountCents),
                    'stripe_refund_id' => $stripeRefundId,
                    'reason' => $data['reason'] ?? null,
                    'meta' => $refundMeta,
                ]);

                OrderLine::query()
                    ->whereIn('id', $target->pluck('id')->all())
                    ->update([
                        'status' => 'refunded',
                        'refunded_at' => now(),
                    ]);

                $attendeeIds = $target->pluck('attendee_id')->filter()->unique()->values()->all();
                $checkIn = app(EventCheckInService::class);
                foreach ($attendeeIds as $aid) {
                    $checkIn->syncAttendeeRegistrationStatusFromLines((string) $aid);
                }

                $seatIds = $linesReleasingInventory->pluck('seat_id')->filter()->values()->all();
                if (! empty($seatIds)) {
                    VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->where('status', 'sold')
                        ->update([
                            'status' => 'available',
                            'held_until' => null,
                            'held_by_order_id' => null,
                        ]);
                }

                $counts = $linesReleasingInventory
                    ->groupBy('ticket_type_id')
                    ->map(fn ($rows) => $rows->count());

                foreach ($counts as $ttId => $qty) {
                    if (! $ttId || $qty <= 0) {
                        continue;
                    }
                    TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey((string) $ttId)
                        ->update([
                            'quantity_sold' => DB::raw('CASE WHEN quantity_sold >= '.(int) $qty.' THEN quantity_sold - '.(int) $qty.' ELSE 0 END'),
                        ]);
                }

                $newPaid = max(0, (int) ($locked->amount_paid_cents ?? 0) - $refundAmountCents);

                $remainingActiveLines = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->get(['unit_price_cents', 'fee_cents', 'discount_cents']);

                $remainingActive = $remainingActiveLines->count();

                $newSubtotal = (int) $remainingActiveLines->sum(fn (OrderLine $l) => (int) ($l->unit_price_cents ?? 0));
                $newFee = (int) $remainingActiveLines->sum(fn (OrderLine $l) => (int) ($l->fee_cents ?? 0));
                $newDiscount = 0;
                if ($remainingActive > 0) {
                    $newDiscount = max(
                        0,
                        min(
                            max(0, (int) ($locked->discount_cents ?? 0) - $allocatedOrderDiscountCents),
                            max(0, $newSubtotal),
                        ),
                    );
                }
                $newTotal = max(0, $newSubtotal - $newDiscount + $newFee);

                $newStatus = $remainingActive === 0 ? 'refunded' : 'partially_refunded';
                $locked->forceFill([
                    'status' => $newStatus,
                    'amount_paid_cents' => $newPaid,
                    'subtotal_cents' => $newSubtotal,
                    'fee_cents' => $newFee,
                    'discount_cents' => $newDiscount,
                    'total_cents' => $newTotal,
                ])->save();

                $checkIn->refreshOrderCheckinCount($locked);

                $new = [
                    'refund_id' => $refund->id,
                    'refund_type' => $type,
                    'refund_amount_cents' => (int) $refund->amount_cents,
                    'new_order_status' => $newStatus,
                    'amount_paid_cents' => $newPaid,
                    'total_cents' => $newTotal,
                    'discount_cents' => $newDiscount,
                    'stripe_refund_id' => $stripeRefundId,
                    'stripe_manual_settlement' => $stripeManualSettlement,
                    'inventory_released_line_ids' => $linesReleasingInventory->pluck('id')->values()->all(),
                    'event_has_started' => $eventHasStarted,
                ];

                $audit->log(
                    (string) $event->id,
                    'order_refunded',
                    'Order',
                    (string) $locked->id,
                    $old,
                    $new,
                    $request,
                );

                $payload = [
                    'refund_id' => $refund->id,
                    'order_status' => $newStatus,
                    'refund_amount_cents' => (int) $refund->amount_cents,
                    'amount_paid_cents' => $newPaid,
                ];
                if ($stripeManualSettlement) {
                    $payload['message'] = 'Refund recorded. No Stripe payment reference was stored for this order — send any funds owed to the attendee outside Stripe (e.g. bank transfer or check).';
                }

                return $payload;
            });
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'You are not allowed to perform this refund.',
            ], 403);
        } catch (\Throwable $e) {
            if ($e instanceof HttpExceptionInterface) {
                $status = (int) $e->getStatusCode();
                $msg = $e->getMessage() !== '' ? $e->getMessage() : 'Could not refund this order right now.';

                return response()->json(['message' => $msg], $status >= 400 && $status < 600 ? $status : 422);
            }

            report($e);
            $msg = config('app.debug') ? ($e->getMessage() ?: 'Could not refund this order right now.') : 'Could not refund this order right now.';

            return response()->json(['message' => $msg], 500);
        }

        return response()->json(['ok' => true] + $result);
    }

    /**
     * @param  Collection<int, OrderLine>  $target
     * @param  Collection<int, OrderLine>  $allActiveLines
     * @return array{refund_cents: int, allocated_order_discount_cents: int}
     */
    private function monetaryRefundDetailsForLineSubset(
        Collection $target,
        Collection $allActiveLines,
        int $orderDiscountCents,
    ): array {
        $lineNetSubtotal = static function (OrderLine $l): int {
            $unit = max(0, (int) ($l->unit_price_cents ?? 0));
            $lineDisc = max(0, (int) ($l->discount_cents ?? 0));

            return max(0, $unit - min($unit, $lineDisc));
        };

        $targetNet = (int) $target->sum(fn (OrderLine $l) => $lineNetSubtotal($l));
        $allNet = (int) $allActiveLines->sum(fn (OrderLine $l) => $lineNetSubtotal($l));
        $targetFees = (int) $target->sum(fn (OrderLine $l) => max(0, (int) ($l->fee_cents ?? 0)));

        $orderDiscountClamped = min(max(0, $orderDiscountCents), max(0, $allNet));

        $allocated = 0;
        if ($allNet > 0 && $targetNet > 0 && $orderDiscountClamped > 0) {
            if ($targetNet >= $allNet) {
                $allocated = $orderDiscountClamped;
            } else {
                $allocated = (int) floor(($orderDiscountClamped * $targetNet) / $allNet);
            }
        }

        $refundCents = max(0, $targetNet - $allocated + $targetFees);

        return [
            'refund_cents' => $refundCents,
            'allocated_order_discount_cents' => $allocated,
        ];
    }

    public function updateBuyer(Event $event, Order $order, Request $request, AuditLogService $audit): JsonResponse
    {
        $this->authorizeEventEditOrderAttendees($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        return DB::transaction(function () use ($event, $order, $request, $audit, $data): JsonResponse {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if((string) $locked->event_id !== (string) $event->id, 404);

            $locked->loadMissing(['buyer']);
            $buyer = $locked->buyer;
            if (! $buyer) {
                return response()->json(['message' => 'Buyer record not found for this order.'], 422);
            }

            $old = [
                'buyer_id' => (string) $buyer->id,
                'first_name' => (string) ($buyer->first_name ?? ''),
                'last_name' => (string) ($buyer->last_name ?? ''),
                'email' => (string) ($buyer->email ?? ''),
                'phone' => $buyer->phone,
            ];

            $buyer->forceFill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ])->save();

            $new = [
                'buyer_id' => (string) $buyer->id,
                'first_name' => (string) $buyer->first_name,
                'last_name' => (string) $buyer->last_name,
                'email' => (string) $buyer->email,
                'phone' => $buyer->phone,
            ];

            $audit->log(
                (string) $event->id,
                'order_buyer_updated',
                'Order',
                (string) $locked->id,
                $old,
                $new,
                $request,
            );

            return response()->json(['ok' => true, 'message' => 'Buyer details updated.']);
        });
    }

    public function updateAttendees(Event $event, Order $order, Request $request, AuditLogService $audit): JsonResponse
    {
        $this->authorizeEventEditOrderAttendees($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'attendees' => ['required', 'array', 'min:1'],
            'attendees.*.id' => ['required', 'uuid'],
            'attendees.*.first_name' => ['required', 'string', 'max:100'],
            'attendees.*.last_name' => ['required', 'string', 'max:100'],
            'attendees.*.email' => ['nullable', 'email', 'max:191'],
            'attendees.*.phone' => ['nullable', 'string', 'max:30'],
        ]);

        /** @var array<int, array<string, mixed>> $payload */
        $payload = $data['attendees'];
        $ids = array_values(array_unique(array_map(fn ($r) => (string) ($r['id'] ?? ''), $payload)));
        $ids = array_values(array_filter($ids, fn ($v) => $v !== ''));

        return DB::transaction(function () use ($event, $order, $request, $audit, $payload, $ids): JsonResponse {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if((string) $locked->event_id !== (string) $event->id, 404);

            $rows = Attendee::query()
                ->where('order_id', $locked->id)
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            if ($rows->count() !== count($ids)) {
                return response()->json(['message' => 'One or more attendees were not found for this order.'], 422);
            }

            if ($rows->contains(fn (Attendee $a) => (string) $a->event_id !== (string) $event->id)) {
                return response()->json(['message' => 'One or more attendees do not belong to this event.'], 422);
            }

            $old = $rows->map(fn ($a) => [
                'id' => (string) $a->id,
                'first_name' => (string) ($a->first_name ?? ''),
                'last_name' => (string) ($a->last_name ?? ''),
                'email' => (string) ($a->email ?? ''),
                'phone' => $a->phone,
            ])->values()->all();

            $byId = $rows->keyBy('id');
            foreach ($payload as $row) {
                $id = (string) ($row['id'] ?? '');
                $att = $byId->get($id);
                if (! $att) {
                    continue;
                }
                $att->forceFill([
                    'first_name' => (string) ($row['first_name'] ?? ''),
                    'last_name' => (string) ($row['last_name'] ?? ''),
                    'email' => (($row['email'] ?? null) !== null && (string) $row['email'] !== '') ? (string) $row['email'] : null,
                    'phone' => (($row['phone'] ?? null) !== null && (string) $row['phone'] !== '') ? (string) $row['phone'] : null,
                ])->save();
            }

            $newRows = Attendee::query()
                ->where('order_id', $locked->id)
                ->whereIn('id', $ids)
                ->get();

            $new = $newRows->map(fn ($a) => [
                'id' => (string) $a->id,
                'first_name' => (string) ($a->first_name ?? ''),
                'last_name' => (string) ($a->last_name ?? ''),
                'email' => (string) ($a->email ?? ''),
                'phone' => $a->phone,
            ])->values()->all();

            $audit->log(
                (string) $event->id,
                'order_attendees_updated',
                'Order',
                (string) $locked->id,
                ['attendees' => $old],
                ['attendees' => $new],
                $request,
            );

            return response()->json(['ok' => true, 'message' => 'Attendee details updated.']);
        });
    }

    public function changeTicket(Event $event, Order $order, Request $request, AuditLogService $audit, SeatPlannerLayoutService $seatLayouts): JsonResponse
    {
        $this->authorizeEventChangeOrderTicket($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'from_ticket_type_id' => ['required', 'uuid'],
            'to_ticket_type_id' => ['required', 'uuid'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:500'],
            'order_line_ids' => ['sometimes', 'array', 'max:500'],
            'order_line_ids.*' => ['uuid'],
            'to_attendee_type' => ['nullable', 'string', 'in:in_person,virtual'],
            'seat_reassignments' => ['sometimes', 'array'],
            'seat_reassignments.*.order_line_id' => ['required_with:seat_reassignments', 'uuid'],
            'seat_reassignments.*.to_seat_id' => ['required_with:seat_reassignments', 'uuid'],
        ]);

        $fromId = (string) $data['from_ticket_type_id'];
        $toId = (string) $data['to_ticket_type_id'];
        $qty = max(1, (int) ($data['qty'] ?? 1));
        $toAttendeeTypeInput = isset($data['to_attendee_type']) && is_string($data['to_attendee_type'])
            ? $data['to_attendee_type']
            : null;
        /** @var list<string> $orderLineIds */
        $orderLineIds = isset($data['order_line_ids']) && is_array($data['order_line_ids'])
            ? array_values(array_unique(array_filter(array_map(static fn ($v) => is_string($v) || is_numeric($v) ? (string) $v : '', $data['order_line_ids']))))
            : [];

        /** @var array<int, array<string, mixed>> $seatReassignments */
        $seatReassignments = isset($data['seat_reassignments']) && is_array($data['seat_reassignments'])
            ? array_values($data['seat_reassignments'])
            : [];

        $sameTypeReseat = $fromId === $toId;
        if ($sameTypeReseat && $seatReassignments === []) {
            return response()->json([
                'message' => 'Choose new seats on the map, or pick a different ticket type.',
                'errors' => ['to_ticket_type_id' => ['Choose new seats on the map, or pick a different ticket type.']],
            ], 422);
        }

        try {
            return DB::transaction(function () use ($event, $order, $request, $audit, $fromId, $toId, $qty, $seatReassignments, $seatLayouts, $orderLineIds, $toAttendeeTypeInput, $sameTypeReseat): JsonResponse {
                /** @var Order $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                abort_if((string) $locked->event_id !== (string) $event->id, 404);

                $from = TicketType::query()
                    ->forEvent((string) $event->id)
                    ->whereKey($fromId)
                    ->lockForUpdate()
                    ->first();
                $to = TicketType::query()
                    ->forEvent((string) $event->id)
                    ->whereKey($toId)
                    ->lockForUpdate()
                    ->first();

                if (! $from || ! $to) {
                    return response()->json(['message' => 'Invalid ticket type.'], 422);
                }

                $eventFormat = (string) ($event->event_format ?? 'in_person');
                if ($eventFormat === '') {
                    $eventFormat = 'in_person';
                }

                if ($eventFormat === 'virtual' && $to->seat_enabled) {
                    return response()->json([
                        'message' => 'Virtual events do not support seated ticket types.',
                        'errors' => ['to_ticket_type_id' => ['Virtual events do not support seated ticket types.']],
                    ], 422);
                }

                if ($eventFormat === 'virtual' && $seatReassignments !== []) {
                    return response()->json([
                        'message' => 'Seat changes are not used for virtual events.',
                        'errors' => ['seat_reassignments' => ['Seat changes are not used for virtual events.']],
                    ], 422);
                }

                if ($eventFormat === 'hybrid' && ! $to->seat_enabled && ! in_array($toAttendeeTypeInput, ['in_person', 'virtual'], true)) {
                    return response()->json([
                        'message' => 'For hybrid events, choose whether the new general-admission ticket is in person or online.',
                        'errors' => ['to_attendee_type' => ['Choose in person or online for the new ticket type.']],
                    ], 422);
                }

                $resolvedLineAttendeeType = match (true) {
                    $eventFormat === 'virtual' => 'virtual',
                    (bool) $to->seat_enabled => 'in_person',
                    $eventFormat === 'hybrid' => (string) $toAttendeeTypeInput,
                    default => 'in_person',
                };

                $candidateLines = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->where('ticket_type_id', $from->id)
                    ->lockForUpdate()
                    ->orderBy('created_at')
                    ->get(['id', 'seat_id', 'checked_in_at', 'ticket_type_id', 'unit_price_cents', 'fee_cents', 'discount_cents', 'ticket_name_snapshot', 'attendee_id', 'attendee_type']);

                if ($orderLineIds !== []) {
                    $targetLines = $candidateLines->filter(fn ($l) => in_array((string) $l->id, $orderLineIds, true))->values();
                    if ($targetLines->count() !== count($orderLineIds)) {
                        return response()->json(['message' => 'One or more lines were not found or do not match the selected ticket type.'], 422);
                    }
                } else {
                    $targetLines = $candidateLines->take($qty)->values();
                }

                if ($targetLines->isEmpty()) {
                    return response()->json(['message' => 'No matching line items found to change.'], 422);
                }

                if ($targetLines->contains(fn ($l) => $l->checked_in_at !== null)) {
                    return response()->json(['message' => 'Cannot change ticket type for checked-in registrations.'], 422);
                }

                if ($sameTypeReseat && ! $from->seat_enabled) {
                    return response()->json(['message' => 'Seat reassignment applies only to assigned-seating ticket types.'], 422);
                }

                $releaseVenueSeatForOrder = static function (Order $order, string $seatId): void {
                    VenueSeat::query()
                        ->whereKey($seatId)
                        ->where(function ($q) use ($order) {
                            $q->whereNull('held_by_order_id')
                                ->orWhere('held_by_order_id', $order->id);
                        })
                        ->whereIn('status', ['sold', 'held_online', 'held_offline'])
                        ->update([
                            'status' => 'available',
                            'held_until' => null,
                            'held_by_order_id' => null,
                        ]);
                };

                $byLine = [];
                $toSeatIds = [];
                foreach ($seatReassignments as $r) {
                    $lid = (string) ($r['order_line_id'] ?? '');
                    $sid = (string) ($r['to_seat_id'] ?? '');
                    if ($lid === '' || $sid === '') {
                        continue;
                    }
                    $byLine[$lid] = $sid;
                    $toSeatIds[] = $sid;
                }

                if ($to->seat_enabled) {
                    $lineIdStrs = $targetLines->pluck('id')->map(fn ($id) => (string) $id)->all();
                    foreach ($lineIdStrs as $lid) {
                        if (! isset($byLine[$lid])) {
                            return response()->json([
                                'message' => 'Select a new available seat mapped to the target ticket type for each line item.',
                                'errors' => ['seat_reassignments' => ['Each line needs a new seat on the published map for this ticket type.']],
                            ], 422);
                        }
                    }

                    if (count($toSeatIds) !== count(array_unique($toSeatIds))) {
                        return response()->json([
                            'message' => 'Each reassignment must use a different target seat.',
                            'errors' => ['seat_reassignments' => ['Each reassignment must use a different target seat.']],
                        ], 422);
                    }

                    $targetSeatStatus = in_array($locked->status, ['paid', 'free'], true)
                        ? 'sold'
                        : ($locked->status === 'pending_payment' ? 'held_offline' : 'available');

                    foreach ($targetLines as $line) {
                        if ($line->seat_id) {
                            $releaseVenueSeatForOrder($locked, (string) $line->seat_id);
                        }
                    }

                    foreach ($targetLines as $idx => $line) {
                        $lid = (string) $line->id;
                        $toSeatId = (string) $byLine[$lid];
                        $newSeat = VenueSeat::query()->whereKey($toSeatId)->with('layout')->lockForUpdate()->first();
                        if (! $newSeat) {
                            return response()->json([
                                'message' => 'Seat not found.',
                                'errors' => ['seat_reassignments.'.$idx.'.to_seat_id' => ['Seat not found.']],
                            ], 422);
                        }

                        if (! VenueSeat::query()->whereKey($newSeat->id)->where('ticket_type_id', $to->id)->exists()) {
                            return response()->json([
                                'message' => 'Selected seat is not mapped to the target ticket type.',
                                'errors' => ['seat_reassignments.'.$idx.'.to_seat_id' => ['Selected seat is not mapped to the target ticket type.']],
                            ], 422);
                        }

                        if ($newSeat->status !== 'available') {
                            return response()->json([
                                'message' => 'Selected seat is no longer available.',
                                'errors' => ['seat_reassignments.'.$idx.'.to_seat_id' => ['Selected seat is no longer available.']],
                            ], 422);
                        }

                        $heldUntil = in_array($targetSeatStatus, ['held_online', 'held_offline'], true) ? $locked->expires_at : null;
                        $heldByOrderId = in_array($targetSeatStatus, ['held_online', 'held_offline'], true) ? $locked->id : null;
                        if ($targetSeatStatus === 'sold') {
                            $heldUntil = null;
                            $heldByOrderId = null;
                        }

                        VenueSeat::query()
                            ->whereKey($newSeat->id)
                            ->update([
                                'status' => $targetSeatStatus,
                                'held_until' => $heldUntil,
                                'held_by_order_id' => $heldByOrderId,
                            ]);

                        $newTitles = $seatLayouts->buyerDisplayLabelsForSeats([$newSeat]);
                        $newTitle = $newTitles[(string) $newSeat->id] ?? null;
                        OrderLine::query()
                            ->whereKey($line->id)
                            ->update([
                                'seat_id' => $newSeat->id,
                                'seat_title_snapshot' => $newTitle,
                                'attendee_type' => $resolvedLineAttendeeType,
                            ]);

                        if ($line->attendee_id) {
                            Attendee::query()
                                ->whereKey($line->attendee_id)
                                ->where('event_id', $event->id)
                                ->update([
                                    'seat_id' => $newSeat->id,
                                    'attendee_type' => $resolvedLineAttendeeType,
                                ]);
                        }
                    }
                } else {
                    if ($seatReassignments !== []) {
                        return response()->json([
                            'message' => 'Seat selections are not used when changing to a general-admission ticket type.',
                            'errors' => ['seat_reassignments' => ['Remove seat selections for general-admission ticket types.']],
                        ], 422);
                    }

                    foreach ($targetLines as $line) {
                        if ($line->seat_id) {
                            $releaseVenueSeatForOrder($locked, (string) $line->seat_id);
                        }
                    }

                    OrderLine::query()
                        ->whereIn('id', $targetLines->pluck('id')->all())
                        ->update([
                            'seat_id' => null,
                            'seat_title_snapshot' => null,
                            'attendee_type' => $resolvedLineAttendeeType,
                        ]);

                    foreach ($targetLines as $line) {
                        if ($line->attendee_id) {
                            Attendee::query()
                                ->whereKey($line->attendee_id)
                                ->where('event_id', $event->id)
                                ->update([
                                    'seat_id' => null,
                                    'attendee_type' => $resolvedLineAttendeeType,
                                ]);
                        }
                    }
                }

                $attendeeIds = $targetLines->pluck('attendee_id')->filter()->unique()->values();
                foreach ($attendeeIds as $aid) {
                    $aidStr = is_string($aid) || is_int($aid) ? (string) $aid : '';
                    if ($aidStr === '') {
                        continue;
                    }
                    $att = Attendee::query()
                        ->whereKey($aidStr)
                        ->where('event_id', $event->id)
                        ->first(['id', 'registration_status', 'virtual_link']);
                    if (! $att) {
                        continue;
                    }
                    $patch = [];
                    if ($resolvedLineAttendeeType === 'in_person') {
                        $patch['virtual_link'] = null;
                        if ((string) ($att->registration_status ?? '') === 'pending_link') {
                            $patch['registration_status'] = 'registered';
                        }
                    } else {
                        $hasLink = trim((string) ($att->virtual_link ?? '')) !== '';
                        $reg = (string) ($att->registration_status ?? '');
                        if (! $hasLink) {
                            if (! in_array($reg, ['cancelled', 'refunded', 'pending_approval'], true)) {
                                $patch['registration_status'] = 'pending_link';
                            }
                        } elseif ($reg === 'pending_link') {
                            $patch['registration_status'] = 'registered';
                        }
                    }
                    if ($patch !== []) {
                        Attendee::query()
                            ->whereKey($aidStr)
                            ->where('event_id', $event->id)
                            ->update($patch);
                    }
                }

                $oldTotals = [
                    'subtotal_cents' => (int) ($locked->subtotal_cents ?? 0),
                    'discount_cents' => (int) ($locked->discount_cents ?? 0),
                    'fee_cents' => (int) ($locked->fee_cents ?? 0),
                    'total_cents' => (int) ($locked->total_cents ?? 0),
                    'amount_paid_cents' => (int) ($locked->amount_paid_cents ?? 0),
                ];

                $lineIds = $targetLines->pluck('id')->all();

                $newUnit = (int) ($to->price_cents ?? 0);
                $newFee = 0;
                $percent = (float) ($to->fee_percent ?? 0);
                if ($percent > 0 && (($to->fee_type ?? 'absorb') === 'pass_through')) {
                    $newFee = (int) round(($newUnit * $percent) / 100);
                }

                OrderLine::query()
                    ->whereIn('id', $lineIds)
                    ->update([
                        'ticket_type_id' => $to->id,
                        'ticket_name_snapshot' => $to->name,
                        'unit_price_cents' => $newUnit,
                        'fee_cents' => $newFee,
                    ]);

                // Inventory counters: keep ticket-type aggregates consistent.
                // - Paid/free orders should move quantity_sold between types.
                // - Draft/pending_payment orders should move quantity_held between types.
                $movedQty = (int) count($lineIds);
                if ($movedQty > 0 && (string) $from->id !== (string) $to->id) {
                    if (in_array((string) $locked->status, ['paid', 'free'], true)) {
                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey((string) $from->id)
                            ->update([
                                // MySQL UNSIGNED underflow protection.
                                'quantity_sold' => DB::raw('CASE WHEN quantity_sold >= '.$movedQty.' THEN quantity_sold - '.$movedQty.' ELSE 0 END'),
                            ]);
                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey((string) $to->id)
                            ->increment('quantity_sold', $movedQty);
                    } elseif (in_array((string) $locked->status, ['draft', 'pending_payment'], true)) {
                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey((string) $from->id)
                            ->update([
                                // MySQL UNSIGNED underflow protection.
                                'quantity_held' => DB::raw('CASE WHEN quantity_held >= '.$movedQty.' THEN quantity_held - '.$movedQty.' ELSE 0 END'),
                            ]);
                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey((string) $to->id)
                            ->increment('quantity_held', $movedQty);
                    }
                }

                // Recalculate order totals from active lines (preserve existing discount_cents but clamp).
                $active = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->get(['unit_price_cents', 'fee_cents']);

                $subtotal = (int) $active->sum(fn ($l) => (int) ($l->unit_price_cents ?? 0));
                $fee = (int) $active->sum(fn ($l) => (int) ($l->fee_cents ?? 0));
                $discount = min(max(0, (int) ($locked->discount_cents ?? 0)), $subtotal);
                $total = max(0, ($subtotal - $discount) + $fee);

                $locked->forceFill([
                    'subtotal_cents' => $subtotal,
                    'fee_cents' => $fee,
                    'discount_cents' => $discount,
                    'total_cents' => $total,
                ])->save();

                $newTotals = [
                    'subtotal_cents' => (int) $locked->subtotal_cents,
                    'discount_cents' => (int) $locked->discount_cents,
                    'fee_cents' => (int) $locked->fee_cents,
                    'total_cents' => (int) $locked->total_cents,
                    'amount_paid_cents' => (int) ($locked->amount_paid_cents ?? 0),
                ];

                $deltaCents = (int) $newTotals['total_cents'] - (int) $oldTotals['total_cents'];
                $paidCents = (int) $newTotals['amount_paid_cents'];
                $dueCents = max(0, (int) $newTotals['total_cents'] - $paidCents);
                $overpaidCents = max(0, $paidCents - (int) $newTotals['total_cents']);

                // If a previously-paid order is changed to a higher-priced ticket, treat it as balance due.
                // This ensures operational screens + check-in rules treat the order as unpaid until collected.
                if ($dueCents > 0 && in_array((string) ($locked->status ?? ''), ['paid', 'free'], true)) {
                    $locked->forceFill([
                        'status' => 'pending_payment',
                        'expires_at' => $locked->expires_at ?? now()->addHours(48),
                    ])->save();
                }

                $fmt = static fn (int $c) => '$'.number_format($c / 100, 2);
                $msg = $sameTypeReseat ? 'Seats updated. ' : 'Ticket types updated. ';
                if ($deltaCents > 0) {
                    $msg .= 'New total is higher by '.$fmt($deltaCents).'. ';
                    $msg .= $dueCents > 0 ? ('Balance due: '.$fmt($dueCents).'.') : 'No balance due.';
                } elseif ($deltaCents < 0) {
                    $msg .= 'New total is lower by '.$fmt(abs($deltaCents)).'. ';
                    if ($overpaidCents > 0) {
                        $msg .= 'Order is overpaid by '.$fmt($overpaidCents).'; issue refund/credit manually.';
                    } else {
                        $msg .= $dueCents > 0 ? ('Balance due: '.$fmt($dueCents).'.') : 'No balance due.';
                    }
                } else {
                    $msg .= $dueCents > 0 ? ('Balance due: '.$fmt($dueCents).'.') : 'No balance due.';
                }

                $audit->log(
                    (string) $event->id,
                    'order_ticket_changed',
                    'Order',
                    (string) $locked->id,
                    [
                        'from_ticket_type_id' => (string) $from->id,
                        'to_ticket_type_id' => (string) $to->id,
                        'qty' => (int) $targetLines->count(),
                        'line_ids' => $lineIds,
                        'totals' => $oldTotals,
                    ],
                    [
                        'from_ticket_type_id' => (string) $from->id,
                        'to_ticket_type_id' => (string) $to->id,
                        'qty' => (int) $targetLines->count(),
                        'line_ids' => $lineIds,
                        'totals' => $newTotals,
                    ],
                    $request,
                );

                return response()->json([
                    'ok' => true,
                    'message' => $msg,
                    'totals' => $newTotals,
                    'delta_cents' => $deltaCents,
                    'balance_due_cents' => $dueCents,
                    'overpaid_cents' => $overpaidCents,
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not change ticket type right now.'], 422);
        }
    }

    public function reassignSeat(Event $event, Order $order, Request $request, AuditLogService $audit, SeatPlannerLayoutService $seatLayouts): JsonResponse
    {
        $this->authorizeEventReassignOrderSeat($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        if ((string) ($event->event_format ?? 'in_person') === 'virtual') {
            return response()->json([
                'message' => 'Virtual events do not have seats to reassign.',
                'errors' => ['reassignments' => ['Virtual events do not have seats to reassign.']],
            ], 422);
        }

        $data = $request->validate([
            // Bulk mode
            'reassignments' => ['sometimes', 'array', 'min:1'],
            'reassignments.*.order_line_id' => ['required_with:reassignments', 'uuid'],
            'reassignments.*.to_seat_id' => ['required_with:reassignments', 'uuid'],

            // Backward-compatible single mode
            'order_line_id' => ['sometimes', 'uuid'],
            'to_seat_id' => ['sometimes', 'uuid'],
        ]);

        $reassignments = [];
        if (isset($data['reassignments']) && is_array($data['reassignments'])) {
            $reassignments = array_values($data['reassignments']);
        } elseif (! empty($data['order_line_id'] ?? null) && ! empty($data['to_seat_id'] ?? null)) {
            $reassignments = [[
                'order_line_id' => (string) $data['order_line_id'],
                'to_seat_id' => (string) $data['to_seat_id'],
            ]];
        }

        if (empty($reassignments)) {
            return response()->json([
                'message' => 'Select at least one seat reassignment.',
                'errors' => ['reassignments' => ['Select at least one seat reassignment.']],
            ], 422);
        }

        try {
            return DB::transaction(function () use ($event, $order, $request, $audit, $reassignments, $seatLayouts): JsonResponse {
                /** @var Order $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                abort_if((string) $locked->event_id !== (string) $event->id, 404);

                // Prevent assigning the same seat twice in one submission.
                $toSeatIds = array_values(array_filter(array_map(fn ($r) => (string) ($r['to_seat_id'] ?? ''), $reassignments)));
                if (count($toSeatIds) !== count(array_unique($toSeatIds))) {
                    return response()->json([
                        'message' => 'Each reassignment must use a different target seat.',
                        'errors' => ['reassignments' => ['Each reassignment must use a different target seat.']],
                    ], 422);
                }

                // Online draft checkout no longer uses held_online; seat rows stay available until payment.
                $targetSeatStatus = in_array($locked->status, ['paid', 'free'], true)
                    ? 'sold'
                    : ($locked->status === 'pending_payment' ? 'held_offline' : 'available');

                $auditOld = [];
                $auditNew = [];

                foreach ($reassignments as $i => $r) {
                    $lineId = (string) ($r['order_line_id'] ?? '');
                    $toSeatId = (string) ($r['to_seat_id'] ?? '');
                    if ($lineId === '' || $toSeatId === '') {
                        continue;
                    }

                    /** @var OrderLine $line */
                    $line = OrderLine::query()
                        ->whereKey($lineId)
                        ->where('order_id', $locked->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($line->status !== 'active') {
                        return response()->json([
                            'message' => 'Only active line items can be reassigned.',
                            'errors' => ['reassignments.'.$i.'.order_line_id' => ['Only active line items can be reassigned.']],
                        ], 422);
                    }

                    if ($line->checked_in_at !== null) {
                        return response()->json([
                            'message' => 'Cannot reassign seat for a checked-in registration.',
                            'errors' => ['reassignments.'.$i.'.order_line_id' => ['Cannot reassign seat for a checked-in registration.']],
                        ], 422);
                    }

                    if (! $line->seat_id) {
                        return response()->json([
                            'message' => 'This line has no seat to reassign.',
                            'errors' => ['reassignments.'.$i.'.order_line_id' => ['This line has no seat to reassign.']],
                        ], 422);
                    }

                    // Lock both seats.
                    $oldSeat = VenueSeat::query()->whereKey($line->seat_id)->lockForUpdate()->first();
                    $newSeat = VenueSeat::query()->whereKey($toSeatId)->with('layout')->lockForUpdate()->first();

                    if (! $oldSeat || ! $newSeat) {
                        return response()->json([
                            'message' => 'Seat not found.',
                            'errors' => ['reassignments.'.$i.'.to_seat_id' => ['Seat not found.']],
                        ], 422);
                    }

                    // Ensure new seat maps to the line's ticket type.
                    $mapped = VenueSeat::query()
                        ->whereKey($newSeat->id)
                        ->where('ticket_type_id', $line->ticket_type_id)
                        ->exists();

                    if (! $mapped) {
                        return response()->json([
                            'message' => 'Selected seat is not valid for this ticket type.',
                            'errors' => ['reassignments.'.$i.'.to_seat_id' => ['Selected seat is not valid for this ticket type.']],
                        ], 422);
                    }

                    if ($newSeat->status !== 'available') {
                        return response()->json([
                            'message' => 'Selected seat is no longer available.',
                            'errors' => ['reassignments.'.$i.'.to_seat_id' => ['Selected seat is no longer available.']],
                        ], 422);
                    }

                    // Release old seat safely.
                    VenueSeat::query()
                        ->whereKey($oldSeat->id)
                        ->where(function ($q) use ($locked) {
                            $q->whereNull('held_by_order_id')
                                ->orWhere('held_by_order_id', $locked->id);
                        })
                        ->whereIn('status', ['sold', 'held_online', 'held_offline'])
                        ->update([
                            'status' => 'available',
                            'held_until' => null,
                            'held_by_order_id' => null,
                        ]);

                    // Take new seat.
                    $heldUntil = in_array($targetSeatStatus, ['held_online', 'held_offline'], true) ? $locked->expires_at : null;
                    $heldByOrderId = in_array($targetSeatStatus, ['held_online', 'held_offline'], true) ? $locked->id : null;
                    if ($targetSeatStatus === 'sold') {
                        $heldUntil = null;
                        $heldByOrderId = null;
                    }

                    VenueSeat::query()
                        ->whereKey($newSeat->id)
                        ->update([
                            'status' => $targetSeatStatus,
                            'held_until' => $heldUntil,
                            'held_by_order_id' => $heldByOrderId,
                        ]);

                    $old = [
                        'order_line_id' => (string) $line->id,
                        'from_seat_id' => (string) $oldSeat->id,
                        'to_seat_id' => (string) $newSeat->id,
                    ];
                    $new = $old;

                    $newTitles = $seatLayouts->buyerDisplayLabelsForSeats([$newSeat]);
                    $newTitle = $newTitles[(string) $newSeat->id] ?? null;
                    $line->forceFill([
                        'seat_id' => $newSeat->id,
                        'seat_title_snapshot' => $newTitle,
                    ])->save();

                    if ($line->attendee_id) {
                        Attendee::query()
                            ->whereKey($line->attendee_id)
                            ->where('event_id', $event->id)
                            ->update(['seat_id' => $newSeat->id]);
                    }

                    $auditOld[] = $old;
                    $auditNew[] = $new;
                }

                $audit->log(
                    (string) $event->id,
                    'order_seat_reassigned',
                    'Order',
                    (string) $locked->id,
                    ['reassignments' => $auditOld],
                    ['reassignments' => $auditNew],
                    $request,
                );

                return response()->json(['ok' => true, 'message' => 'Seats updated.']);
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not reassign seat right now.'], 422);
        }
    }

    public function applyPaymentAdjustment(Event $event, Order $order, Request $request, AuditLogService $audit, CheckoutConfirmationMailService $checkoutMails): JsonResponse
    {
        $this->authorizeEventApplyOrderPaymentAdjustment($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'amount_paid_cents' => ['required', 'integer', 'min:0'],
        ]);

        // Client sends the amount being recorded (remaining balance) in cents.
        $payNowCents = (int) $data['amount_paid_cents'];

        try {
            $sendPaidConfirmationEmails = false;

            $response = DB::transaction(function () use ($event, $order, $request, $audit, $payNowCents, &$sendPaidConfirmationEmails): JsonResponse {
                /** @var Order $locked */
                $locked = Order::query()
                    ->whereKey($order->id)
                    ->where('event_id', $event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($locked->status, ['cancelled', 'expired', 'refunded'], true)) {
                    return response()->json(['message' => 'Cannot adjust payment for this order status.'], 422);
                }

                $old = [
                    'status' => $locked->status,
                    'amount_paid_cents' => (int) ($locked->amount_paid_cents ?? 0),
                    'total_cents' => (int) ($locked->total_cents ?? 0),
                ];

                $total = (int) ($locked->total_cents ?? 0);
                $alreadyPaid = (int) ($locked->amount_paid_cents ?? 0);
                $due = max(0, $total - $alreadyPaid);

                if ($due < 1) {
                    return response()->json(['message' => 'No balance is due on this order.'], 422);
                }

                if ($payNowCents !== $due) {
                    return response()->json([
                        'message' => 'The payment must exactly cover the remaining balance ($'.number_format($due / 100, 2).').',
                        'errors' => [
                            'amount_paid_cents' => ['Enter the exact amount due in dollars (remaining balance).'],
                        ],
                    ], 422);
                }

                $newPaid = $alreadyPaid + $payNowCents;
                $locked->forceFill(['amount_paid_cents' => $newPaid])->save();

                // Auto-finalize as paid when fully paid.
                if ($total > 0 && $newPaid >= $total && ! in_array($locked->status, ['paid', 'free'], true)) {
                    $lines = OrderLine::query()
                        ->where('order_id', $locked->id)
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->get(['ticket_type_id', 'seat_id']);

                    $seatIds = $lines->pluck('seat_id')->filter()->values()->all();
                    if (! empty($seatIds)) {
                        VenueSeat::query()
                            ->whereIn('id', $seatIds)
                            ->whereIn('status', ['held_offline', 'held_online'])
                            ->update(['status' => 'sold', 'held_until' => null, 'held_by_order_id' => null]);
                    }

                    $counts = $lines->groupBy('ticket_type_id')->map(fn ($g) => $g->count());
                    foreach ($counts as $ttId => $qty) {
                        $ttId = (string) $ttId;
                        $qty = (int) $qty;
                        if ($ttId === '' || $qty < 1) {
                            continue;
                        }

                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey($ttId)
                            ->increment('quantity_sold', $qty);

                        TicketType::query()
                            ->forEvent((string) $event->id)
                            ->whereKey($ttId)
                            ->update([
                                'quantity_held' => DB::raw('GREATEST(0, quantity_held - '.(int) $qty.')'),
                            ]);
                    }

                    $locked->forceFill([
                        'status' => 'paid',
                        'payment_method' => $locked->payment_method ?? 'cash',
                        'expires_at' => null,
                    ])->save();

                    $sendPaidConfirmationEmails = true;

                    // Discount usage tracking: count once when transitioning to paid.
                    if ($locked->discount_code_id) {
                        DiscountCode::query()
                            ->whereKey($locked->discount_code_id)
                            ->where('event_id', $event->id)
                            ->lockForUpdate()
                            ->increment('times_used');
                    }
                }

                $audit->log(
                    (string) $event->id,
                    'order_payment_adjusted',
                    'Order',
                    (string) $locked->id,
                    $old,
                    [
                        'status' => $locked->status,
                        'amount_paid_cents' => (int) $locked->amount_paid_cents,
                        'total_cents' => (int) $locked->total_cents,
                    ],
                    $request,
                );

                $msg = $locked->status === 'paid'
                    ? 'Payment recorded. Order is now marked paid.'
                    : 'Payment amount saved.';

                return response()->json([
                    'ok' => true,
                    'message' => $msg,
                    'status' => $locked->status,
                    'amount_paid_cents' => (int) $locked->amount_paid_cents,
                ]);
            });

            if ($sendPaidConfirmationEmails) {
                $fresh = Order::query()
                    ->whereKey($order->id)
                    ->with(['buyer', 'event', 'lines.ticketType', 'lines.seat'])
                    ->first();
                if ($fresh) {
                    $checkoutMails->sendCheckoutEmails($fresh);
                }
            }

            return $response;
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not apply payment adjustment right now.'], 422);
        }
    }

    public function extendOfflineHold(Event $event, Order $order, Request $request, AuditLogService $audit): JsonResponse
    {
        $this->authorizeEventExtendOfflineOrderHold($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'extend_hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        $extendHours = (int) $data['extend_hours'];

        try {
            return DB::transaction(function () use ($event, $order, $request, $audit, $extendHours): JsonResponse {
                /** @var Order $locked */
                $locked = Order::query()
                    ->whereKey($order->id)
                    ->where('event_id', $event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'pending_payment' || ! in_array((string) $locked->payment_method, ['cash', 'check'], true)) {
                    return response()->json(['message' => 'Only pending cash/check orders can be extended.'], 422);
                }

                $old = [
                    'expires_at' => $locked->expires_at?->toIso8601String(),
                ];

                $base = $locked->expires_at ?? now();
                $locked->expires_at = $base->copy()->addHours($extendHours);
                $locked->save();

                $seatIds = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->whereNotNull('seat_id')
                    ->pluck('seat_id')
                    ->unique()
                    ->values()
                    ->all();

                if (! empty($seatIds)) {
                    VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->where('status', 'held_offline')
                        ->update([
                            'held_until' => $locked->expires_at,
                        ]);
                }

                $audit->log(
                    (string) $event->id,
                    'order_hold_extended',
                    'Order',
                    (string) $locked->id,
                    $old,
                    ['expires_at' => $locked->expires_at?->toIso8601String(), 'extend_hours' => $extendHours],
                    $request,
                );

                return response()->json([
                    'ok' => true,
                    'message' => 'Hold extended.',
                    'expires_at' => $locked->expires_at?->toIso8601String(),
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not extend this hold right now.'], 422);
        }
    }
}
