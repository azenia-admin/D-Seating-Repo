@php
    /** @var \App\Models\Order $order */
    $event = $event ?? $order->event;
    $buyer = $buyer ?? $order->buyer;
    $dueCents = (int) ($dueCents ?? max(0, (int) ($order->total_cents ?? 0) - (int) ($order->amount_paid_cents ?? 0)));
    $canStripe = (bool) ($checkoutStripeEnabled ?? false);
    $canSquare = (bool) ($checkoutSquareEnabled ?? false);
    $canOffline = (bool) ($offlineEnabled ?? false);
    $offlineMethods = array_values(array_filter(array_map('strval', (array) ($offlineMethods ?? []))));
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay balance · {{ $event?->name ?? 'Event' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-app-canvas text-app-ink antialiased">

<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('checkout.confirmation', $order->id) }}" class="public-flow-link">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to confirmation
        </a>
        <div class="rounded-2xl border border-app-border bg-app-surface px-4 py-2 text-sm">
            <span class="text-app-muted">Order</span>
            <span class="ml-2 font-mono font-semibold text-app-primary">{{ $order->order_number }}</span>
        </div>
    </div>

    <div class="overflow-hidden rounded-3xl border border-app-border bg-app-surface shadow-[0_24px_48px_-12px_rgba(15,23,42,0.08)]">
        <div class="border-b border-app-border bg-gradient-to-br from-[var(--color-accent-soft)] to-app-surface px-6 py-8 sm:px-10 sm:py-10">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-app-primary">Payment pending</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-app-ink sm:text-3xl">Pay your balance</h1>
            <p class="mt-2 text-sm text-app-muted">
                Balance due:
                <span class="font-semibold text-app-ink">${{ number_format($dueCents / 100, 2) }}</span>
            </p>
            @if ($buyer?->email)
                <p class="mt-1 text-xs text-app-muted">Receipt will be sent to {{ $buyer->email }}</p>
            @endif
        </div>

        <div class="px-6 py-8 sm:px-10 sm:py-10">
            <div class="rounded-2xl border border-app-border p-4 sm:p-5">

                <div class="flex flex-wrap gap-2">
                    @if ($canStripe)
                    <button type="button" id="tab-stripe"
                            class="rounded-xl px-4 py-2 text-sm font-semibold"
                            data-method="stripe">
                        Stripe
                    </button>
                    @endif
                    @if ($canSquare)
                    <button type="button" id="tab-square"
                            class="rounded-xl px-4 py-2 text-sm font-semibold"
                            data-method="square">
                        Square
                    </button>
                    @endif
                    <button type="button" id="tab-offline"
                            class="rounded-xl px-4 py-2 text-sm font-semibold"
                            data-method="offline"
                            {{ $canOffline ? '' : 'disabled' }}>
                        Cash / Check
                    </button>
                </div>

                <div class="mt-6 space-y-6">
                    <form id="pay-form" class="space-y-6">
                        @csrf
                        <input type="hidden" name="payment_method" id="payment_method" value="">
                        <input type="hidden" name="stripe_payment_method" id="stripe_payment_method" value="">
                        <input type="hidden" name="stripe_payment_intent_id" id="stripe_payment_intent_id" value="">

                        <div id="panel-stripe" class="hidden space-y-4">
                            @if (! $canStripe)
                                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                    Stripe is not enabled for this event.
                                </div>
                            @else
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-app-ink">Card details (Stripe)</label>
                                    <div id="card-element" class="rounded-2xl border border-app-border bg-white px-4 py-3"></div>
                                    <p id="card-error" class="mt-2 hidden text-sm text-red-600"></p>
                                </div>
                            @endif
                        </div>

                        <div id="panel-square" class="hidden space-y-4">
                            @if (! $canSquare)
                                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                    Square is not enabled for this event.
                                </div>
                            @else
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-app-ink">Card details (Square)</label>
                                    <div id="square-card-container" class="min-h-[52px] rounded-2xl border border-app-border bg-white px-4 py-3"></div>
                                    <p id="square-card-error" class="mt-2 hidden text-sm text-red-600"></p>
                                </div>
                            @endif
                        </div>

                        <div id="panel-offline" class="hidden space-y-4">
                            <div class="rounded-2xl border border-app-border bg-[var(--color-accent-soft)]/40 px-4 py-3 text-sm text-app-ink">
                                Choose a method and submit to confirm you’ll pay offline. The organizer will mark the order as paid after receiving payment.
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <button type="button" class="offline-choice rounded-2xl border border-app-border px-4 py-3 text-left"
                                        data-method="cash" {{ in_array('cash', $offlineMethods, true) ? '' : 'disabled' }}>
                                    <div class="text-sm font-semibold">Cash</div>
                                    <div class="mt-0.5 text-xs text-app-muted">Pay with cash at the venue/organizer</div>
                                </button>
                                <button type="button" class="offline-choice rounded-2xl border border-app-border px-4 py-3 text-left"
                                        data-method="check" {{ in_array('check', $offlineMethods, true) ? '' : 'disabled' }}>
                                    <div class="text-sm font-semibold">Check</div>
                                    <div class="mt-0.5 text-xs text-app-muted">Pay by check as instructed by organizer</div>
                                </button>
                            </div>
                            <input type="hidden" id="offline_method" value="">
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <a href="{{ route('checkout.confirmation', $order->id) }}"
                               class="inline-flex items-center justify-center rounded-2xl border border-app-border bg-white px-6 py-3 text-sm font-semibold text-app-ink shadow-sm hover:bg-slate-50">
                                Cancel
                            </a>
                            <button type="submit" id="btn-submit"
                                    class="inline-flex items-center justify-center rounded-2xl bg-app-primary px-6 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-95 disabled:cursor-not-allowed disabled:opacity-60">
                                Pay balance
                            </button>
                        </div>

                        <p id="form-error" class="hidden text-sm text-red-600"></p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@if ($canStripe)
    <script src="https://js.stripe.com/v3/"></script>
@endif

<script>
    (function () {
        const canStripe = @json($canStripe);
        const canSquare = @json($canSquare);
        const canOffline = @json($canOffline);
        const payUrl = @json(route('checkout.pay.complete', $order->id));
        const stripeKey = @json((string) ($stripeKey ?? ''));
        const stripeConnectAccountId = @json($stripeConnectAccountId ?? null);
        const squareAppId = @json((string) ($squareAppId ?? ''));
        const squareLocationId = @json((string) ($squareLocationId ?? ''));
        const squareEnvironment = @json((string) ($squareEnvironment ?? 'production'));

        const tabStripe = document.getElementById('tab-stripe');
        const tabSquare = document.getElementById('tab-square');
        const tabOffline = document.getElementById('tab-offline');
        const panelStripe = document.getElementById('panel-stripe');
        const panelSquare = document.getElementById('panel-square');
        const panelOffline = document.getElementById('panel-offline');

        const form = document.getElementById('pay-form');
        const pmInput = document.getElementById('payment_method');
        const stripePmInput = document.getElementById('stripe_payment_method');
        const stripePiInput = document.getElementById('stripe_payment_intent_id');
        const btnSubmit = document.getElementById('btn-submit');
        const formError = document.getElementById('form-error');

        const offlineMethod = document.getElementById('offline_method');
        const offlineChoices = Array.from(document.querySelectorAll('.offline-choice'));

        function tabCls(active) {
            return 'rounded-xl px-4 py-2 text-sm font-semibold ' + (active ? 'bg-app-primary text-white' : 'bg-white border border-app-border text-app-ink');
        }

        function setTabActive(mode) {
            const isStripe = mode === 'stripe';
            const isSquare = mode === 'square';
            const isOffline = mode === 'offline' || mode === 'cash' || mode === 'check';

            if (tabStripe) tabStripe.className = tabCls(isStripe);
            if (tabSquare) tabSquare.className = tabCls(isSquare);
            if (tabOffline) tabOffline.className = tabCls(isOffline);

            if (panelStripe) panelStripe.classList.toggle('hidden', !isStripe);
            if (panelSquare) panelSquare.classList.toggle('hidden', !isSquare);
            if (panelOffline) panelOffline.classList.toggle('hidden', !isOffline);

            if (isStripe) pmInput.value = 'stripe';
            else if (isSquare) pmInput.value = 'square';
            else pmInput.value = offlineMethod.value || 'cash';
        }

        function showError(msg) {
            if (!msg) {
                formError.classList.add('hidden');
                formError.textContent = '';
                return;
            }
            formError.textContent = msg;
            formError.classList.remove('hidden');
        }

        function setOfflineChoice(method) {
            offlineMethod.value = method;
            pmInput.value = method;
            offlineChoices.forEach(btn => {
                const active = btn.getAttribute('data-method') === method;
                btn.classList.toggle('ring-2', active);
                btn.classList.toggle('ring-app-primary', active);
            });
        }

        offlineChoices.forEach(btn => {
            btn.addEventListener('click', () => {
                setOfflineChoice(btn.getAttribute('data-method'));
            });
        });

        let stripe = null;
        let card = null;
        let squareCard = null;
        let squareCardInitPromise = null;

        if (canStripe && stripeKey) {
            const opts = {};
            if (stripeConnectAccountId && String(stripeConnectAccountId).trim() !== '') {
                opts.stripeAccount = String(stripeConnectAccountId).trim();
            }
            stripe = Object.keys(opts).length ? Stripe(stripeKey, opts) : Stripe(stripeKey);
            const elements = stripe.elements();
            card = elements.create('card');
            card.mount('#card-element');
        }

        function loadSquareScript() {
            return new Promise((resolve, reject) => {
                if (window.Square) {
                    resolve();
                    return;
                }
                const url = squareEnvironment === 'sandbox'
                    ? 'https://sandbox.web.squarecdn.com/v1/square.js'
                    : 'https://web.squarecdn.com/v1/square.js';
                const s = document.createElement('script');
                s.src = url;
                s.async = true;
                s.onload = () => resolve();
                s.onerror = () => reject(new Error('Could not load Square.'));
                document.head.appendChild(s);
            });
        }

        async function ensureSquareCard() {
            if (!canSquare || !squareAppId || !squareLocationId) return null;
            if (squareCard) return squareCard;
            if (squareCardInitPromise) return squareCardInitPromise;
            squareCardInitPromise = (async () => {
                await loadSquareScript();
                if (!window.Square || typeof window.Square.payments !== 'function') {
                    throw new Error('Square is not available.');
                }
                const payments = window.Square.payments(String(squareAppId).trim(), String(squareLocationId).trim());
                squareCard = await payments.card();
                const el = document.getElementById('square-card-container');
                if (!el) throw new Error('Square container missing.');
                await squareCard.attach(el);
                return squareCard;
            })();
            return squareCardInitPromise;
        }

        tabStripe?.addEventListener('click', () => setTabActive('stripe'));
        tabSquare?.addEventListener('click', async () => {
            setTabActive('square');
            try {
                await ensureSquareCard();
            } catch (e) {
                showError(e && e.message ? e.message : 'Square could not start.');
            }
        });
        tabOffline?.addEventListener('click', () => {
            setTabActive('offline');
            if (!offlineMethod.value) {
                setOfflineChoice('cash');
            }
        });

        if (canStripe) {
            setTabActive('stripe');
        } else if (canSquare) {
            setTabActive('square');
            ensureSquareCard().catch(() => {});
        } else if (canOffline) {
            setOfflineChoice('cash');
            setTabActive('offline');
        }

        async function postJson(url, data) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify(data),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                const message = json && json.message ? json.message : 'Request failed. Please try again.';
                throw new Error(message);
            }
            return json;
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            showError('');
            btnSubmit.disabled = true;

            try {
                const mode = pmInput.value;
                let squareSourceId = null;

                if (mode === 'stripe') {
                    if (!stripe || !card) {
                        throw new Error('Stripe is not available for this checkout.');
                    }

                    const {paymentMethod, error} = await stripe.createPaymentMethod({type: 'card', card});
                    if (error) {
                        throw new Error(error.message || 'Payment method error.');
                    }

                    stripePmInput.value = paymentMethod.id;
                } else if (mode === 'square') {
                    await ensureSquareCard();
                    const tr = await squareCard.tokenize();
                    if (tr.status !== 'OK') {
                        const detail = tr.errors && tr.errors[0] && tr.errors[0].message ? tr.errors[0].message : 'Square could not read this card.';
                        throw new Error(detail);
                    }
                    squareSourceId = tr.token;
                }

                const payload = {
                    payment_method: pmInput.value,
                    stripe_payment_method: stripePmInput.value || null,
                    stripe_payment_intent_id: stripePiInput.value || null,
                    square_source_id: squareSourceId,
                };

                const resp = await postJson(payUrl, payload);

                if (resp.requires_action && stripe && mode === 'stripe') {
                    stripePiInput.value = resp.payment_intent_id || '';
                    const {error: confirmErr} = await stripe.confirmCardPayment(resp.payment_intent_client_secret);
                    if (confirmErr) {
                        throw new Error(confirmErr.message || 'Payment confirmation failed.');
                    }

                    const resp2 = await postJson(payUrl, {
                        payment_method: 'stripe',
                        stripe_payment_intent_id: stripePiInput.value,
                    });

                    if (resp2.ok && resp2.confirmation_url) {
                        window.location.href = resp2.confirmation_url;
                        return;
                    }
                }

                if (resp.ok && resp.confirmation_url) {
                    window.location.href = resp.confirmation_url;
                    return;
                }

                throw new Error('Payment could not be completed. Please try again.');
            } catch (err) {
                showError(err && err.message ? err.message : 'Payment failed. Please try again.');
            } finally {
                btnSubmit.disabled = false;
            }
        });
    })();
</script>

</body>
</html>
