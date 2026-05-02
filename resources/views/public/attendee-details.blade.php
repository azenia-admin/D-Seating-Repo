<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Attendee details — {{ $event->name ?? 'Event' }}</title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])
</head>
<body class="public-flow-page">

@php
    $draft = is_array($draft ?? null) ? $draft : [];
    $attendees = is_array($draft['attendees'] ?? null) ? $draft['attendees'] : [];
    $sendToGuests = old('send_to_guests', (string) ($draft['send_to_guests'] ?? ($order->send_to_guests ? '1' : '0')));
    if ($sendToGuests !== '0' && $sendToGuests !== '1') {
        $sendToGuests = '1';
    }
@endphp

<div class="mx-auto max-w-5xl px-4 py-8 sm:px-5 sm:py-10">
    <header class="mb-8">
        <a href="{{ route('public.event.show', ['slug' => $event->slug ?? '']) }}" class="public-flow-link">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to event
        </a>
        <div class="mt-5 flex flex-col gap-1 border-l-4 border-[var(--color-primary)] pl-4 sm:pl-5">
            <h1 class="public-flow-title">Attendee details</h1>
            <p class="public-flow-subtitle">{{ $event->name ?? '' }}</p>
        </div>
    </header>

    {{-- Routed PRD stepper --}}
    <div class="mb-6">
        <div id="checkout-stepper" class="flex flex-wrap items-center gap-2 text-sm">
            <div class="checkout-step-pill" data-step-pill="1">1 · Tickets & Seats</div>
            <div class="text-app-muted">→</div>
            <div class="checkout-step-pill checkout-step-pill-active" data-step-pill="2">2 · Attendee Details</div>
            <div class="text-app-muted">→</div>
            <div class="checkout-step-pill" data-step-pill="3">3 · Checkout</div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-5 lg:gap-10">
        <div class="lg:col-span-3">
            <form method="POST" action="{{ route('checkout.attendees.store', $order->id) }}" class="space-y-6">
                @csrf

                <section class="public-flow-card p-6 sm:p-7">
                    <h2 class="mb-5 text-lg font-semibold text-app-ink">Buyer contact</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-app-ink">First name <span class="text-red-600">*</span></label>
                            <input name="first_name" type="text" class="public-flow-input" value="{{ old('first_name', (string) ($draft['first_name'] ?? '')) }}">
                            @error('first_name') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-app-ink">Last name <span class="text-red-600">*</span></label>
                            <input name="last_name" type="text" class="public-flow-input" value="{{ old('last_name', (string) ($draft['last_name'] ?? '')) }}">
                            @error('last_name') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-app-ink">Email <span class="text-red-600">*</span></label>
                            <input name="email" type="email" class="public-flow-input" value="{{ old('email', (string) ($draft['email'] ?? '')) }}">
                            @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-app-ink">Phone <span class="text-red-600">*</span></label>
                            <input name="phone" type="text" class="public-flow-input" value="{{ old('phone', (string) ($draft['phone'] ?? '')) }}">
                            @error('phone') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-app-ink">Address <span class="text-red-600">*</span></label>
                            <input name="address_line1" type="text" class="public-flow-input" value="{{ old('address_line1', (string) ($draft['address_line1'] ?? '')) }}">
                            @error('address_line1') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-app-ink">City <span class="text-red-600">*</span></label>
                            <input name="address_city" type="text" class="public-flow-input" value="{{ old('address_city', (string) ($draft['address_city'] ?? '')) }}">
                            @error('address_city') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            {{-- Country removed per PRD update --}}
                        </div>
                    </div>
                </section>

                <section class="public-flow-card p-6 sm:p-7">
                    <h2 class="mb-2 text-lg font-semibold text-app-ink">Email delivery</h2>
                    <p class="mb-5 text-sm text-app-muted">
                        Choose who should receive registration details by email.
                    </p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-app-border bg-white p-4">
                            <input type="radio" name="send_to_guests" value="0" class="mt-1" @checked($sendToGuests === '0')>
                            <div>
                                <div class="text-sm font-semibold text-app-ink">Send registration details to me</div>
                                <div class="mt-1 text-xs text-app-muted">Only the buyer email will receive ticket details.</div>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-app-border bg-white p-4">
                            <input type="radio" name="send_to_guests" value="1" class="mt-1" @checked($sendToGuests === '1')>
                            <div>
                                <div class="text-sm font-semibold text-app-ink">Send registration details to my guests</div>
                                <div class="mt-1 text-xs text-app-muted">Each ticket holder email will also receive ticket details.</div>
                            </div>
                        </label>
                    </div>
                    @error('send_to_guests') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                </section>

                <section class="public-flow-card p-6 sm:p-7">
                    <h2 class="mb-2 text-lg font-semibold text-app-ink">Tickets on this order</h2>
                    <p class="mb-4 text-sm text-app-muted">Enter who each ticket is for.</p>

                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-app-border bg-white px-4 py-3">
                        <div class="text-sm text-app-muted">
                            Tip: if the buyer is attending, you can copy buyer info into attendee fields.
                        </div>
                        <button type="button" id="btn-copy-buyer" class="public-flow-btn-secondary h-10 px-4 text-sm">
                            Copy buyer to all tickets
                        </button>
                    </div>

                    <div class="space-y-6">
                        @foreach (($lines ?? collect())->where('status', 'active')->values() as $idx => $line)
                            @php $row = is_array($attendees[$idx] ?? null) ? $attendees[$idx] : []; @endphp
                            <div class="rounded-2xl border border-app-border bg-white p-5">
                                <div class="mb-4">
                                    <p class="text-sm font-semibold text-app-ink">Ticket {{ $idx + 1 }}</p>
                                    <p class="mt-1 text-xs text-app-muted">{{ $line->ticket_name_snapshot }}</p>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">First name <span class="text-red-600">*</span></label>
                                        <input name="attendees[{{ $idx }}][first_name]" type="text" class="public-flow-input" value="{{ old("attendees.$idx.first_name", (string) ($row['first_name'] ?? '')) }}">
                                        @error("attendees.$idx.first_name") <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Last name <span class="text-red-600">*</span></label>
                                        <input name="attendees[{{ $idx }}][last_name]" type="text" class="public-flow-input" value="{{ old("attendees.$idx.last_name", (string) ($row['last_name'] ?? '')) }}">
                                        @error("attendees.$idx.last_name") <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Email</label>
                                        <input name="attendees[{{ $idx }}][email]" type="email" class="public-flow-input" value="{{ old("attendees.$idx.email", (string) ($row['email'] ?? '')) }}">
                                        @error("attendees.$idx.email") <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Phone <span class="text-red-600">*</span></label>
                                        <input name="attendees[{{ $idx }}][phone]" type="text" class="public-flow-input" value="{{ old("attendees.$idx.phone", (string) ($row['phone'] ?? '')) }}">
                                        @error("attendees.$idx.phone") <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Address <span class="text-red-600">*</span></label>
                                        <input name="attendees[{{ $idx }}][address_line1]" type="text" class="public-flow-input" value="{{ old("attendees.$idx.address_line1", (string) ($row['address_line1'] ?? '')) }}">
                                        @error("attendees.$idx.address_line1") <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">City <span class="text-red-600">*</span></label>
                                        <input name="attendees[{{ $idx }}][address_city]" type="text" class="public-flow-input" value="{{ old("attendees.$idx.address_city", (string) ($row['address_city'] ?? '')) }}">
                                        @error("attendees.$idx.address_city") <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        {{-- Country removed per PRD update --}}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <div class="flex items-center justify-end gap-3">
                    <button type="submit" class="public-flow-btn-primary px-5 py-3">Continue to checkout</button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="public-flow-card public-flow-card-accent sticky top-6 p-6 shadow-md">
                <h2 class="text-lg font-semibold text-app-ink">Checkout timer</h2>
                <div class="mt-4 rounded-xl border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-3 py-2.5">
                    <p class="text-xs font-medium text-[var(--color-warning-text)]">
                        Complete checkout within
                        <span class="font-bold tabular-nums">{{ (int) $holdMinutes }}:00</span>
                    </p>
                </div>
                <p class="mt-4 text-xs text-app-muted">
                    Seats are reserved for a limited time. If the timer runs out, reserved seats will be released.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        // Keep stepper styling consistent with checkout page (additive).
        if (!document.getElementById('checkout-stepper-css')) {
            const st = document.createElement('style');
            st.id = 'checkout-stepper-css';
            st.textContent = `
                .checkout-step-pill{display:inline-flex;align-items:center;gap:.35rem;padding:.45rem .75rem;border-radius:999px;border:1px solid var(--color-border);background:#fff;color:var(--color-muted);font-weight:700}
                .checkout-step-pill-active{border-color:var(--color-primary);color:var(--color-primary);box-shadow:0 0 0 4px color-mix(in srgb, var(--color-primary) 18%, transparent)}
            `;
            document.head.appendChild(st);
        }
    })();
</script>

<script>
    (function () {
        const btn = document.getElementById('btn-copy-buyer');
        if (!btn) return;
        btn.addEventListener('click', () => {
            const buyer = {
                first_name: document.querySelector('input[name="first_name"]')?.value || '',
                last_name: document.querySelector('input[name="last_name"]')?.value || '',
                email: document.querySelector('input[name="email"]')?.value || '',
                phone: document.querySelector('input[name="phone"]')?.value || '',
                address_line1: document.querySelector('input[name="address_line1"]')?.value || '',
                address_city: document.querySelector('input[name="address_city"]')?.value || '',
                address_country: document.querySelector('input[name="address_country"]')?.value || '',
            };
            Object.keys(buyer).forEach((field) => {
                document.querySelectorAll(`input[name^="attendees["][name$="[${field}]"]`).forEach((el) => {
                    if (!el.value) el.value = buyer[field];
                });
            });
        });
    })();
</script>

</body>
</html>

