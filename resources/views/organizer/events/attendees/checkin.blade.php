@extends('layouts.organizer')

@section('title', 'Check In Attendees')
@section('page_title', 'Check In Attendees')
@section('page_subtitle', '')

@php
    use App\Enums\OrganizerPermission;
    $permOrdersExport = $organizerPerm?->allows(OrganizerPermission::ORDERS_EXPORT) ?? false;
@endphp

@section('page_actions_before_back')
    <a href="{{ route('organizer.events.attendees.orders', ['event' => $event->id]) }}" class="btn-secondary">Orders</a>
    @if ($permOrdersExport)
        <a href="{{ route('organizer.events.orders.export', ['event' => $event->id]) }}" class="btn-secondary">Download</a>
    @endif
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="reg-card">
                {{-- Tailwind content scan: dynamic badge modifier classes on rows --}}
                <span class="sr-only reg-statusBadge--paid reg-statusBadge--free reg-statusBadge--pending_payment reg-statusBadge--draft reg-statusBadge--expired reg-statusBadge--cancelled reg-statusBadge--refunded reg-statusBadge--partially_refunded reg-statusBadge--default att-chkBadge--complete att-chkBadge--pending att-chkBadge--blocked att-chkBadge--no_ticket att-checkinField-input--error att-checkinQr-err att-checkinQr-err--hidden" aria-hidden="true"></span>

                <div class="reg-count">{{ isset($rows) ? $rows->total() : 0 }} Attendee{{ (isset($rows) ? $rows->total() : 0) === 1 ? '' : 's' }}</div>

                @if (!empty($allowUnpaidCheckin))
                    <div class="att-checkinCallout" role="status">
                        Unpaid ticket check-in is <strong>enabled</strong> for this event. Orders in <strong>pending payment</strong> can be checked in at the door.
                    </div>
                @endif

                <div class="att-checkinTools">
                    <section class="att-checkinScan" aria-labelledby="chk-scan-title">
                        <h2 id="chk-scan-title" class="att-checkinScan-title">Quick check-in</h2>
                        <p class="att-checkinScan-desc">Scan or type a QR code or order number, then confirm a single attendee check-in.</p>

                        <form
                            id="chk-qr-form"
                            class="att-checkinQrGrid"
                            novalidate
                            data-qr-remaining="{{ isset($qrRemaining) && is_numeric($qrRemaining) ? (int) $qrRemaining : '' }}"
                        >
                            @csrf
                            <div class="att-checkinField sm:col-span-1">
                                <label class="att-checkinField-label" for="chk-qr-input">Code or order #</label>
                                <div class="relative min-w-0">
                                    <span class="att-checkinQrIcon" aria-hidden="true"></span>
                                    <input
                                        id="chk-qr-input"
                                        class="att-checkinField-input att-checkinField-input--withIcon"
                                        type="text"
                                        name="qr"
                                        value="{{ $qr ?? '' }}"
                                        placeholder="Paste or scan…"
                                        autocomplete="off"
                                        inputmode="text"
                                    />
                                </div>
                            </div>
                            @if (isset($qrRemaining) && is_numeric($qrRemaining))
                                <div class="att-checkinField">
                                    <label class="att-checkinField-label">Remaining</label>
                                    <div class="att-checkinField-input bg-slate-50 text-slate-700">
                                        <strong class="text-slate-900">{{ (int) $qrRemaining }}</strong>
                                    </div>
                                </div>
                            @endif
                            <div class="flex items-end">
                                <button type="submit" id="chk-qr-submit" class="reg-btn reg-btn-primary h-11 w-full min-w-[8.5rem] sm:w-auto">
                                    Check in
                                </button>
                            </div>
                        </form>
                        <div id="chk-qr-err" class="att-checkinQr-err att-checkinQr-err--hidden" role="alert"></div>

                        @if (!empty($qr) && isset($qrFoundOrder) && $qrFoundOrder)
                            @php
                                $qrOrderStatusKeys = ['paid', 'free', 'pending_payment', 'draft', 'expired', 'cancelled', 'refunded', 'partially_refunded'];
                                $qrPayMod = in_array((string) $qrFoundOrder->status, $qrOrderStatusKeys, true)
                                    ? (string) $qrFoundOrder->status
                                    : 'default';
                            @endphp
                            <div class="att-checkinPreview">
                                <div class="att-checkinPreview-label">Matched order</div>
                                <div class="att-checkinPreview-row">
                                    <span class="font-mono text-sm font-semibold text-slate-900">#{{ $qrFoundOrder->order_number }}</span>
                                    <span class="reg-statusBadge reg-statusBadge--{{ $qrPayMod }}">{{ \Illuminate\Support\Str::headline((string) $qrFoundOrder->status) }}</span>
                                    <span class="text-slate-600">Remaining check-ins: <strong class="text-slate-900">{{ (int) ($qrRemaining ?? 0) }}</strong></span>
                                </div>
                                @if (isset($qrRemaining) && (int) $qrRemaining === 0)
                                    <div class="mt-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                        All attendees for this order are already checked in.
                                    </div>
                                @endif
                            </div>
                        @elseif (!empty($qr))
                            <div class="att-checkinPreview mt-4 border-amber-200 bg-amber-50/50">
                                <p class="text-sm text-amber-950">No order matched that code for this event. Check the value and try again.</p>
                            </div>
                        @endif
                    </section>

                    <div>
                        <div class="text-sm font-semibold text-slate-900">Search attendees</div>
                        <p class="mt-0.5 text-xs text-slate-500">Filter the list by name, email, phone, order number, or QR code.</p>
                        <form method="GET" action="{{ route('organizer.events.attendees.checkin', ['event' => $event->id]) }}" class="reg-toolbar att-toolbar-top">
                            <div class="att-checkinSearch">
                                <span class="att-checkinSearch-icon" aria-hidden="true"></span>
                                <input
                                    class="att-checkinSearch-input"
                                    type="text"
                                    name="q"
                                    value="{{ $filters['q'] ?? '' }}"
                                    placeholder="Search…"
                                />
                            </div>
                            <div></div>
                        </form>
                    </div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th>Attendee</th>
                                <th>Email</th>
                                <th>Ticket</th>
                                <th>Payment</th>
                                <th>Check-in</th>
                                <th class="reg-th-actions">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (!isset($rows) || $rows->count() === 0)
                                <tr>
                                    <td colspan="6" class="att-table-empty">No attendees match this search.</td>
                                </tr>
                            @else
                                @foreach ($rows as $r)
                                    @php
                                        $allowUnpaid = !empty($allowUnpaidCheckin);
                                        $name = trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? '')) ?: '—';
                                        $email = $r->email ?: ($r->buyer_email ?? '—');
                                        $ticketName = $r->ticket_name ?: '—';
                                        $activeLines = (int) ($r->active_lines_count ?? 0);
                                        $uncheckedLines = (int) ($r->unchecked_lines_count ?? 0);
                                        $checkedIn = $activeLines > 0 && $uncheckedLines === 0;
                                        $hasNoActiveTicket = $activeLines === 0;
                                        $orderPayOk = in_array($r->order_status ?? '', ['paid', 'free', 'partially_refunded'], true)
                                            || ($allowUnpaid && ($r->order_status ?? '') === 'pending_payment');
                                        $canCheckIn = $orderPayOk && ! $hasNoActiveTicket && $uncheckedLines > 0;

                                        $orderStatusBadgeKeys = ['paid', 'free', 'pending_payment', 'draft', 'expired', 'cancelled', 'refunded', 'partially_refunded'];
                                        $payBadgeMod = in_array((string) ($r->order_status ?? ''), $orderStatusBadgeKeys, true)
                                            ? (string) $r->order_status
                                            : 'default';

                                        if ($checkedIn) {
                                            $chkMod = 'complete';
                                            $chkLabel = 'Complete';
                                        } elseif ($hasNoActiveTicket) {
                                            $chkMod = 'no_ticket';
                                            $chkLabel = 'No ticket';
                                        } elseif (! $orderPayOk) {
                                            $chkMod = 'blocked';
                                            $chkLabel = 'Unpaid';
                                        } else {
                                            $chkMod = 'pending';
                                            $chkLabel = 'Ready';
                                        }
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="flex flex-col gap-0.5">
                                                <span class="font-semibold text-slate-900">{{ $name }}</span>
                                                <span class="text-xs text-slate-500">
                                                    Order <span class="font-mono">{{ $r->order_number ?? '—' }}</span>
                                                    @php
                                                        $checkedCount = max(0, $activeLines - $uncheckedLines);
                                                    @endphp
                                                    @if ($activeLines > 0)
                                                        · {{ $checkedCount }}/{{ $activeLines }} checked in
                                                    @endif
                                                </span>
                                            </div>
                                        </td>
                                        <td class="max-w-[14rem] truncate text-slate-700" title="{{ $email }}">{{ $email }}</td>
                                        <td>{{ $ticketName }}</td>
                                        <td>
                                            <span class="reg-statusBadge reg-statusBadge--{{ $payBadgeMod }}">{{ \Illuminate\Support\Str::headline((string) ($r->order_status ?? '')) ?: '—' }}</span>
                                        </td>
                                        <td>
                                            <span class="att-chkBadge att-chkBadge--{{ $chkMod }}">{{ $chkLabel }}</span>
                                        </td>
                                        <td class="reg-td-actions">
                                            <div class="att-chkActionCell">
                                                @if ($checkedIn)
                                                    <span class="text-xs font-medium text-slate-400">—</span>
                                                @elseif ($hasNoActiveTicket)
                                                    <span class="text-xs font-medium text-slate-400">—</span>
                                                @elseif (! $orderPayOk)
                                                    <span class="text-xs font-medium text-slate-400">—</span>
                                                @else
                                                    <button
                                                        type="button"
                                                        class="reg-btn reg-btn-primary js-checkin-one whitespace-nowrap"
                                                        data-checkin-url="{{ route('organizer.events.attendees.checkin.one', ['event' => $event->id, 'attendee' => $r->attendee_id]) }}"
                                                    >
                                                        Check in
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>

                @if (isset($rows) && method_exists($rows, 'links'))
                    <div class="pt-3.5">
                        {{ $rows->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            'use strict';

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const qrForm = document.getElementById('chk-qr-form');
            const qrInput = document.getElementById('chk-qr-input');
            const qrSubmit = document.getElementById('chk-qr-submit');
            const qrErr = document.getElementById('chk-qr-err');
            const defaultSubmitLabel = qrSubmit?.dataset?.defaultLabel || qrSubmit?.textContent?.trim() || 'Check in';

            if (qrSubmit && !qrSubmit.dataset.defaultLabel) {
                qrSubmit.dataset.defaultLabel = defaultSubmitLabel;
            }

            function setQrErr(msg) {
                if (!qrErr) return;
                if (!msg) {
                    qrErr.textContent = '';
                    qrErr.classList.add('att-checkinQr-err--hidden');
                    qrInput?.classList.remove('att-checkinField-input--error');
                    return;
                }
                qrErr.textContent = msg;
                qrErr.classList.remove('att-checkinQr-err--hidden');
                qrInput?.classList.add('att-checkinField-input--error');
            }

            qrInput?.addEventListener('input', () => setQrErr(''));

            qrForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                setQrErr('');
                const qr = qrInput?.value?.trim() || '';
                const qty = 1;
                if (!qr) {
                    setQrErr('Enter a QR code or order number.');
                    return;
                }

                const remainingAttr = qrForm?.getAttribute('data-qr-remaining') || '';
                const remaining = remainingAttr === '' ? null : Number.parseInt(remainingAttr, 10);
                if (remaining === 0) {
                    setQrErr('All attendees for this order are already checked in.');
                    return;
                }

                if (typeof remaining === 'number' && !Number.isNaN(remaining) && remaining < 1) {
                    setQrErr('All attendees for this order are already checked in.');
                    return;
                }

                if (!confirm('Confirm check-in of 1 attendee for this order?')) {
                    return;
                }
                const fd = new FormData();
                fd.append('_token', csrf);
                fd.append('qr', qr);
                fd.append('qty', String(qty));
                if (qrSubmit) {
                    qrSubmit.disabled = true;
                    qrSubmit.textContent = 'Checking in…';
                }
                try {
                    const res = await fetch(@json(route('organizer.events.attendees.checkin.qr', ['event' => $event->id])), {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        setQrErr(data?.message || 'Check-in failed.');
                        window.showToast?.(data?.message || 'Check-in failed.', 'error');
                        return;
                    }
                    window.showToast?.(data?.message || 'Checked in.', 'success');
                    const url = new URL(window.location.href);
                    url.searchParams.set('qr', qr);
                    window.location.href = url.toString();
                } catch (err) {
                    setQrErr('Network error. Please try again.');
                    window.showToast?.('Network error.', 'error');
                } finally {
                    if (qrSubmit) {
                        qrSubmit.disabled = false;
                        qrSubmit.textContent = qrSubmit.dataset.defaultLabel || defaultSubmitLabel;
                    }
                }
            });

            document.querySelectorAll('.js-checkin-one').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.getAttribute('data-checkin-url');
                    if (!url || btn.disabled) return;
                    const label = btn.textContent?.trim() || 'Check in';
                    if (!btn.dataset.defaultLabel) btn.dataset.defaultLabel = label;

                    if (!confirm('Confirm check-in of 1 guest for this attendee?')) {
                        return;
                    }
                    btn.disabled = true;
                    btn.textContent = 'Checking in…';
                    try {
                        const fd = new FormData();
                        fd.append('_token', csrf);
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: fd,
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            window.showToast?.(data?.message || 'Check-in failed.', 'error');
                            return;
                        }
                        window.showToast?.(data?.message || 'Attendee checked in.', 'success');
                        window.location.reload();
                    } catch (e) {
                        window.showToast?.('Network error.', 'error');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = btn.dataset.defaultLabel || label;
                    }
                });
            });
        })();
    </script>
@endpush
