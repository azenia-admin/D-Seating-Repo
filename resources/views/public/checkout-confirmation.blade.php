<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        {{ $order->status === 'pending_payment' ? 'Booking Pending Payment' : 'Booking Confirmed' }} — {{ $event?->name ?? 'Event' }}
    </title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs/qrcode.min.js"></script>
    <style>
        @media print {
            @page { margin: 10mm; }
            .no-print { display: none !important; }
            html, body {
                background: white !important;
                min-height: 0 !important;
                height: auto !important;
            }
            .conf-shell { background: white !important; padding: 0 !important; }
            .print-card {
                box-shadow: none !important;
                border: 1px solid var(--color-border) !important;
                border-radius: 0 !important;
                overflow: visible !important;
            }
            .print-outer { padding: 0.25rem !important; max-width: none !important; }
            .print-header {
                background: var(--color-primary) !important;
                color: #fff !important;
                padding: 0.75rem 1rem !important;
                border-radius: 0 !important;
                break-after: avoid;
                page-break-after: avoid;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-header .conf-print-hide { display: none !important; }
            .print-header h1,
            .print-header .conf-order-chip { color: #fff !important; }
            .print-header .conf-order-chip {
                background: rgba(255,255,255,0.15) !important;
                border-color: rgba(255,255,255,0.25) !important;
            }
            .print-header p.text-app-muted { color: rgba(255,255,255,0.85) !important; }
            .print-header .text-app-primary { color: #fff !important; }
            .print-inner { padding: 0.75rem 1rem !important; }
            .conf-main-grid { display: block !important; }
            .conf-qr-panel {
                margin-bottom: 0.75rem !important;
                padding: 0.75rem !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .print-qr-block { margin-bottom: 0.75rem !important; padding: 0.35rem 0 !important; }
            .print-qr-block > p:first-child { margin-bottom: 0.35rem !important; }
            .print-qr-block .conf-uuid { font-size: 0.65rem !important; margin-top: 0.35rem !important; }
            #qr-code { padding: 0.25rem !important; }
            #qr-code img,
            #qr-code canvas {
                width: 112px !important;
                height: 112px !important;
                max-width: 112px !important;
            }
            .print-section { margin-bottom: 0.65rem !important; }
            .print-section > h2 { margin-bottom: 0.35rem !important; font-size: 0.65rem !important; }
            .print-card table th,
            .print-card table td { padding: 0.35rem 0.65rem !important; }
            .print-booking-panel {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .print-booking-panel > div { padding-top: 0.35rem !important; padding-bottom: 0.35rem !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-app-canvas text-app-ink antialiased">

<div class="conf-shell print-outer mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">

    <div class="no-print mb-8 flex flex-wrap items-center justify-between gap-4">
        @if ($event)
            <a href="{{ route('public.event.show', ['slug' => $event->slug]) }}" class="public-flow-link">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                Back to event
            </a>
        @else
            <span></span>
        @endif
    </div>

    <article class="print-card overflow-hidden rounded-3xl border border-app-border bg-app-surface shadow-[0_24px_48px_-12px_rgba(15,23,42,0.08)]">

        {{-- Title band: light on screen, compact teal in print --}}
        <header class="print-header border-b border-app-border bg-gradient-to-br from-[var(--color-accent-soft)] to-app-surface px-6 py-8 sm:px-10 sm:py-10">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex gap-4 sm:gap-5">
                    <div class="print-header-icon conf-print-hide flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-app-primary text-white shadow-md shadow-teal-900/10">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                    </div>
                    <div class="min-w-0 pt-0.5">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-app-primary">
                            {{ $order->status === 'pending_payment' ? 'Booking pending payment' : 'Booking confirmed' }}
                        </p>
                        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-app-ink sm:text-3xl sm:leading-tight">
                            @if ($order->status === 'pending_payment')
                                Payment pending
                            @else
                                You&apos;re all set
                            @endif
                        </h1>
                        @if ($order->status === 'pending_payment' && $order->payment_method)
                            <p class="mt-2 text-sm leading-snug text-app-muted">
                                Payment method: {{ strtoupper((string) $order->payment_method) }}
                            </p>
                        @endif
                        @if ($event)
                            <p class="mt-2 text-sm leading-snug text-app-muted">{{ $event->name }}</p>
                        @endif
                        @if ($event?->starts_at)
                            <p class="mt-1.5 text-sm text-app-muted">
                                {{ $event->starts_at->timezone($event->timezone ?? 'UTC')->format('l, F j, Y') }}
                                <span class="text-[var(--color-border)]">·</span>
                                {{ $event->starts_at->timezone($event->timezone ?? 'UTC')->format('g:i A') }}
                                @if ($event->timezone)
                                    <span class="text-xs opacity-80">({{ $event->timezone }})</span>
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
                <div class="conf-order-chip shrink-0 rounded-2xl border border-[var(--color-accent-mid)] bg-white/80 px-4 py-3 text-center shadow-sm backdrop-blur-sm sm:text-left">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-app-muted">Order</p>
                    <p class="mt-0.5 font-mono text-base font-semibold tabular-nums text-app-primary sm:text-lg">{{ $order->order_number }}</p>
                </div>
            </div>
        </header>

        <div class="print-inner px-6 py-8 sm:px-10 sm:py-10">
            @php
                $seatLines = $lines->filter(fn ($l) => $l->seat_id !== null)->values();
                $gaLines = $lines->filter(fn ($l) => $l->seat_id === null)->groupBy('ticket_type_id');
            @endphp

            <div class="space-y-8">

                    @if ($order->status === 'pending_payment')
                        @php
                            $paidCents = (int) ($order->amount_paid_cents ?? 0);
                            $totalCents = (int) ($order->total_cents ?? 0);
                            $dueCents = max(0, $totalCents - $paidCents);
                        @endphp
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
                            <p class="text-sm font-semibold text-amber-900">Complete payment to finalize your booking</p>
                            <p class="mt-1 text-sm text-amber-900/90">
                                Payment method: <span class="font-semibold">{{ strtoupper((string) ($order->payment_method ?? '')) }}</span>
                                @if ($order->expires_at)
                                    <span class="text-amber-900/70"> · Payment due {{ $order->expires_at->diffForHumans() }}</span>
                                @endif
                            </p>
                            @if ($dueCents > 0)
                                <p class="mt-2 text-sm font-semibold text-amber-900">
                                    Balance due: ${{ number_format($dueCents / 100, 2) }}
                                </p>
                                <div class="no-print mt-4 flex flex-wrap gap-3">
                                    <a href="{{ route('checkout.pay', $order->id) }}"
                                       class="inline-flex items-center justify-center rounded-2xl bg-app-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:opacity-95">
                                        Pay balance now
                                    </a>
                                </div>
                            @endif
                            @if ($paidCents > 0)
                                <p class="mt-1 text-xs text-amber-900/80">
                                    Paid so far: ${{ number_format($paidCents / 100, 2) }}
                                </p>
                            @endif
                        </div>
                    @endif

                    @if ($buyer)
                        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-app-muted">Seats</h2>
                        <div class="print-section">
                            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-app-muted">Your details</h2>
                            <dl class="print-booking-panel divide-y divide-[var(--color-border)] overflow-hidden rounded-2xl border border-app-border">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-3.5 sm:px-5">
                                    <dt class="text-sm text-app-muted">Name</dt>
                                    <dd class="text-right text-sm font-medium text-app-ink">{{ $buyer->first_name }} {{ $buyer->last_name }}</dd>
                                </div>
                                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-3.5 sm:px-5">
                                    <dt class="text-sm text-app-muted">Email</dt>
                                    <dd class="max-w-[min(100%,18rem)] break-all text-right text-sm font-medium text-app-ink sm:max-w-xs">{{ $buyer->email }}</dd>
                                </div>
                                @if ($buyer->phone)
                                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-3.5 sm:px-5">
                                        <dt class="text-sm text-app-muted">Phone</dt>
                                        <dd class="text-right text-sm font-medium text-app-ink">{{ $buyer->phone }}</dd>
                                    </div>
                                @endif
                                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-3.5 sm:px-5">
                                    <dt class="text-sm text-app-muted">Payment</dt>
                                    <dd class="text-right text-sm font-medium text-app-ink">
                                        @if ($order->status === 'free')
                                            Free registration
                                        @elseif ($order->status === 'pending_payment')
                                            Pending payment ({{ strtoupper((string) ($order->payment_method ?? '')) }})
                                        @else
                                            Paid
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    @endif

                    <div class="print-section">
                        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-app-muted">Seats</h2>
                        <div class="overflow-hidden rounded-2xl border border-app-border">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[280px] text-sm">
                                    <thead>
                                        <tr class="border-b border-app-border bg-[var(--color-accent-soft)]/60 text-left">
                                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-app-muted">Seat</th>
                                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-app-muted">Category</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-app-muted">Price</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[var(--color-border)]">
                                        @foreach ($seatLines as $line)
                                            <tr>
                                                <td class="px-4 py-3 font-medium text-app-ink">
                                                    {{ $line->seat ? (trim((string) ($line->seat_title_snapshot ?? '')) !== '' ? trim((string) $line->seat_title_snapshot) : ($seatLabels[$line->seat->id] ?? $line->seat->seat_ref)) : '—' }}
                                                </td>
                                                <td class="px-4 py-3 text-app-muted">
                                                    {{ $line->seat?->ticketType?->name ?? $line->ticket_name_snapshot }}
                                                </td>
                                                <td class="px-4 py-3 text-right font-semibold tabular-nums text-app-ink">
                                                    @if ($line->unit_price_cents === 0)
                                                        Free
                                                    @else
                                                        ${{ number_format($line->unit_price_cents / 100, 2) }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach

                                        @foreach ($gaLines as $tid => $group)
                                            @php
                                                $first = $group->first();
                                                $qty = $group->count();
                                                $unit = (int) ($first->unit_price_cents ?? 0);
                                                $lineTotal = $qty * $unit;
                                            @endphp
                                            <tr>
                                                <td class="px-4 py-3 font-medium text-app-ink">
                                                    General admission × {{ $qty }}
                                                </td>
                                                <td class="px-4 py-3 text-app-muted">
                                                    {{ $first->ticket_name_snapshot }}
                                                </td>
                                                <td class="px-4 py-3 text-right font-semibold tabular-nums text-app-ink">
                                                    @if ($lineTotal === 0)
                                                        Free
                                                    @else
                                                        ${{ number_format($lineTotal / 100, 2) }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="border-t-2 border-app-border bg-[var(--color-accent-soft)]/40">
                                            <td colspan="2" class="px-4 py-3 text-sm font-semibold text-app-ink">Total</td>
                                            <td class="px-4 py-3 text-right text-base font-bold tabular-nums text-app-ink">
                                                @if ($order->total_cents === 0)
                                                    Free
                                                @else
                                                    ${{ number_format($order->total_cents / 100, 2) }}
                                                @endif
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="print-section">
                        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-app-muted">Check-in QR codes</h2>
                        <div class="rounded-2xl border border-dashed border-[var(--color-accent-mid)] bg-gradient-to-b from-[var(--color-accent-soft)]/80 to-[var(--color-accent-soft)]/30 p-4 sm:p-5">
                            @if ($seatLines->count() > 0)
                                <div class="grid grid-cols-1 justify-items-center gap-3 sm:grid-cols-2">
                                    @foreach ($seatLines as $line)
                                        @php
                                            $seatLabel = $line->seat
                                                ? (trim((string) ($line->seat_title_snapshot ?? '')) !== '' ? trim((string) $line->seat_title_snapshot) : ($seatLabels[$line->seat->id] ?? $line->seat->seat_ref))
                                                : '—';
                                            $seatSafe = preg_replace('/[^A-Za-z0-9\-_.]+/', '-', (string) $seatLabel);
                                            $seatSafe = trim((string) $seatSafe, '-');
                                            $seatSafe = $seatSafe !== '' ? $seatSafe : 'seat';
                                        @endphp
                                        <div class="w-full max-w-[320px] rounded-xl border border-white/90 bg-white/90 p-3 shadow-sm">
                                            <div
                                                class="mx-auto rounded-xl border border-white bg-white p-2 shadow-sm"
                                                data-seat-qr
                                                data-qr-value="{{ $order->qr_code }}"
                                                data-seat-label="{{ $seatLabel }}"
                                                data-download-name="ticket-{{ $order->order_number }}-{{ $seatSafe }}.png"
                                            ></div>
                                            <p class="mt-2 text-center text-xs font-semibold text-app-ink">Seat: {{ $seatLabel }}</p>
                                            <p class="conf-uuid mt-1 break-all text-center font-mono text-[10px] leading-relaxed text-app-muted">
                                                {{ $order->qr_code }}
                                            </p>
                                            <button
                                                type="button"
                                                class="no-print mt-2 inline-flex w-full items-center justify-center rounded-lg border border-app-border bg-white px-2.5 py-1.5 text-xs font-semibold text-app-ink hover:bg-slate-50"
                                                data-qr-download
                                            >
                                                Download QR
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div id="qr-code" data-value="{{ $order->qr_code }}"
                                     class="mx-auto mt-2 max-w-max rounded-2xl border border-white bg-white p-4 shadow-md"></div>
                                <p class="conf-uuid mt-3 max-w-full break-all text-center font-mono text-[11px] leading-relaxed text-app-muted">
                                    {{ $order->qr_code }}
                                </p>
                                <button
                                    type="button"
                                    class="no-print mx-auto mt-2 inline-flex items-center justify-center rounded-lg border border-app-border bg-white px-3 py-2 text-xs font-semibold text-app-ink hover:bg-slate-50"
                                    data-qr-download-legacy
                                >
                                    Download QR
                                </button>
                            @endif
                        </div>
                    </div>
            </div>

            <div class="no-print mt-10 flex flex-col gap-3 border-t border-app-border pt-8 sm:flex-row sm:justify-end">
                <button id="btn-print" type="button" class="public-flow-btn-secondary order-2 sm:order-1 sm:flex-1">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.056 48.056 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/>
                    </svg>
                    Print ticket
                </button>
                @if ($event)
                    <a href="{{ route('public.event.show', ['slug' => $event->slug]) }}"
                       class="public-flow-btn-primary-sm order-1 inline-flex flex-1 items-center justify-center no-underline sm:order-2 sm:max-w-[14rem]">
                        Back to event
                    </a>
                @endif
            </div>

        </div>
    </article>

    <p class="no-print mx-auto mt-8 max-w-lg text-center text-xs leading-relaxed text-app-muted">
        We&apos;ve sent a confirmation to
        @if ($buyer?->email)
            <span class="font-medium text-app-ink">{{ $buyer->email }}</span>.
        @else
            your email.
        @endif
        Save this page or print for your records.
    </p>

</div>

<x-admin.toast-stack />

<script>
    const drawQr = (el, text) => {
        if (!el || !text || typeof QRCode === 'undefined') return;
        el.innerHTML = '';
        new QRCode(el, {
            text,
            width: 140,
            height: 140,
        });
    };

    document.querySelectorAll('[data-seat-qr]').forEach((el) => {
        drawQr(el, el.dataset.qrValue);
    });

    const legacy = document.getElementById('qr-code');
    if (legacy && legacy.dataset.value) {
        drawQr(legacy, legacy.dataset.value);
    }

    const downloadFromWrap = (wrapEl, fallbackName = 'ticket-qr.png') => {
        const canvas = wrapEl?.querySelector('canvas');
        const img = wrapEl?.querySelector('img');
        const name = wrapEl?.dataset?.downloadName || fallbackName;
        let href = '';
        if (canvas) {
            href = canvas.toDataURL('image/png');
        } else if (img?.src) {
            href = img.src;
        }
        if (!href) return;
        const a = document.createElement('a');
        a.href = href;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    document.querySelectorAll('[data-qr-download]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const wrap = btn.closest('.rounded-xl')?.querySelector('[data-seat-qr]');
            downloadFromWrap(wrap, 'ticket-qr.png');
        });
    });

    document.querySelector('[data-qr-download-legacy]')?.addEventListener('click', () => {
        downloadFromWrap(document.getElementById('qr-code'), 'ticket-qr.png');
    });

    document.getElementById('btn-print')?.addEventListener('click', () => window.print());
</script>

</body>
</html>
