@extends('layouts.organizer')

@section('title', 'Orders')
@section('page_title', 'Orders')
@section('page_subtitle', '')

@php
    use App\Enums\OrganizerPermission;
    $op = $organizerPerm ?? null;
    $permOrdersExport = $op?->allows(OrganizerPermission::ORDERS_EXPORT) ?? false;
    $permSettingsPayment = $op?->allows(OrganizerPermission::SETTINGS_PAYMENT) ?? false;
    $canOpenPaymentSettings = $permSettingsPayment
        || (auth()->user() instanceof \App\Models\User && auth()->user()->can('configure', $event));
    $permOrdersMarkPaid = $op?->allows(OrganizerPermission::ORDERS_MARK_PAID) ?? false;
    $permOrdersCancel = $op?->allows(OrganizerPermission::ORDERS_CANCEL) ?? false;
    $permOrdersRefund = $op?->allows(OrganizerPermission::ORDERS_REFUND) ?? false;
    $permAttendeesEdit = $op?->allows(OrganizerPermission::ATTENDEES_EDIT) ?? false;
    $permAttendeesChangeTicket = $op?->allows(OrganizerPermission::ATTENDEES_CHANGE_TICKET) ?? false;
    $permAttendeesReassignSeat = $op?->allows(OrganizerPermission::ATTENDEES_REASSIGN_SEAT) ?? false;
    $permAttendeesSendPaymentLink = $op?->allows(OrganizerPermission::ATTENDEES_SEND_PAYMENT_LINK) ?? false;
    $canResendOrderConfirmation = auth()->user()?->can('resendOrderConfirmation', $event) ?? false;
@endphp

@section('page_actions_before_back')
    @if ($canOpenPaymentSettings)
    <a href="{{ route('organizer.events.settings.payment', ['event' => $event->id]) }}" class="btn-secondary">Settings</a>
    @endif
    @if ($permOrdersExport)
    <a href="{{ route('organizer.events.orders.export', ['event' => $event->id]) }}" class="btn-secondary">Download</a>
    @endif
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="reg-card">
                {{-- Literal class names for Tailwind content scan (row badges use dynamic modifiers). --}}
                <span class="sr-only reg-statusBadge--paid reg-statusBadge--free reg-statusBadge--pending_payment reg-statusBadge--draft reg-statusBadge--expired reg-statusBadge--cancelled reg-statusBadge--refunded reg-statusBadge--partially_refunded reg-statusBadge--default reg-orderTypeBadge--online reg-orderTypeBadge--manual reg-orderTypeBadge--default" aria-hidden="true"></span>
                @php
                    $activeStatus = $filters['status'] ?? 'paid';
                    $statusTabs = [
                        'paid' => 'Paid',
                        'draft' => 'Drafts',
                        'expired' => 'Expired',
                        'all' => 'All',
                    ];
                @endphp
                <div class="att-orders-heading">{{ isset($orders) ? $orders->total() : 0 }} {{ (isset($orders) ? $orders->total() : 0) === 1 ? 'Order' : 'Orders' }}</div>
                <div class="att-ordersTabs" role="tablist" aria-label="Order status filters">
                    @foreach ($statusTabs as $key => $label)
                        @php
                            $tabQuery = ['event' => $event->id, 'status' => $key];
                            if (($filters['q'] ?? '') !== '') {
                                $tabQuery['q'] = (string) ($filters['q'] ?? '');
                            }
                            $isActiveTab = $activeStatus === $key;
                        @endphp
                        <a
                            href="{{ route('organizer.events.attendees.orders', $tabQuery) }}"
                            class="att-ordersTab {{ $isActiveTab ? 'att-ordersTab--active' : '' }}"
                            role="tab"
                            aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        >
                            <span class="att-ordersTab-label">{{ $label }}</span>
                            <span class="att-ordersTab-count">{{ (int) (($statusCounts[$key] ?? 0)) }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="reg-toolbar att-toolbar-top">
                    <form method="GET" action="{{ route('organizer.events.attendees.orders', ['event' => $event->id]) }}" class="reg-search">
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input
                            class="reg-searchInput"
                            type="text"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            placeholder="Search by buyer, order #, or QR code"
                        />
                    </form>
                    <div></div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th class="att-order-th-toggle" scope="col"><span class="sr-only">Expand</span></th>
                                <th>Buyer Name</th>
                                <th>Buyer Email</th>
                                <th>Date</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Payment Status</th>
                                <th>Order ID</th>
                                <th>Due</th>
                                <th>Discount Code</th>
                                <th>Order Type</th>
                                <th class="reg-th-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (!isset($orders) || $orders->count() === 0)
                                <tr>
                                    <td colspan="12" class="att-table-empty">No orders found for this filter.</td>
                                </tr>
                            @else
                                @foreach ($orders as $o)
                                    @php
                                        $buyerName = trim(($o->buyer?->first_name ?? '') . ' ' . ($o->buyer?->last_name ?? '')) ?: '—';
                                        $buyerEmail = $o->buyer?->email ?? '—';
                                        $qty = (int) ($o->qty ?? 0);
                                        $total = '$' . number_format(((int) ($o->total_cents ?? 0)) / 100, 2);
                                        $dueCents = max(0, (int) ($o->total_cents ?? 0) - (int) ($o->amount_paid_cents ?? 0));
                                        $due = $dueCents === 0 ? '—' : ('$' . number_format($dueCents / 100, 2));
                                        $discount = $o->discount_code_id && isset($discountsById) ? ($discountsById[$o->discount_code_id]->code ?? '—') : '—';
                                        $canCancel = !in_array($o->status, ['paid', 'free', 'cancelled', 'refunded', 'partially_refunded'], true);
                                        $canRefund = in_array($o->status, ['paid', 'free', 'partially_refunded'], true);
                                        $canModifyOrder = !in_array($o->status, ['cancelled', 'expired', 'refunded'], true);
                                        $activeLines = $o->lines->where('status', 'active');
                                        $orderHasActiveCheckin = $activeLines->contains(fn ($line) => $line->checked_in_at !== null);
                                        $seatedActiveLines = $activeLines->filter(fn ($line) => filled($line->seat_id))->values();
                                        $seatLinesAlreadySold = $seatedActiveLines->isNotEmpty()
                                            && $seatedActiveLines->every(fn ($line) => ($line->seat?->status ?? '') === 'sold');
                                        $effectiveStatus = (string) ($o->status ?? '');
                                        if ($dueCents > 0 && in_array($effectiveStatus, ['paid', 'free'], true)) {
                                            $effectiveStatus = 'pending_payment';
                                        }

                                        $showApplyPayment = ($effectiveStatus === 'pending_payment')
                                            && $dueCents > 0
                                            && ! $seatLinesAlreadySold;
                                        $showSendPaymentLink = ($effectiveStatus === 'pending_payment') && $dueCents > 0;
                                        $showMarkPaid = ($effectiveStatus === 'pending_payment')
                                            && $dueCents > 0
                                            && in_array((string) ($o->payment_method ?? ''), ['cash', 'check'], true);
                                        $showExtendHold = ($effectiveStatus === 'pending_payment')
                                            && in_array((string) ($o->payment_method ?? ''), ['cash', 'check'], true)
                                            && ! empty($o->expires_at);
                                        $orderStatusBadgeKeys = ['paid', 'free', 'pending_payment', 'draft', 'expired', 'cancelled', 'refunded', 'partially_refunded'];
                                        $statusBadgeMod = in_array((string) $o->status, $orderStatusBadgeKeys, true)
                                            ? (string) $o->status
                                            : 'default';
                                        $statusLabel = \Illuminate\Support\Str::headline((string) $o->status) ?: '—';
                                        if ($dueCents > 0 && in_array((string) $o->status, ['paid', 'free'], true)) {
                                            $statusBadgeMod = 'pending_payment';
                                            $statusLabel = 'Balance due';
                                        }
                                        $orderTypeBadgeKeys = ['online', 'manual'];
                                        $orderTypeBadgeMod = in_array((string) ($o->order_type ?? ''), $orderTypeBadgeKeys, true)
                                            ? (string) $o->order_type
                                            : 'default';
                                        $holderLines = $activeLines->sortBy(fn ($line) => $line->created_at?->timestamp ?? 0)->values();
                                    @endphp
                                    <tr class="att-order-main" data-att-order-id="{{ $o->id }}">
                                        <td class="att-order-toggle-cell">
                                            <button
                                                type="button"
                                                class="att-order-expand-btn"
                                                aria-expanded="false"
                                                aria-controls="att-order-detail-{{ $o->id }}"
                                                aria-label="Show attendees for order {{ $o->order_number }}"
                                            >
                                                <svg class="att-order-chevron" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                        </td>
                                        <td>{{ $buyerName }}</td>
                                        <td>{{ $buyerEmail }}</td>
                                        <td>{{ optional($o->created_at)->format('M j, Y g:i A') }}</td>
                                        <td>{{ $qty }}</td>
                                        <td>{{ $total }}</td>
                                        <td>
                                            <span class="reg-statusBadge reg-statusBadge--{{ $statusBadgeMod }}">{{ $statusLabel }}</span>
                                        </td>
                                        <td style="font-family:ui-monospace,monospace;">{{ $o->order_number }}</td>
                                        <td>{{ $due }}</td>
                                        <td>{{ $discount }}</td>
                                        <td>
                                            <span class="reg-orderTypeBadge reg-orderTypeBadge--{{ $orderTypeBadgeMod }}">{{ \Illuminate\Support\Str::headline((string) ($o->order_type ?? '')) ?: '—' }}</span>
                                        </td>
                                        <td class="reg-td-actions">
                                            @php
                                                // Some historical/online orders may have attendees linked only via order lines (attendee_id)
                                                // rather than `attendees.order_id`. For the edit modal, fall back to line-attendees.
                                                $oamAttendeesSource = $o->attendees;
                                                if ($oamAttendeesSource->isEmpty()) {
                                                    // Fall back to attendees linked via order lines (attendee_id).
                                                    // Use ALL lines (not only active) so we can still edit names/emails
                                                    // for orders whose line statuses differ from "active".
                                                    $oamAttendeesSource = $o->lines
                                                        ->map(fn ($l) => $l->attendee)
                                                        ->filter()
                                                        ->unique('id')
                                                        ->values();
                                                }

                                                $oamAttendeesPayload = $oamAttendeesSource
                                                    ->map(function ($a) {
                                                    return [
                                                        'id' => $a->id,
                                                        'first_name' => $a->first_name,
                                                        'last_name' => $a->last_name,
                                                        'email' => $a->email,
                                                        ];
                                                    })
                                                    ->values();

                                        $oamSeatLabels = app(\App\Services\SeatPlannerLayoutService::class)->buyerDisplayLabelsForSeats(
                                            $activeLines->map(fn ($l) => $l->seat)->filter(),
                                        );

                                        $oamLinesPayload = $activeLines->map(function ($l) use ($oamSeatLabels) {
                                            $snap = trim((string) ($l->seat_title_snapshot ?? ''));
                                            $computed = $l->seat_id ? (string) ($oamSeatLabels[(string) $l->seat_id] ?? '') : '';
                                            $seatTitle = $snap !== '' ? $snap : ($computed !== '' ? $computed : (string) ($l->seat?->seat_ref ?? ''));

                                            // Normalize historical "A · 8" style to compact "A.8" for alpha rows.
                                            if (is_string($seatTitle) && str_contains($seatTitle, '·')) {
                                                $parts = array_map('trim', explode('·', $seatTitle, 2));
                                                $area = trim((string) ($parts[0] ?? ''));
                                                $seatPart = trim((string) ($parts[1] ?? ''));
                                                $num = null;
                                                if (preg_match('/^\d+$/', $seatPart) === 1) {
                                                    $num = $seatPart;
                                                } elseif (preg_match('/^Seat\s+(\d+)$/i', $seatPart, $m) === 1) {
                                                    $num = (string) $m[1];
                                                }
                                                if ($area !== '' && $num !== null && preg_match('/^[A-Z]+$/', $area) === 1) {
                                                    $seatTitle = $area.'.'.$num;
                                                }
                                            }
                                            return [
                                                'id' => (string) $l->id,
                                                'ticket_type_id' => (string) ($l->ticket_type_id ?? ''),
                                                'ticket_name' => (string) ($l->ticket_name_snapshot ?? ($l->ticketType?->name ?? '')),
                                                'seat_id' => (string) ($l->seat_id ?? ''),
                                                'seat_ref' => (string) ($l->seat?->seat_ref ?? ''),
                                                'seat_title' => $seatTitle,
                                                'checked_in_at' => $l->checked_in_at ? $l->checked_in_at->toIso8601String() : null,
                                            ];
                                        })->values();

                                        $holderLinePayloadsById = $oamLinesPayload->keyBy('id');
                                        $holderRows = $holderLines->map(function ($line) use ($canModifyOrder, $holderLinePayloadsById) {
                                            $att = $line->attendee;
                                            $holderName = $att ? trim(($att->first_name ?? '') . ' ' . ($att->last_name ?? '')) : '';
                                            $holderName = $holderName !== '' ? $holderName : '—';
                                            $holderEmail = $att?->email ?? '—';
                                            $ticketLabel = trim((string) ($line->ticket_name_snapshot ?? ''));
                                            if ($ticketLabel === '') {
                                                $ticketLabel = (string) ($line->ticketType?->name ?? '');
                                            }
                                            if ($ticketLabel === '') {
                                                $ticketLabel = '—';
                                            }
                                            $linePayload = $holderLinePayloadsById->get((string) $line->id);
                                            $linePayload = is_array($linePayload) ? $linePayload : null;
                                            $canChange = $canModifyOrder && $line->checked_in_at === null && $linePayload !== null;

                                            return [
                                                'holder_name' => $holderName,
                                                'holder_email' => $holderEmail,
                                                'ticket' => $ticketLabel,
                                                'line_payload' => $linePayload,
                                                'can_change_ticket' => $canChange,
                                            ];
                                        });
                                        if ($holderRows->isEmpty() && $o->attendees->isNotEmpty()) {
                                            $holderRows = $o->attendees->map(function ($att) {
                                                $holderName = trim(($att->first_name ?? '') . ' ' . ($att->last_name ?? ''));

                                                return [
                                                    'holder_name' => $holderName !== '' ? $holderName : '—',
                                                    'holder_email' => $att->email ?? '—',
                                                    'ticket' => '—',
                                                    'line_payload' => null,
                                                    'can_change_ticket' => false,
                                                ];
                                            });
                                        }
                                        $hasRegistrantTicketChange = $holderRows->contains(fn ($hr) => ! empty($hr['can_change_ticket']));
                                        $orderRowHasActionsMenu = $permAttendeesEdit
                                            || ($hasRegistrantTicketChange && $permAttendeesChangeTicket)
                                            || ($permAttendeesReassignSeat && $canModifyOrder && $seatedActiveLines->isNotEmpty())
                                            || ($permOrdersMarkPaid && ($showMarkPaid || $showApplyPayment))
                                            || ($permAttendeesSendPaymentLink && $showSendPaymentLink)
                                            || ($canResendOrderConfirmation && in_array((string) ($o->status ?? ''), ['paid', 'free', 'pending_payment'], true))
                                            || ($permOrdersCancel && $canCancel)
                                            || ($permOrdersRefund && $canRefund);
                                            @endphp
                                            @if ($orderRowHasActionsMenu)
                                            <div class="reg-actionsMenu js-actions-menu">
                                                <button
                                                    type="button"
                                                    class="reg-actionsMenu-trigger js-actions-menu-trigger"
                                                    aria-haspopup="menu"
                                                    aria-expanded="false"
                                                    aria-label="Order actions"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 2.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 6.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" />
                                                    </svg>
                                                </button>
                                                <div class="reg-actionsMenu-panel js-actions-menu-panel" role="menu">
                                                    @if ($permAttendeesEdit)
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        class="reg-actionsMenu-item js-edit-buyer"
                                                        data-order-id="{{ $o->id }}"
                                                        data-buyer-first="{{ $o->buyer?->first_name ?? '' }}"
                                                        data-buyer-last="{{ $o->buyer?->last_name ?? '' }}"
                                                        data-buyer-email="{{ $o->buyer?->email ?? '' }}"
                                                        data-buyer-phone="{{ $o->buyer?->phone ?? '' }}"
                                                        data-update-url="{{ route('organizer.events.attendees.orders.buyer.update', ['event' => $event->id, 'order' => $o->id]) }}"
                                                    >
                                                        Edit buyer info
                                                    </button>
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                        class="reg-actionsMenu-item js-edit-attendees"
                                                        data-order-id="{{ $o->id }}"
                                                        data-update-url="{{ route('organizer.events.attendees.orders.attendees.update', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        data-attendees='@json($oamAttendeesPayload)'
                                                    >
                                                        Edit attendee names and emails
                                                        </button>
                                                    @endif
                                                    @if ($hasRegistrantTicketChange && $permAttendeesChangeTicket)
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                            class="reg-actionsMenu-item js-show-registrant-tickets"
                                                            data-detail-target="att-order-detail-{{ $o->id }}"
                                                        >
                                                            Change registrant ticket / seat
                                                        </button>
                                                    @endif
                                                    @if ($permAttendeesReassignSeat)
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                        class="reg-actionsMenu-item js-reassign-seat"
                                                        data-reassign-url="{{ route('organizer.events.attendees.orders.seat.reassign', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        data-order-lines='@json($oamLinesPayload)'
                                                        @disabled(!($canModifyOrder && $seatedActiveLines->isNotEmpty()))
                                                    >
                                                        {{ $seatedActiveLines->count() === 1 ? 'Reassign seat' : 'Reassign seats' }}
                                                        </button>
                                                    @endif
                                                    @if ($permOrdersMarkPaid)
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                        class="reg-actionsMenu-item js-mark-paid"
                                                        data-mark-url="{{ route('organizer.events.orders.mark-paid', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        @disabled(!($showMarkPaid))
                                                    >
                                                        Mark as Paid
                                                    </button>
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        class="reg-actionsMenu-item js-apply-payment"
                                                        data-pay-url="{{ route('organizer.events.attendees.orders.payment.adjust', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        data-due-cents="{{ $dueCents }}"
                                                        data-total-cents="{{ (int) ($o->total_cents ?? 0) }}"
                                                        @disabled(!($showApplyPayment))
                                                    >
                                                        Apply/adjust payment
                                                        </button>
                                                    @endif
                                                    @if ($permAttendeesSendPaymentLink)
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        class="reg-actionsMenu-item js-send-payment-link"
                                                        data-send-url="{{ route('organizer.events.attendees.orders.payment.send-link', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        @disabled(!($showSendPaymentLink))
                                                    >
                                                        Send payment link
                                                    </button>
                                                    @endif
                                                    @if ($canResendOrderConfirmation && in_array((string) ($o->status ?? ''), ['paid', 'free', 'pending_payment'], true))
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        class="reg-actionsMenu-item js-resend-order-confirmation"
                                                        data-resend-url="{{ route('organizer.events.attendees.orders.resend', ['event' => $event->id, 'order' => $o->id]) }}"
                                                    >
                                                        Resend confirmation emails
                                                    </button>
                                                    @endif
                                                    @if ($permOrdersCancel)
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                        class="reg-actionsMenu-item reg-actionsMenu-item--danger js-cancel-order"
                                                        data-cancel-url="{{ route('organizer.events.attendees.orders.cancel', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        @disabled(!($canCancel))
                                                    >
                                                        Cancel order
                                                        </button>
                                                    @endif
                                                    @if ($permOrdersRefund)
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                            class="reg-actionsMenu-item js-refund-order"
                                                            data-refund-url="{{ route('organizer.events.attendees.orders.refund', ['event' => $event->id, 'order' => $o->id]) }}"
                                                        data-order-has-checkin="{{ $orderHasActiveCheckin ? '1' : '0' }}"
                                                        data-order-lines='@json($oamLinesPayload)'
                                                        @disabled(!($canRefund))
                                                        >
                                                        Refund order
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr id="att-order-detail-{{ $o->id }}" class="att-order-detail" hidden>
                                        <td colspan="12" class="att-order-detail-cell">
                                            <div class="att-order-detail-inner">
                                                <table class="att-order-holders-table">
                                                    <thead>
                                                        <tr>
                                                            <th scope="col">Holder Name</th>
                                                            <th scope="col">Holder Email</th>
                                                            <th scope="col">Ticket / seat</th>
                                                            <th class="reg-th-actions" scope="col"><span class="sr-only">Actions</span></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($holderRows as $hr)
                                                            <tr>
                                                                <td>{{ $hr['holder_name'] }}</td>
                                                                <td>{{ $hr['holder_email'] }}</td>
                                                                <td>
                                                                    <span class="att-order-ticket-label">
                                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="att-order-ticket-icon" aria-hidden="true">
                                                                            <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4zM18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 11a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd" />
                                                                        </svg>
                                                                        {{ $hr['ticket'] }}
                                                                    </span>
                                                                </td>
                                                                <td class="reg-td-actions">
                                                                    @if ($permAttendeesChangeTicket && ! empty($hr['can_change_ticket']) && ! empty($hr['line_payload']))
                                                        <button
                                                            type="button"
                                                                            class="reg-btn reg-btn-ghost text-xs att-order-line-ticket-btn"
                                                                            data-post-url="{{ route('organizer.events.attendees.orders.ticket.change', ['event' => $event->id, 'order' => $o->id]) }}"
                                                                            data-line='@json($hr['line_payload'])'
                                                                            data-holder-name="{{ e($hr['holder_name']) }}"
                                                                        >
                                                                            Ticket / seat
                                                        </button>
                                                                    @else
                                                                        <span class="text-xs text-slate-400">—</span>
                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="4" class="att-order-holders-empty">No registrants on this order.</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>

                @if (isset($orders) && method_exists($orders, 'links'))
                    <div style="padding-top:14px;">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <x-modal name="orders-action-modal" maxWidth="2xl">
        <div class="p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="oam-title" class="text-lg font-semibold text-slate-900">Action</h3>
                    <p id="oam-subtitle" class="mt-1 text-sm text-slate-600">Update order details.</p>
                </div>
                <button type="button" class="reg-btn reg-btn-ghost" x-on:click="$dispatch('close-modal', 'orders-action-modal')">Close</button>
            </div>

            <form id="oam-form" class="mt-5 space-y-4">
                <input type="hidden" id="oam-action" value="">
                <input type="hidden" id="oam-url" value="">

                {{-- Attendees --}}
                <div id="oam-attendees" class="oam-form-stack hidden" hidden>
                    <p class="oam-field-help" style="margin:0;">Update each registrant for this order. Required fields are marked.</p>
                    <div id="oam-attendees-list" class="oam-form-stack" style="max-height:22rem; overflow-y:auto; padding-right:4px;"></div>
                </div>

                {{-- Apply payment --}}
                <div id="oam-apply-payment" class="space-y-3 hidden" data-due-cents="0" hidden>
                    <p id="oam-apply-payment-due-line" class="text-sm text-slate-600"></p>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700" for="oam-paid-dollars">Amount collected (USD)</label>
                        <input id="oam-paid-dollars" class="input w-full" type="text" inputmode="decimal" autocomplete="off" placeholder="0.00" />
                        <p id="oam-paid-dollars-err" class="mt-1 hidden text-sm text-red-600" role="alert"></p>
                        <p class="mt-1 text-xs text-slate-500">Enter the <strong>exact</strong> remaining balance. The order is marked paid only when this matches the amount due.</p>
                    </div>
                </div>

                {{-- Reassign seat --}}
                <div id="oam-reassign-seat" class="space-y-3 hidden" hidden>
                    <p class="text-sm text-slate-600" style="margin:0;">
                        Select a new seat for each seated registration on this order.
                    </p>
                    <div id="oam-reassign-seat-list" class="space-y-3"></div>
                        <p id="oam-seat-line-err" class="mt-1 hidden text-sm text-red-600" role="alert"></p>
                    <p class="mt-1 text-xs text-slate-500">Only seats mapped to each line’s ticket type are shown.</p>
                </div>

                {{-- Refund --}}
                <div id="oam-refund" class="space-y-3 hidden" hidden>
                    <input type="hidden" id="oam-refund-order-has-checkin" value="0" autocomplete="off">
                    <input type="hidden" id="oam-refund-can-override" value="{{ !empty($canRefundOrderWithCheckinOverride) ? '1' : '0' }}" autocomplete="off">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Refund type</label>
                        <select id="oam-refund-type" class="select w-full">
                            <option value="full">Full</option>
                            <option value="partial">Partial</option>
                        </select>
                    </div>
                    <div id="oam-refund-checkin-blocked" class="hidden rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">
                        This order has checked-in ticket(s). You cannot use a full refund without override permission. Use a <strong>partial</strong> refund for lines that are not checked in, or ask an administrator.
                    </div>
                    <div id="oam-refund-override-wrap" class="hidden space-y-2 rounded-md border border-amber-200 bg-amber-50 p-3">
                        <p class="text-sm text-amber-950">Checked-in ticket(s) on this order. Full refund requires an override and a documented reason.</p>
                        <label class="flex cursor-pointer items-start gap-2 text-sm text-amber-950">
                            <input id="oam-refund-admin-override" type="checkbox" class="mt-1" />
                            <span>Authorize full refund despite check-in (requires <code class="rounded bg-white/80 px-1">orders.refund_override_checkin</code>)</span>
                        </label>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-amber-950" for="oam-refund-override-reason">Override reason</label>
                            <textarea id="oam-refund-override-reason" class="input w-full" rows="2" placeholder="Required when the box above is checked"></textarea>
                        </div>
                    </div>
                    <div id="oam-refund-lines-wrap" class="hidden space-y-2">
                        <span class="mb-1 block text-sm font-medium text-slate-700">Tickets to refund</span>
                        <p class="text-xs text-slate-500">Choose which active tickets to include. Checked-in tickets cannot be part of a partial refund.</p>
                        <div id="oam-refund-lines-list" class="space-y-2 rounded-md border border-slate-200 bg-slate-50/80 p-3"></div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Reason (optional)</label>
                        <input id="oam-refund-reason" class="input w-full" type="text">
                    </div>
                </div>

                <p id="oam-error" class="hidden text-sm text-red-600"></p>

                <div class="oam-field-actions" style="margin-top:1rem; justify-content:flex-end;">
                    <button type="button" class="reg-btn reg-btn-ghost" x-on:click="$dispatch('close-modal', 'orders-action-modal')">Cancel</button>
                    <button type="submit" id="oam-submit" class="reg-btn reg-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </x-modal>

    {{-- Buyer edit modal (separate from shared action modal) --}}
    <x-modal name="orders-buyer-modal" maxWidth="2xl">
        <div class="p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Edit buyer info</h3>
                    <p class="mt-1 text-sm text-slate-600">Update the buyer contact details for this order.</p>
                </div>
                <button type="button" class="reg-btn reg-btn-ghost" x-on:click="$dispatch('close-modal', 'orders-buyer-modal')">Close</button>
            </div>

            <form id="obm-form" class="mt-5 space-y-4">
                <input type="hidden" id="obm-url" value="">

                <div class="oam-form-grid-2">
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="obm-first">First name</label>
                        <input id="obm-first" class="oam-field-input" type="text" autocomplete="given-name" />
                        <p id="obm-first-err" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="obm-last">Last name</label>
                        <input id="obm-last" class="oam-field-input" type="text" autocomplete="family-name" />
                        <p id="obm-last-err" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                </div>
                <div class="oam-form-grid-2">
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="obm-email">Email</label>
                        <input id="obm-email" class="oam-field-input" type="email" autocomplete="email" />
                        <p id="obm-email-err" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="obm-phone">Phone (optional)</label>
                        <input id="obm-phone" class="oam-field-input" type="text" autocomplete="tel" />
                        <p id="obm-phone-err" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                </div>

                <p id="obm-error" class="hidden text-sm text-red-600"></p>

                <div class="oam-field-actions" style="margin-top:1rem; justify-content:flex-end;">
                    <button type="button" class="reg-btn reg-btn-ghost" x-on:click="$dispatch('close-modal', 'orders-buyer-modal')">Cancel</button>
                    <button type="submit" id="obm-submit" class="reg-btn reg-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </x-modal>

    <div
        id="oam-ticket-modal"
        class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-3 sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="oam-ticket-modal-title"
    >
        <div class="relative w-full max-w-lg rounded-2xl border border-app-border bg-app-surface p-5 shadow-xl sm:p-6">
            <h2 id="oam-ticket-modal-title" class="text-base font-semibold text-app-ink">Change ticket or seat</h2>
            <p id="oam-ticket-modal-sub" class="mt-1 text-sm text-app-muted"></p>
            <div class="mt-4 rounded-lg border border-app-border bg-app-surface-muted/40 p-3">
                <div class="text-xs font-medium uppercase tracking-wide text-app-muted">Current</div>
                <p id="oam-ticket-current" class="mt-1 text-sm text-app-ink"></p>
            </div>
            <div class="mt-4 space-y-3">
                <div>
                    <label for="oam-ticket-to" class="mb-1 block text-sm font-medium text-app-ink">New ticket type</label>
                    <select id="oam-ticket-to" class="oam-field-input w-full"></select>
                    <p id="oam-err-ticket-to" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                    <p class="mt-1 text-xs text-app-muted">Order totals may change; balance due or overpayment is summarized after save.</p>
                </div>
                <div id="oam-ticket-hybrid-wrap" class="hidden">
                    <label for="oam-ticket-attendance" class="mb-1 block text-sm font-medium text-app-ink">Attendance (hybrid)</label>
                    <select id="oam-ticket-attendance" class="oam-field-input w-full">
                        <option value="">Select…</option>
                        <option value="in_person">In person</option>
                        <option value="virtual">Online</option>
                    </select>
                    <p id="oam-err-ticket-attendance" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                </div>
                <div id="oam-ticket-seat-wrap" class="hidden">
                    <label for="oam-ticket-seat" class="mb-1 block text-sm font-medium text-app-ink">Seat</label>
                    <select id="oam-ticket-seat" class="oam-field-input w-full"></select>
                    <p id="oam-err-ticket-seat" class="oam-field-msg oam-field-msg--hidden mt-1" role="alert"></p>
                    <p class="mt-1 text-xs text-app-muted">Previous seat is released before the new seat is assigned.</p>
                </div>
            </div>
            <p id="oam-ticket-form-err" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
            <div class="oam-field-actions mt-5 flex flex-wrap justify-end gap-2" style="justify-content:flex-end;">
                <button type="button" id="oam-ticket-cancel" class="reg-btn reg-btn-ghost">Cancel</button>
                <button type="button" id="oam-ticket-save" class="reg-btn reg-btn-primary">Save</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            'use strict';

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const availableSeatsUrl = @json(route('organizer.events.attendees.available-seats', ['event' => $event->id]));
            let oamRefundOrderLines = [];

            /** Table scroll wrappers clip `position:absolute` children; use fixed coords while open. */
            function clearActionMenuAnchor(panel) {
                panel.style.position = '';
                panel.style.top = '';
                panel.style.right = '';
                panel.style.left = '';
                panel.style.bottom = '';
                panel.style.width = '';
                panel.style.minWidth = '';
                panel.style.zIndex = '';
                panel.style.maxHeight = '';
                panel.style.overflowY = '';
            }

            function anchorActionMenuPanel(trigger, panel) {
                const r = trigger.getBoundingClientRect();
                const gap = 4;
                panel.style.position = 'fixed';
                panel.style.top = `${Math.round(r.bottom + gap)}px`;
                panel.style.right = `${Math.round(window.innerWidth - r.right)}px`;
                panel.style.left = 'auto';
                panel.style.bottom = 'auto';
                panel.style.width = 'max-content';
                panel.style.minWidth = '12.5rem';
                panel.style.zIndex = '2000';

                // If we're close to the bottom of the viewport, open upward instead.
                // Also cap height so the menu never becomes unreachable on small screens.
                panel.style.maxHeight = `${Math.max(160, window.innerHeight - 16)}px`;
                panel.style.overflowY = 'auto';

                // After styles apply, measure and flip if needed.
                window.requestAnimationFrame(() => {
                    const pr = panel.getBoundingClientRect();
                    if (pr.bottom > window.innerHeight - 8) {
                        const desiredTop = Math.round(r.top - gap - pr.height);
                        panel.style.top = `${Math.max(8, desiredTop)}px`;
                    }
                });
            }

            function closeAllActionMenus() {
                document.querySelectorAll('.js-actions-menu-panel.is-open').forEach((panel) => {
                    clearActionMenuAnchor(panel);
                    panel.classList.remove('is-open');
                    const root = panel.closest('.js-actions-menu');
                    const trig = root?.querySelector('.js-actions-menu-trigger');
                    if (trig) {
                        trig.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            document.querySelectorAll('.js-actions-menu-trigger').forEach((trigger) => {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const root = trigger.closest('.js-actions-menu');
                    const panel = root?.querySelector('.js-actions-menu-panel');
                    if (!panel) return;
                    const willOpen = !panel.classList.contains('is-open');
                    closeAllActionMenus();
                    if (willOpen) {
                        panel.classList.add('is-open');
                        trigger.setAttribute('aria-expanded', 'true');
                        anchorActionMenuPanel(trigger, panel);
                    }
                });
            });

            document.addEventListener('click', () => closeAllActionMenus());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllActionMenus();
            });
            window.addEventListener(
                'scroll',
                () => closeAllActionMenus(),
                true,
            );
            window.addEventListener('resize', () => closeAllActionMenus());

            async function postJson(url, body) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(body || {}),
                });
                const data = await res.json().catch(() => ({}));
                return { res, data };
            }

            function showModal(name) {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: name }));
            }

            function hideModal(name) {
                window.dispatchEvent(new CustomEvent('close-modal', { detail: name }));
            }

            function setModalError(msg) {
                const el = document.getElementById('oam-error');
                if (!el) return;
                if (!msg) {
                    el.textContent = '';
                    el.classList.add('hidden');
                    return;
                }
                el.textContent = msg;
                el.classList.remove('hidden');
            }

            function setBuyerModalError(msg) {
                const el = document.getElementById('obm-error');
                if (!el) return;
                if (!msg) {
                    el.textContent = '';
                    el.classList.add('hidden');
                    return;
                }
                el.textContent = msg;
                el.classList.remove('hidden');
            }

            function setFieldErr(inputId, errId, msg) {
                const inp = document.getElementById(inputId);
                const err = document.getElementById(errId);
                if (!inp || !err) return;
                if (!msg) {
                    err.textContent = '';
                    err.classList.add('oam-field-msg--hidden');
                    inp.classList.remove('oam-field-input--error');
                    return;
                }
                err.textContent = msg;
                err.classList.remove('oam-field-msg--hidden');
                inp.classList.add('oam-field-input--error');
            }

            function clearBuyerFieldErrors() {
                ['obm-first', 'obm-last', 'obm-email', 'obm-phone'].forEach((id) => {
                    setFieldErr(id, `${id}-err`, '');
                });
            }

            function clearAttendeeFieldErrors() {
                document.querySelectorAll('[data-oam-att-err]').forEach((n) => {
                    n.textContent = '';
                    n.classList.add('oam-field-msg--hidden');
                });
                document.querySelectorAll('.oam-field-input[data-oam-att]').forEach((n) => n.classList.remove('oam-field-input--error'));
            }

            function escAttr(v) {
                return String(v ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;');
            }

            function validateBuyerClient() {
                clearBuyerFieldErrors();
                let ok = true;
                const fn = document.getElementById('obm-first')?.value?.trim() || '';
                const ln = document.getElementById('obm-last')?.value?.trim() || '';
                const em = document.getElementById('obm-email')?.value?.trim() || '';
                if (!fn) {
                    setFieldErr('obm-first', 'obm-first-err', 'First name is required.');
                    ok = false;
                }
                if (!ln) {
                    setFieldErr('obm-last', 'obm-last-err', 'Last name is required.');
                    ok = false;
                }
                if (!em) {
                    setFieldErr('obm-email', 'obm-email-err', 'Email is required.');
                    ok = false;
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) {
                    setFieldErr('obm-email', 'obm-email-err', 'Enter a valid email address.');
                    ok = false;
                }
                return ok;
            }

            function renderAttendeeCards(attendees) {
                const list = document.getElementById('oam-attendees-list');
                if (!list) return;
                list.innerHTML = '';
                if (!Array.isArray(attendees) || attendees.length === 0) {
                    list.innerHTML = '<p class="oam-field-help">No attendee records on this order yet.</p>';
                    return;
                }
                attendees.forEach((row, idx) => {
                    const id = row.id || '';
                    const card = document.createElement('div');
                    card.className = 'oam-att-card oam-form-stack';
                    card.dataset.oamAttendeeCard = id;
                    card.innerHTML = `
                        <div class="oam-field-label">Attendee ${idx + 1}</div>
                        <input type="hidden" data-oam-att="id" value="${escAttr(id)}" />
                        <div class="oam-form-grid-2">
                            <div class="oam-field-block" style="margin-top:0;">
                                <label class="oam-field-label" for="oam-at-${id}-fn">First name <span class="text-red-600">*</span></label>
                                <input id="oam-at-${id}-fn" class="oam-field-input" type="text" data-oam-att="first_name" data-oam-id="${escAttr(id)}" value="${escAttr(row.first_name)}" autocomplete="given-name" />
                                <p class="oam-field-msg oam-field-msg--hidden" data-oam-att-err="${escAttr(id)}-first_name" role="alert"></p>
                            </div>
                            <div class="oam-field-block" style="margin-top:0;">
                                <label class="oam-field-label" for="oam-at-${id}-ln">Last name <span class="text-red-600">*</span></label>
                                <input id="oam-at-${id}-ln" class="oam-field-input" type="text" data-oam-att="last_name" data-oam-id="${escAttr(id)}" value="${escAttr(row.last_name)}" autocomplete="family-name" />
                                <p class="oam-field-msg oam-field-msg--hidden" data-oam-att-err="${escAttr(id)}-last_name" role="alert"></p>
                            </div>
                        </div>
                            <div class="oam-field-block" style="margin-top:0;">
                                <label class="oam-field-label" for="oam-at-${id}-em">Email</label>
                                <input id="oam-at-${id}-em" class="oam-field-input" type="email" data-oam-att="email" data-oam-id="${escAttr(id)}" value="${escAttr(row.email)}" autocomplete="email" />
                                <p class="oam-field-msg oam-field-msg--hidden" data-oam-att-err="${escAttr(id)}-email" role="alert"></p>
                        </div>
                    `;
                    list.appendChild(card);
                });
                list.querySelectorAll('[data-oam-att]').forEach((inp) => {
                    inp.addEventListener('input', () => {
                        const aid = inp.getAttribute('data-oam-id');
                        const field = inp.getAttribute('data-oam-att');
                        if (!aid || !field) return;
                        const err = list.querySelector(`[data-oam-att-err="${aid}-${field}"]`);
                        if (err) {
                            err.textContent = '';
                            err.classList.add('oam-field-msg--hidden');
                        }
                        inp.classList.remove('oam-field-input--error');
                    });
                });
            }

            function collectAttendeesFromDom() {
                const list = document.getElementById('oam-attendees-list');
                if (!list) return [];
                const cards = list.querySelectorAll('[data-oam-attendee-card]');
                const out = [];
                cards.forEach((card) => {
                    const idInp = card.querySelector('[data-oam-att="id"]');
                    const id = idInp?.value?.trim() || '';
                    if (!id) return;
                    const row = { id };
                    ['first_name', 'last_name', 'email'].forEach((field) => {
                        const el = card.querySelector(`[data-oam-att="${field}"]`);
                        row[field] = el?.value?.trim() || (field === 'email' ? null : '');
                    });
                    out.push(row);
                });
                return out;
            }

            function validateAttendeesClient() {
                clearAttendeeFieldErrors();
                const attendees = collectAttendeesFromDom();
                let ok = true;
                attendees.forEach((row) => {
                    const id = row.id;
                    if (!row.first_name) {
                        const el = document.querySelector(`[data-oam-att-err="${id}-first_name"]`);
                        const inp = document.querySelector(`[data-oam-att="first_name"][data-oam-id="${id}"]`);
                        if (el) {
                            el.textContent = 'First name is required.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        inp?.classList.add('oam-field-input--error');
                        ok = false;
                    }
                    if (!row.last_name) {
                        const el = document.querySelector(`[data-oam-att-err="${id}-last_name"]`);
                        const inp = document.querySelector(`[data-oam-att="last_name"][data-oam-id="${id}"]`);
                        if (el) {
                            el.textContent = 'Last name is required.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        inp?.classList.add('oam-field-input--error');
                        ok = false;
                    }
                    if (row.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(row.email)) {
                        const el = document.querySelector(`[data-oam-att-err="${id}-email"]`);
                        const inp = document.querySelector(`[data-oam-att="email"][data-oam-id="${id}"]`);
                        if (el) {
                            el.textContent = 'Enter a valid email or leave blank.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        inp?.classList.add('oam-field-input--error');
                        ok = false;
                    }
                });
                if (attendees.length === 0) {
                    setModalError('No attendees to update.');
                    ok = false;
                }
                return ok;
            }

            function setApplyPaymentErr(msg) {
                const err = document.getElementById('oam-paid-dollars-err');
                const inp = document.getElementById('oam-paid-dollars');
                if (!err || !inp) return;
                if (!msg) {
                    err.textContent = '';
                    err.classList.add('hidden');
                    inp.classList.remove('ring-2', 'ring-red-300', 'border-red-500');
                    return;
                }
                err.textContent = msg;
                err.classList.remove('hidden');
                inp.classList.add('ring-2', 'ring-red-300', 'border-red-500');
            }

            function parseDollarsToCents(str) {
                const cleaned = String(str || '').replace(/[$\s,]/g, '');
                if (cleaned === '' || cleaned === '.') return NaN;
                const n = Number.parseFloat(cleaned);
                if (Number.isNaN(n) || n < 0) return NaN;
                return Math.round(n * 100);
            }

            function validateApplyPaymentClient() {
                setApplyPaymentErr('');
                const wrap = document.getElementById('oam-apply-payment');
                const dueCents = parseInt(String(wrap?.dataset?.dueCents || '0'), 10) || 0;
                const raw = document.getElementById('oam-paid-dollars')?.value?.trim() || '';
                const cents = parseDollarsToCents(raw);
                if (raw === '' || Number.isNaN(cents)) {
                    setApplyPaymentErr('Enter a valid dollar amount.');
                    return false;
                }
                if (cents !== dueCents) {
                    setApplyPaymentErr(
                        'Amount must exactly equal the remaining balance ($' + (dueCents / 100).toFixed(2) + ').',
                    );
                    return false;
                }
                return true;
            }

            function applyServerErrors(data) {
                const errs = data?.errors;
                if (!errs || typeof errs !== 'object') return;
                Object.keys(errs).forEach((key) => {
                    const msg = Array.isArray(errs[key]) ? errs[key][0] : String(errs[key]);
                    if (key === 'first_name') setFieldErr('oam-buyer-first', 'oam-buyer-first-err', msg);
                    if (key === 'last_name') setFieldErr('oam-buyer-last', 'oam-buyer-last-err', msg);
                    if (key === 'email') setFieldErr('oam-buyer-email', 'oam-buyer-email-err', msg);
                    if (key === 'phone') setFieldErr('oam-buyer-phone', 'oam-buyer-phone-err', msg);
                    if (key === 'amount_paid_cents') setApplyPaymentErr(msg);
                    if (key === 'order_line_id' || key === 'reassignments') {
                        const el = document.getElementById('oam-seat-line-err');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('hidden');
                        }
                    }
                    const reassignToSeat = key.match(/^reassignments\.(\d+)\.to_seat_id$/);
                    if (reassignToSeat) {
                        const idx = Number.parseInt(reassignToSeat[1], 10);
                        const rows = Array.from(document.querySelectorAll('[data-oam-reassign-row]'));
                        const row = rows[idx] || null;
                        const lineId = row?.getAttribute('data-oam-reassign-row') || '';
                        if (lineId) {
                            const el = document.querySelector(`[data-oam-reassign-err="${lineId}"]`);
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('hidden');
                            }
                        }
                    }
                    const m = key.match(/^attendees\.(\d+)\.(.+)$/);
                    if (m) {
                        const field = m[2];
                        const list = document.getElementById('oam-attendees-list');
                        const card = list?.children?.[Number.parseInt(m[1], 10)] ?? null;
                        const aid = card?.getAttribute('data-oam-attendee-card');
                        if (aid) {
                            const el = document.querySelector(`[data-oam-att-err="${aid}-${field}"]`);
                            const inp = document.querySelector(`[data-oam-att="${field}"][data-oam-id="${aid}"]`);
                            if (el) {
                                el.textContent = msg;
                                el.classList.remove('oam-field-msg--hidden');
                            }
                            inp?.classList.add('oam-field-input--error');
                        }
                    }
                });
            }

            function hideAllSections() {
                [
                    'oam-attendees',
                    'oam-apply-payment',
                    'oam-reassign-seat',
                    'oam-refund',
                ].forEach((id) => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    el.classList.add('hidden');
                    el.setAttribute('hidden', 'hidden');
                });
            }

            function openAction(action, url, title, subtitle) {
                document.getElementById('oam-action').value = action;
                document.getElementById('oam-url').value = url;
                document.getElementById('oam-title').textContent = title;
                document.getElementById('oam-subtitle').textContent = subtitle;
                setModalError('');
                setApplyPaymentErr('');
                hideAllSections();
                showModal('orders-action-modal');
            }

            document.getElementById('obm-form')?.addEventListener('input', (e) => {
                const t = e.target;
                if (!t || !t.id) return;
                if (t.id.startsWith('obm-')) {
                    setFieldErr(t.id, `${t.id}-err`, '');
                    setBuyerModalError('');
                }
            });

            function updateOamRefundOverrideUi() {
                const type = document.getElementById('oam-refund-type')?.value || 'full';
                const hasChk = document.getElementById('oam-refund-order-has-checkin')?.value === '1';
                const canOv = document.getElementById('oam-refund-can-override')?.value === '1';
                const blocked = document.getElementById('oam-refund-checkin-blocked');
                const ovWrap = document.getElementById('oam-refund-override-wrap');
                if (type !== 'full' || !hasChk) {
                    blocked?.classList.add('hidden');
                    ovWrap?.classList.add('hidden');
                    return;
                }
                if (canOv) {
                    blocked?.classList.add('hidden');
                    ovWrap?.classList.remove('hidden');
                } else {
                    blocked?.classList.remove('hidden');
                    ovWrap?.classList.add('hidden');
                }
            }

            document.getElementById('oam-refund-type')?.addEventListener('change', (e) => {
                const v = e.target?.value;
                const wrap = document.getElementById('oam-refund-lines-wrap');
                if (!wrap) return;
                if (v === 'partial') {
                    wrap.classList.remove('hidden');
                    renderOamRefundLinePickers();
                } else wrap.classList.add('hidden');
                updateOamRefundOverrideUi();
            });

            document.getElementById('oam-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                setModalError('');
                setApplyPaymentErr('');
                document.getElementById('oam-seat-line-err')?.classList.add('hidden');
                document.querySelectorAll('[data-oam-reassign-err]').forEach((el) => el.classList.add('hidden'));

                const action = document.getElementById('oam-action')?.value;
                const url = document.getElementById('oam-url')?.value;
                const submitBtn = document.getElementById('oam-submit');
                if (!action || !url || !submitBtn) return;

                let body = {};

                if (action === 'attendees') {
                    if (!validateAttendeesClient()) return;
                    body = { attendees: collectAttendeesFromDom() };
                }

                if (action === 'apply-payment') {
                    if (!validateApplyPaymentClient()) return;
                    const wrap = document.getElementById('oam-apply-payment');
                    const dueCents = parseInt(String(wrap?.dataset?.dueCents || '0'), 10) || 0;
                    body = { amount_paid_cents: dueCents };
                }

                if (action === 'refund') {
                    const type = document.getElementById('oam-refund-type')?.value || 'full';
                    const reason = document.getElementById('oam-refund-reason')?.value?.trim() || '';
                    let lineIds = [];
                    if (type === 'partial') {
                        lineIds = Array.from(
                            document.querySelectorAll('#oam-refund-lines-list input[data-oam-refund-line]:checked'),
                        )
                            .map((el) => String(el.value || '').trim())
                            .filter(Boolean);
                    }
                    const adminOverride = document.getElementById('oam-refund-admin-override')?.checked === true;
                    const overrideReason = document.getElementById('oam-refund-override-reason')?.value?.trim() || '';
                    body = {
                        type,
                        reason,
                        line_ids: type === 'partial' ? lineIds : [],
                        admin_override: adminOverride,
                        override_reason: overrideReason,
                    };
                }

                if (action === 'reassign-seat') {
                    const wrap = document.getElementById('oam-reassign-seat-list');
                    const rows = Array.from(wrap?.querySelectorAll('[data-oam-reassign-row]') || []);
                    const reassignments = rows
                        .map((row) => {
                            const lineId = row.getAttribute('data-oam-reassign-row') || '';
                            const sel = row.querySelector('select[data-oam-reassign-to-seat]');
                            const toSeatId = sel?.value || '';
                            return { order_line_id: lineId, to_seat_id: toSeatId };
                        })
                        .filter((x) => x.order_line_id !== '' && x.to_seat_id !== '');
                    body = { reassignments };
                }

                const defaultSubmitLabel = submitBtn.dataset.defaultLabel || submitBtn.textContent || 'Save';
                if (!submitBtn.dataset.defaultLabel) {
                    submitBtn.dataset.defaultLabel = defaultSubmitLabel;
                }
                submitBtn.disabled = true;
                submitBtn.textContent = 'Processing…';
                try {
                    const { res, data } = await postJson(url, body);

                    if (!res.ok) {
                        if (data?.errors) {
                            applyServerErrors(data);
                        }
                        const msg = data?.message || 'Action failed.';
                        setModalError(msg);
                        window.showToast?.(msg, 'error');
                        return;
                    }

                    hideModal('orders-action-modal');
                    const okMsg =
                        action === 'attendees'
                              ? data?.message || 'Attendees updated.'
                              : action === 'apply-payment'
                                ? data?.message || 'Payment recorded.'
                                  : action === 'reassign-seat'
                                    ? data?.message || 'Seat reassigned.'
                                : action === 'refund'
                                  ? data?.message || 'Refund processed.'
                                  : data?.message || 'Saved.';
                    window.showToast?.(okMsg, 'success');
                    window.location.reload();
                } catch (err) {
                    window.showToast?.('Network error. Please try again.', 'error');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset.defaultLabel || 'Save';
                }
            });

            document.querySelectorAll('.js-edit-buyer').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const url = btn.getAttribute('data-update-url');
                    if (!url) return;
                    closeAllActionMenus();
                    clearBuyerFieldErrors();
                    setBuyerModalError('');
                    document.getElementById('obm-url').value = url;
                    document.getElementById('obm-first').value = btn.getAttribute('data-buyer-first') || '';
                    document.getElementById('obm-last').value = btn.getAttribute('data-buyer-last') || '';
                    document.getElementById('obm-email').value = btn.getAttribute('data-buyer-email') || '';
                    document.getElementById('obm-phone').value = btn.getAttribute('data-buyer-phone') || '';
                    showModal('orders-buyer-modal');
                });
            });

            document.querySelectorAll('.js-edit-attendees').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const url = btn.getAttribute('data-update-url');
                    if (!url) return;
                    closeAllActionMenus();
                    let attendees = [];
                    try {
                        attendees = JSON.parse(btn.getAttribute('data-attendees') || '[]');
                    } catch (err) {
                        attendees = [];
                    }
                    openAction('attendees', url, 'Edit attendee names and emails', 'Update registrant names and email addresses.');
                    const att = document.getElementById('oam-attendees');
                    att?.classList.remove('hidden');
                    att?.removeAttribute('hidden');
                    renderAttendeeCards(attendees);
                });
            });

            document.getElementById('obm-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                setBuyerModalError('');
                clearBuyerFieldErrors();

                const url = document.getElementById('obm-url')?.value || '';
                const submitBtn = document.getElementById('obm-submit');
                if (!url || !submitBtn) return;
                if (!validateBuyerClient()) return;

                const body = {
                    first_name: document.getElementById('obm-first')?.value?.trim() || '',
                    last_name: document.getElementById('obm-last')?.value?.trim() || '',
                    email: document.getElementById('obm-email')?.value?.trim() || '',
                    phone: document.getElementById('obm-phone')?.value?.trim() || null,
                };

                const defaultSubmitLabel = submitBtn.dataset.defaultLabel || submitBtn.textContent || 'Save';
                if (!submitBtn.dataset.defaultLabel) submitBtn.dataset.defaultLabel = defaultSubmitLabel;
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving…';
                try {
                    const { res, data } = await postJson(url, body);
                        if (!res.ok) {
                        const msg = data?.message || 'Could not update buyer.';
                        setBuyerModalError(msg);
                        window.showToast?.(msg, 'error');
                            return;
                        }
                    hideModal('orders-buyer-modal');
                    window.showToast?.(data?.message || 'Buyer updated.', 'success');
                    window.location.reload();
                    } catch (err) {
                        window.showToast?.('Network error. Please try again.', 'error');
                    } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset.defaultLabel || 'Save';
                    }
            });

            document.querySelectorAll('.js-send-payment-link').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-send-url');
                    if (!url) return;
                    if (!confirm('Send payment link to the buyer email on this order?')) return;
                    closeAllActionMenus();
                    const label = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Sending…';
                    try {
                        const { res, data } = await postJson(url, {});
                        if (!res.ok) {
                            window.showToast?.(data?.message || 'Could not send payment link.', 'error');
                            return;
                        }
                        window.showToast?.(data?.message || 'Payment link sent.', 'success');
                    } catch (err) {
                        window.showToast?.('Network error. Please try again.', 'error');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = label;
                    }
                });
            });

            document.querySelectorAll('.js-resend-order-confirmation').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-resend-url');
                    if (!url) return;
                    if (!confirm('Resend booking confirmation to the buyer and ticket emails to each attendee with an email on file?')) return;
                    closeAllActionMenus();
                    const label = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Sending…';
                    try {
                        const { res, data } = await postJson(url, {});
                        if (!res.ok) {
                            window.showToast?.(data?.message || 'Could not resend confirmation emails.', 'error');
                            return;
                        }
                        window.showToast?.(data?.message || 'Confirmation emails sent.', 'success');
                    } catch (err) {
                        window.showToast?.('Network error. Please try again.', 'error');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = label;
                    }
                });
            });

            document.querySelectorAll('.js-cancel-order').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-cancel-url');
                    if (!url) return;
                    if (!confirm('Cancel this order?')) return;
                    closeAllActionMenus();
                    const label = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Cancelling…';
                    try {
                        const { res, data } = await postJson(url, {});
                        if (!res.ok) {
                            window.showToast?.(data?.message || 'Could not cancel this order.', 'error');
                            return;
                        }
                        window.showToast?.(data?.message || 'Order cancelled.', 'success');
                        window.location.reload();
                    } catch (err) {
                        window.showToast?.('Network error. Please try again.', 'error');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = label;
                    }
                });
            });

            document.querySelectorAll('.js-mark-paid').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-mark-url');
                    if (!url) return;
                    if (!confirm('Mark this order as paid?')) return;
                    closeAllActionMenus();
                    const label = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Marking…';
                    try {
                        const { res, data } = await postJson(url, {});
                        if (!res.ok) {
                            window.showToast?.(data?.message || 'Could not mark this order as paid.', 'error');
                            return;
                        }
                        window.showToast?.(data?.message || 'Order marked as paid.', 'success');
                        window.location.reload();
                    } catch (err) {
                        window.showToast?.('Network error. Please try again.', 'error');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = label;
                    }
                });
            });

            document.querySelectorAll('.js-apply-payment').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-pay-url');
                    if (!url) return;
                    closeAllActionMenus();
                    const dueCents = parseInt(String(btn.getAttribute('data-due-cents') || '0'), 10) || 0;
                    const totalCents = parseInt(String(btn.getAttribute('data-total-cents') || '0'), 10) || 0;
                    const applyWrap = document.getElementById('oam-apply-payment');
                    if (applyWrap) {
                        applyWrap.dataset.dueCents = String(dueCents);
                        applyWrap.dataset.orderTotalCents = String(totalCents);
                    }
                    const dueLine = document.getElementById('oam-apply-payment-due-line');
                    if (dueLine) {
                        dueLine.textContent =
                            'Remaining balance: $' +
                            (dueCents / 100).toFixed(2) +
                            '. Enter that same amount in the field below (not more, not less).';
                    }
                    setApplyPaymentErr('');
                    openAction('apply-payment', url, 'Apply/adjust payment', 'Record an offline payment for the exact remaining balance.');
                    applyWrap?.classList.remove('hidden');
                    applyWrap?.removeAttribute('hidden');
                    const dollarsInp = document.getElementById('oam-paid-dollars');
                    if (dollarsInp) {
                        dollarsInp.value = dueCents > 0 ? (dueCents / 100).toFixed(2) : '';
                    }
                });
            });

            document.querySelectorAll('.js-refund-order').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-refund-url');
                    if (!url) return;
                    closeAllActionMenus();
                    oamRefundOrderLines = parseLines(btn);
                    openAction('refund', url, 'Refund order', 'Create a full or partial refund for this order.');
                    const wrap = document.getElementById('oam-refund');
                    wrap?.classList.remove('hidden');
                    wrap?.removeAttribute('hidden');
                    document.getElementById('oam-refund-type').value = 'full';
                    document.getElementById('oam-refund-lines-wrap')?.classList.add('hidden');
                    const linesList = document.getElementById('oam-refund-lines-list');
                    if (linesList) linesList.innerHTML = '';
                    document.getElementById('oam-refund-reason').value = '';
                    const hasChkInp = document.getElementById('oam-refund-order-has-checkin');
                    if (hasChkInp) {
                        hasChkInp.value = btn.getAttribute('data-order-has-checkin') || '0';
                    }
                    const ovCb = document.getElementById('oam-refund-admin-override');
                    if (ovCb) ovCb.checked = false;
                    const ovTa = document.getElementById('oam-refund-override-reason');
                    if (ovTa) ovTa.value = '';
                    updateOamRefundOverrideUi();
                });
            });

            function parseLines(btn) {
                let lines = [];
                try {
                    lines = JSON.parse(btn.getAttribute('data-order-lines') || '[]');
                } catch (e) {
                    lines = [];
                }
                return Array.isArray(lines) ? lines : [];
            }

            function renderOamRefundLinePickers() {
                const list = document.getElementById('oam-refund-lines-list');
                if (!list) return;
                list.innerHTML = '';
                const lines = Array.isArray(oamRefundOrderLines) ? oamRefundOrderLines : [];
                if (lines.length === 0) {
                    list.innerHTML =
                        '<p class="text-sm text-slate-600">No line items were loaded for this order. Refresh the page and try again.</p>';
                    return;
                }
                lines.forEach((line) => {
                    const id = String(line.id || '').trim();
                    if (!id) return;
                    const checkedIn = Boolean(line.checked_in_at);
                    const ticket = String(line.ticket_name || 'Ticket').trim() || 'Ticket';
                    const seatPart = String(line.seat_title || line.seat_ref || '').trim();
                    const primary = seatPart ? `${ticket} — ${seatPart}` : ticket;
                    const row = document.createElement('label');
                    row.className =
                        'flex cursor-pointer items-start gap-2 rounded-sm text-sm text-slate-800' +
                        (checkedIn ? ' cursor-not-allowed opacity-70' : '');
                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.className = 'mt-0.5 shrink-0';
                    cb.value = id;
                    cb.dataset.oamRefundLine = id;
                    if (checkedIn) cb.disabled = true;
                    const span = document.createElement('span');
                    span.textContent = primary + (checkedIn ? ' (checked in — not eligible for partial refund)' : '');
                    row.appendChild(cb);
                    row.appendChild(span);
                    list.appendChild(row);
                });
            }

            function normalizeSeatLabel(label) {
                const clean = String(label || '').trim();
                if (!clean) return '';
                if (!clean.includes('·')) return clean;
                const parts = clean.split('·').map((p) => String(p).trim()).filter(Boolean);
                if (parts.length < 2) return clean;
                const area = parts[0];
                const seatPart = parts.slice(1).join(' ');
                const m = /^Seat\s+(\d+)$/i.exec(seatPart) || /^(\d+)$/.exec(seatPart);
                if (/^[A-Z]+$/.test(area) && m && m[1]) {
                    return `${area}.${m[1]}`;
                }
                return clean;
            }

            async function loadAvailableSeats(ticketTypeId) {
                const url = new URL(availableSeatsUrl, window.location.origin);
                url.searchParams.set('ticket_type_id', String(ticketTypeId || ''));
                const res = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json().catch(() => ({}));
                return Array.isArray(data?.seats) ? data.seats : [];
            }

            document.querySelectorAll('.js-reassign-seat').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const reassignUrl = btn.getAttribute('data-reassign-url');
                    if (!reassignUrl) return;
                    closeAllActionMenus();
                    const lines = parseLines(btn);
                    const seated = lines.filter((l) => String(l.seat_id || '') !== '');

                    openAction('reassign-seat', reassignUrl, 'Reassign seat', 'Move a seated registration to a different available seat.');
                    const wrap = document.getElementById('oam-reassign-seat');
                    wrap?.classList.remove('hidden');
                    wrap?.removeAttribute('hidden');

                    const list = document.getElementById('oam-reassign-seat-list');
                    if (!list) return;
                    list.innerHTML = '';
                    document.getElementById('oam-seat-line-err')?.classList.add('hidden');

                    if (seated.length === 0) {
                        list.innerHTML = '<div class="text-sm text-slate-600">No seated line items on this order.</div>';
                        return;
                    }

                    const seatCache = new Map();
                    async function getSeatsForTicketType(ttId) {
                        const key = String(ttId || '');
                        if (!key) return [];
                        if (seatCache.has(key)) return seatCache.get(key);
                        const seats = await loadAvailableSeats(key);
                        seatCache.set(key, seats);
                        return seats;
                    }

                    function refreshSeatOptionsAcrossRows() {
                        const rows = Array.from(list.querySelectorAll('[data-oam-reassign-row]'));
                        const selects = rows
                            .map((r) => r.querySelector('select[data-oam-reassign-to-seat]'))
                            .filter(Boolean);

                        const chosen = new Set(
                            selects
                                .map((s) => String(s.value || ''))
                                .filter((v) => v !== ''),
                        );

                        rows.forEach((row) => {
                            const sel = row.querySelector('select[data-oam-reassign-to-seat]');
                            if (!sel) return;
                            const ttId = row.getAttribute('data-oam-reassign-tt') || '';
                            const allSeats = seatCache.get(String(ttId)) || [];
                            const current = String(sel.value || '');

                            const keep = new Set(chosen);
                            if (current !== '') keep.delete(current);

                            sel.innerHTML = '';
                            // Force explicit selection (avoid defaulting to first available seat).
                            const placeholder = document.createElement('option');
                            placeholder.value = '';
                            placeholder.textContent = 'Select a seat…';
                            if (current === '') {
                                placeholder.selected = true;
                            }
                            sel.appendChild(placeholder);
                            allSeats.forEach((s) => {
                                const id = String(s.id || '');
                                if (id === '' || keep.has(id)) return;
                        const opt = document.createElement('option');
                                opt.value = id;
                                opt.textContent = normalizeSeatLabel(String(s.label || ''));
                                if (current !== '' && current === id) opt.selected = true;
                                sel.appendChild(opt);
                            });

                            if (sel.options.length === 1) {
                                // Only the placeholder exists.
                                placeholder.textContent = 'No available seats';
                            }
                        });
                    }

                    for (const l of seated) {
                        const lineId = String(l.id || '');
                        const ttId = String(l.ticket_type_id || '');
                        const seatLabel = normalizeSeatLabel(String(l.seat_title || l.seat_ref || ''));
                        const tname = String(l.ticket_name || '');

                        const row = document.createElement('div');
                        row.className = 'rounded-lg border border-slate-200 p-3';
                        row.setAttribute('data-oam-reassign-row', lineId);
                        row.setAttribute('data-oam-reassign-tt', ttId);

                        const title = document.createElement('div');
                        title.className = 'text-sm font-medium text-slate-900';
                        title.textContent = tname + (seatLabel ? ` — ${seatLabel}` : '');

                        const field = document.createElement('div');
                        field.className = 'mt-2';

                        const label = document.createElement('label');
                        label.className = 'mb-1 block text-sm font-medium text-slate-700';
                        label.textContent = 'New seat';

                        const sel = document.createElement('select');
                        sel.className = 'select w-full';
                        sel.setAttribute('data-oam-reassign-to-seat', '1');
                        sel.innerHTML = '<option value="">Loading…</option>';

                        const err = document.createElement('p');
                        err.className = 'mt-1 hidden text-sm text-red-600';
                        err.setAttribute('role', 'alert');
                        err.setAttribute('data-oam-reassign-err', lineId);

                        field.appendChild(label);
                        field.appendChild(sel);
                        field.appendChild(err);

                        row.appendChild(title);
                        row.appendChild(field);
                        list.appendChild(row);

                        // Load seats (cached per ticket type)
                        await getSeatsForTicketType(ttId);
                        refreshSeatOptionsAcrossRows();
                        sel.addEventListener('change', () => refreshSeatOptionsAcrossRows());
                    }
                });
            });

            document.getElementById('oam-paid-dollars')?.addEventListener('input', () => {
                setApplyPaymentErr('');
            });

            document.querySelector('.reg-tableWrap')?.addEventListener('click', (e) => {
                const btn = e.target.closest('.att-order-expand-btn');
                if (!btn) {
                            return;
                        }
                e.preventDefault();
                const open = btn.getAttribute('aria-expanded') === 'true';
                const id = btn.getAttribute('aria-controls');
                const detail = id ? document.getElementById(id) : null;
                const mainRow = btn.closest('tr.att-order-main');
                if (!detail || !mainRow) {
                    return;
                }
                if (open) {
                    btn.setAttribute('aria-expanded', 'false');
                    detail.hidden = true;
                    mainRow.classList.remove('att-order-main--expanded');
                } else {
                    btn.setAttribute('aria-expanded', 'true');
                    detail.hidden = false;
                    mainRow.classList.add('att-order-main--expanded');
                }
            });

            document.querySelectorAll('.js-show-registrant-tickets').forEach((jumpBtn) => {
                jumpBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    closeAllActionMenus();
                    const targetId = jumpBtn.getAttribute('data-detail-target') || '';
                    const detail = targetId ? document.getElementById(targetId) : null;
                    const mainRow = detail?.previousElementSibling;
                    const expandBtn = mainRow.querySelector('.att-order-expand-btn');
                    if (!detail || !mainRow || !expandBtn) {
                        return;
                    }
                    if (expandBtn.getAttribute('aria-expanded') === 'false') {
                        expandBtn.setAttribute('aria-expanded', 'true');
                        detail.hidden = false;
                        mainRow.classList.add('att-order-main--expanded');
                    }
                    window.requestAnimationFrame(() => {
                        const firstTicket = detail.querySelector('.att-order-line-ticket-btn');
                        if (firstTicket) {
                            firstTicket.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                            firstTicket.focus({ preventScroll: true });
                        } else {
                            detail.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                        }
                    });
                });
            });
        })();
    </script>

    <script>
        (function () {
            'use strict';

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const ticketTypes = @json($ticketTypes->map(fn ($t) => ['id' => (string) $t->id, 'name' => (string) $t->name, 'seat_enabled' => (bool) $t->seat_enabled])->values());
            const eventFormat = @json((string) ($event->event_format ?? 'in_person'));
            const seatsApiUrl = @json(route('organizer.events.attendees.available-seats', ['event' => $event->id]));

            const ticketModal = document.getElementById('oam-ticket-modal');
            const ticketSub = document.getElementById('oam-ticket-modal-sub');
            const ticketCurrent = document.getElementById('oam-ticket-current');
            const toSel = document.getElementById('oam-ticket-to');
            const hybridWrap = document.getElementById('oam-ticket-hybrid-wrap');
            const attendanceSel = document.getElementById('oam-ticket-attendance');
            const seatWrap = document.getElementById('oam-ticket-seat-wrap');
            const seatSel = document.getElementById('oam-ticket-seat');
            const formErr = document.getElementById('oam-ticket-form-err');
            const saveBtn = document.getElementById('oam-ticket-save');
            const cancelBtn = document.getElementById('oam-ticket-cancel');

            let oamPostUrl = '';
            let ticketSaving = false;
            /** @type {{ id: string, ticket_type_id: string, ticket_name: string, seat_id: string, seat_title: string } | null} */
            let oamLine = null;

            function setOamTicketBusy(busy) {
                ticketSaving = busy;
                if (saveBtn) {
                    if (busy) {
                        if (!saveBtn.dataset.defaultLabel) saveBtn.dataset.defaultLabel = saveBtn.textContent || 'Save';
                        saveBtn.textContent = 'Saving…';
                    } else if (saveBtn.dataset.defaultLabel) {
                        saveBtn.textContent = saveBtn.dataset.defaultLabel;
                    }
                    saveBtn.disabled = busy;
                }
                if (cancelBtn) cancelBtn.disabled = busy;
                if (toSel) toSel.disabled = busy;
                if (attendanceSel) attendanceSel.disabled = busy;
                if (seatSel) seatSel.disabled = busy;
                document.querySelectorAll('.att-order-line-ticket-btn, .js-actions-menu-trigger').forEach((b) => {
                    b.disabled = busy;
                });
            }

            function clearOamTicketErrs() {
                ['oam-err-ticket-to', 'oam-err-ticket-attendance', 'oam-err-ticket-seat'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) {
                        el.textContent = '';
                        el.classList.add('oam-field-msg--hidden');
                    }
                });
                if (formErr) {
                    formErr.textContent = '';
                    formErr.classList.add('hidden');
                }
            }

            function openOamTicketModal() {
                if (ticketSaving) return;
                ticketModal?.classList.remove('hidden');
                ticketModal?.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeOamTicketModal() {
                if (ticketSaving) return;
                ticketModal?.classList.add('hidden');
                ticketModal?.classList.remove('flex');
                document.body.style.overflow = '';
                oamPostUrl = '';
                oamLine = null;
                setOamTicketBusy(false);
            }

            function fillToOptions(fromId) {
                if (!toSel) return;
                const fromT = ticketTypes.find((t) => String(t.id) === String(fromId)) || null;
                const compatible = fromT
                    ? ticketTypes.filter((t) => {
                          if (String(t.id) === String(fromId)) return false;
                          if (eventFormat === 'virtual' && t.seat_enabled) return false;
                          return true;
                      })
                    : [];
                toSel.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = compatible.length ? 'Select new ticket type…' : 'No eligible types';
                ph.selected = true;
                toSel.appendChild(ph);
                compatible.forEach((tt) => {
                    const o = document.createElement('option');
                    o.value = String(tt.id);
                    o.textContent = String(tt.name || '') + (tt.seat_enabled ? ' (Seated)' : ' (GA)');
                    toSel.appendChild(o);
                });
            }

            function normalizeSeatLabel(label) {
                const clean = String(label || '').trim();
                if (!clean) return '';
                if (!clean.includes('·')) return clean;
                const parts = clean.split('·').map((p) => String(p).trim()).filter(Boolean);
                if (parts.length < 2) return clean;
                const area = parts[0];
                const seatPart = parts.slice(1).join(' ');
                const m = /^Seat\s+(\d+)$/i.exec(seatPart) || /^(\d+)$/.exec(seatPart);
                if (/^[A-Z]+$/.test(area) && m && m[1]) {
                    return `${area}.${m[1]}`;
                }
                return clean;
            }

            async function loadSeatsForType(ticketTypeId) {
                const url = new URL(seatsApiUrl, window.location.origin);
                url.searchParams.set('ticket_type_id', String(ticketTypeId || ''));
                const res = await fetch(url.toString(), {
                    method: 'GET',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                return Array.isArray(data?.seats) ? data.seats : [];
            }

            async function refreshOamTicketUi() {
                if (!oamLine) return;
                clearOamTicketErrs();
                const fromId = String(oamLine.ticket_type_id || '');
                const toId = String(toSel?.value || '');
                const fromT = ticketTypes.find((t) => String(t.id) === fromId) || null;
                const toT = ticketTypes.find((t) => String(t.id) === toId) || null;

                if (eventFormat === 'hybrid' && toT && !toT.seat_enabled) {
                    hybridWrap?.classList.remove('hidden');
                } else {
                    hybridWrap?.classList.add('hidden');
                    if (attendanceSel) attendanceSel.value = '';
                }

                const needSeat =
                    eventFormat !== 'virtual' &&
                    Boolean(toT?.seat_enabled) &&
                    fromId &&
                    toId &&
                    (fromId !== toId || (fromId === toId && Boolean(fromT?.seat_enabled)));

                if (!needSeat || !toId) {
                    seatWrap?.classList.add('hidden');
                    if (seatSel) seatSel.innerHTML = '';
                    return;
                }

                seatWrap?.classList.remove('hidden');
                if (seatSel) seatSel.innerHTML = '<option value="">Loading…</option>';
                const seats = await loadSeatsForType(toId);
                if (!seatSel) return;
                        seatSel.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = 'Select a seat…';
                ph.selected = true;
                seatSel.appendChild(ph);
                        seats.forEach((s) => {
                    const id = String(s.id || '');
                    if (!id) return;
                    const o = document.createElement('option');
                    o.value = id;
                    const seatLabel = normalizeSeatLabel(String(s.label || ''));
                    const cat = String(s.category_name || '').trim();
                    const ttName = String(s.ticket_type_name || '').trim();
                    o.textContent = (ttName || cat ? `${ttName || cat} — ` : '') + seatLabel;
                    seatSel.appendChild(o);
                });
                if (seatSel.options.length === 1) {
                    ph.textContent = 'No available seats';
                }
            }

            function applyOamTicketServerErrors(data) {
                const errs = data?.errors;
                if (!errs || typeof errs !== 'object') return;
                Object.keys(errs).forEach((key) => {
                    const msg = Array.isArray(errs[key]) ? errs[key][0] : String(errs[key]);
                    if (key === 'to_ticket_type_id') {
                        const el = document.getElementById('oam-err-ticket-to');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                    }
                    if (key === 'to_attendee_type') {
                        const el = document.getElementById('oam-err-ticket-attendance');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                    }
                    if (key === 'seat_reassignments' || key === 'seat_reassignments.0.to_seat_id') {
                        const el = document.getElementById('oam-err-ticket-seat');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                    }
                });
            }

            document.querySelectorAll('.att-order-line-ticket-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (ticketSaving) return;
                    const url = btn.getAttribute('data-post-url') || '';
                    let line = null;
                    try {
                        line = JSON.parse(btn.getAttribute('data-line') || 'null');
                    } catch (e) {
                        line = null;
                    }
                    if (!url || !line || !line.id || !line.ticket_type_id) return;

                    oamPostUrl = url;
                    oamLine = line;
                    const holderName = btn.getAttribute('data-holder-name') || 'Registrant';
                    if (ticketSub) ticketSub.textContent = holderName;
                    const seatPart = normalizeSeatLabel(String(line.seat_title || line.seat_ref || ''));
                    const tname = String(line.ticket_name || '');
                    if (ticketCurrent) {
                        ticketCurrent.textContent = tname + (seatPart ? ` — ${seatPart}` : '');
                    }
                    fillToOptions(line.ticket_type_id);
                    if (toSel) toSel.value = '';
                    if (attendanceSel) attendanceSel.value = '';
                    clearOamTicketErrs();
                    hybridWrap?.classList.add('hidden');
                    seatWrap?.classList.add('hidden');
                    setOamTicketBusy(false);
                    openOamTicketModal();
                    void refreshOamTicketUi();
                });
            });

            toSel?.addEventListener('change', () => void refreshOamTicketUi());
            attendanceSel?.addEventListener('change', () => void refreshOamTicketUi());

            document.getElementById('oam-ticket-cancel')?.addEventListener('click', () => closeOamTicketModal());
            ticketModal?.addEventListener('click', (e) => {
                if (e.target === ticketModal && !ticketSaving) closeOamTicketModal();
            });
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && ticketModal && !ticketModal.classList.contains('hidden') && !ticketSaving) closeOamTicketModal();
            });

            document.getElementById('oam-ticket-save')?.addEventListener('click', async () => {
                if (!oamPostUrl || !oamLine || ticketSaving) return;
                clearOamTicketErrs();
                const fromId = String(oamLine.ticket_type_id || '');
                const toId = String(toSel?.value || '');
                if (!toId) {
                    const el = document.getElementById('oam-err-ticket-to');
                    if (el) {
                        el.textContent = 'Select a new ticket type.';
                        el.classList.remove('oam-field-msg--hidden');
                    }
                    return;
                }
                const toT = ticketTypes.find((t) => String(t.id) === toId) || null;
                const fromT = ticketTypes.find((t) => String(t.id) === fromId) || null;
                if (eventFormat === 'hybrid' && toT && !toT.seat_enabled) {
                    const at = String(attendanceSel?.value || '');
                    if (!at) {
                        const el = document.getElementById('oam-err-ticket-attendance');
                        if (el) {
                            el.textContent = 'Choose in person or online.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        return;
                    }
                }
                const needSeat =
                    eventFormat !== 'virtual' &&
                    Boolean(toT?.seat_enabled) &&
                    fromId &&
                    toId &&
                    (fromId !== toId || (fromId === toId && Boolean(fromT?.seat_enabled)));
                if (needSeat) {
                    const sid = String(seatSel?.value || '');
                    if (!sid) {
                        const el = document.getElementById('oam-err-ticket-seat');
                        if (el) {
                            el.textContent = 'Select an available seat for this ticket type.';
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        return;
                    }
                }

                const body = {
                    from_ticket_type_id: fromId,
                    to_ticket_type_id: toId,
                    order_line_ids: [String(oamLine.id)],
                    seat_reassignments: [],
                };
                if (needSeat && seatSel?.value) {
                    body.seat_reassignments = [{ order_line_id: String(oamLine.id), to_seat_id: String(seatSel.value) }];
                }
                if (eventFormat === 'hybrid' && toT && !toT.seat_enabled && attendanceSel?.value) {
                    body.to_attendee_type = String(attendanceSel.value);
                }

                setOamTicketBusy(true);
                try {
                    const res = await fetch(oamPostUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(body),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        if (data?.errors) applyOamTicketServerErrors(data);
                        const msg = data?.message || 'Could not update ticket.';
                        if (formErr) {
                            formErr.textContent = msg;
                            formErr.classList.remove('hidden');
                        }
                        window.showToast?.(msg, 'error');
                        return;
                    }
                    window.showToast?.(data.message || 'Ticket updated.', 'success');
                    closeOamTicketModal();
                    window.location.reload();
                } catch (err) {
                    window.showToast?.('Network error. Please try again.', 'error');
                } finally {
                    setOamTicketBusy(false);
                }
            });
        })();
    </script>

    <style>
        .att-table-empty {
            text-align: center;
            color: #64748b;
            padding: 2rem 1rem;
            font-size: .92rem;
        }
        .att-order-th-toggle {
            width: 2.5rem;
        }
        .att-order-toggle-cell {
            width: 2.5rem;
            vertical-align: middle;
            padding-left: 0.35rem;
            padding-right: 0.15rem;
        }
        .att-order-expand-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            margin: 0;
            padding: 0;
            border: none;
            border-radius: 0.375rem;
            background: transparent;
            color: #64748b;
            cursor: pointer;
        }
        .att-order-expand-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .att-order-chevron {
            width: 1.15rem;
            height: 1.15rem;
            transition: transform 0.15s ease;
        }
        .att-order-expand-btn[aria-expanded="true"] .att-order-chevron {
            transform: rotate(90deg);
        }
        tr.att-order-main--expanded > td:first-child {
            box-shadow: inset 4px 0 0 0 #2563eb;
        }
        .att-order-detail-cell {
            padding: 0 !important;
            border-top: none !important;
            vertical-align: top;
            background: #f8fafc;
        }
        .att-order-detail-inner {
            padding: 0.65rem 0.75rem 0.85rem 2.25rem;
            box-shadow: inset 4px 0 0 0 #2563eb;
        }
        .att-order-holders-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .att-order-holders-table th {
            text-align: left;
            font-weight: 600;
            color: #475569;
            padding: 0.35rem 0.65rem 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .att-order-holders-table td {
            padding: 0.5rem 0.65rem 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
            color: #0f172a;
        }
        .att-order-holders-table tbody tr:last-child td {
            border-bottom: none;
        }
        .att-order-ticket-label {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .att-order-ticket-icon {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
            color: #64748b;
        }
        .att-order-holders-empty {
            color: #64748b;
            font-size: 0.875rem;
            padding: 0.35rem 0 !important;
        }
    </style>
@endsection

