@extends('layouts.public')

@section('title', $event->name.' — Tickets')

@section('content')
<div
    class="public-flow-page min-h-[calc(100vh-var(--pub-nav-h)-1px)] py-10 sm:py-12"
    x-data="virtualTicketsForm({
        holdUrl: @js($holdUrl),
        ticketIds: @js($purchasableTickets->pluck('id')->values()->all()),
        maxPerOrder: @js($purchasableTickets->mapWithKeys(fn ($t) => [$t->id => $t->max_per_order])->all())
    })"
>
    <div class="mx-auto max-w-lg px-4 sm:px-6">
        <nav class="mb-6 text-sm">
            <a href="{{ $publicEventShowUrl ?? route('public.event.show', ['slug' => $event->slug]) }}" class="public-flow-link inline-flex items-center gap-1">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                Event details
            </a>
        </nav>

        <header class="mb-8 border-l-4 border-[var(--color-primary)] pl-4 sm:pl-5">
            <h1 class="public-flow-title">Choose tickets</h1>
            <p class="public-flow-subtitle mt-1">{{ $event->name }}</p>
        </header>

        @include('public.partials.access-code-panel', [
            'event' => $event,
            'buyerAppliedAccessCode' => $buyerAppliedAccessCode ?? null,
            'publicAccessCodeApplyUrl' => $publicAccessCodeApplyUrl ?? null,
            'publicAccessCodeClearUrl' => $publicAccessCodeClearUrl ?? null,
        ])

        @if ($purchasableTickets->isEmpty())
            <div class="public-flow-card p-6 text-sm text-app-muted" role="status">
                No tickets are on sale right now. Please check back later.
            </div>
        @else
            <div class="public-flow-card p-6 sm:p-7">
                <p class="text-sm text-app-muted">Select quantities, then continue to checkout.</p>

                <div class="mt-6 space-y-5">
                    @foreach ($purchasableTickets as $tt)
                        <div
                            class="rounded-xl border border-app-border bg-white px-4 py-3"
                            :class="fieldBorderClass('qty_{{ $tt->id }}')"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-app-ink">{{ $tt->name }}</p>
                                    <p class="text-sm tabular-nums text-app-muted">${{ number_format($tt->price_cents / 100, 2) }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <label for="qty-{{ $tt->id }}" class="sr-only">Quantity for {{ $tt->name }}</label>
                                    <input
                                        id="qty-{{ $tt->id }}"
                                        type="number"
                                        min="0"
                                        max="{{ min(20, (int) ($tt->max_per_order ?? 20)) }}"
                                        class="public-flow-input h-10 w-20 text-center tabular-nums"
                                        x-model.number="quantities['{{ $tt->id }}']"
                                        @input="clearFieldError('qty_{{ $tt->id }}')"
                                    />
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-red-600" x-show="errors['qty_{{ $tt->id }}']" x-text="errors['qty_{{ $tt->id }}']" x-cloak></p>
                        </div>
                    @endforeach
                </div>

                <p class="mt-4 text-sm text-red-600" x-show="errors.general" x-text="errors.general" x-cloak></p>

                <button
                    type="button"
                    class="public-flow-btn-primary mt-8 flex w-full items-center justify-center gap-2"
                    :disabled="submitting"
                    @click="submitHold()"
                >
                    <span x-show="!submitting">Continue to checkout</span>
                    <span x-show="submitting" x-cloak>Reserving…</span>
                </button>
            </div>
        @endif
    </div>
</div>

@if ($purchasableTickets->isNotEmpty())
<script>
function virtualTicketsForm(cfg) {
    const initial = {};
    (cfg.ticketIds || []).forEach((id) => { initial[id] = 0; });
    return {
        holdUrl: cfg.holdUrl,
        maxPerOrder: cfg.maxPerOrder || {},
        quantities: initial,
        errors: {},
        submitting: false,
        fieldBorderClass(field) {
            return this.errors[field] ? 'border-red-500 ring-1 ring-red-500/20' : '';
        },
        clearFieldError(field) {
            if (this.quantities && Object.values(this.quantities).some((v) => Number(v) > 0)) {
                delete this.errors.general;
            }
            delete this.errors[field];
        },
        validate() {
            this.errors = {};
            let total = 0;
            for (const id of cfg.ticketIds || []) {
                const raw = Number(this.quantities[id] || 0);
                if (raw < 0) {
                    this.errors['qty_' + id] = 'Quantity cannot be negative.';
                }
                const max = this.maxPerOrder[id] ? Number(this.maxPerOrder[id]) : 20;
                if (raw > max) {
                    this.errors['qty_' + id] = 'You can select at most ' + max + ' for this ticket type.';
                }
                if (!Number.isInteger(raw)) {
                    this.errors['qty_' + id] = 'Enter a whole number.';
                }
                total += Math.max(0, raw);
            }
            if (total < 1) {
                this.errors.general = 'Select at least one ticket to continue.';
            }
            return Object.keys(this.errors).length === 0;
        },
        async submitHold() {
            if (this.submitting) return;
            if (!this.validate()) return;
            this.submitting = true;
            const ga_quantities = {};
            for (const id of cfg.ticketIds || []) {
                const n = Math.max(0, Math.floor(Number(this.quantities[id] || 0)));
                if (n > 0) ga_quantities[id] = n;
            }
            try {
                const res = await fetch(this.holdUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        attendee_type: 'virtual',
                        seat_ids: [],
                        ga_quantities,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.errors.general = data.message || 'Could not reserve tickets. Please try again.';
                    this.submitting = false;
                    return;
                }
                if (data.review_url || data.checkout_url || data.attendee_details_url) {
                    window.location.href = data.review_url || data.checkout_url || data.attendee_details_url;
                    return;
                }
                this.errors.general = 'Unexpected response. Please try again.';
            } catch (e) {
                this.errors.general = 'Network error. Please try again.';
            }
            this.submitting = false;
        },
    };
}
</script>
@endif
@endsection
