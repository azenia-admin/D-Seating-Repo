# TASK-07 — Checkout Page (Buyer Info + Payment)

## Overview
After the hold is created (TASK-06), the buyer lands on `/checkout/{order}`. They fill in their contact details, review the order summary, and pay. Free orders are completed immediately; paid orders go through Stripe. On completion, `venue_seats.status` is set to `sold` and the buyer is redirected to the confirmation page.

## Prerequisites
- TASK-06 complete (`Order`, `OrderLine`, `Buyer` models + hold endpoint working)
- Stripe account configured (`STRIPE_KEY`, `STRIPE_SECRET` in `.env`)

## Acceptance Criteria
- [ ] Checkout page shows order summary: selected seats, category, price per seat, total
- [ ] Countdown timer shows time remaining before hold expires (15 min)
- [ ] If hold expires before completion, page shows "Your seats have been released" and disables form
- [ ] Buyer info form: first name, last name, email (required), phone (optional)
- [ ] For free orders: single "Complete Registration" button (no payment fields)
- [ ] For paid orders: Stripe Elements card field shown
- [ ] Duplicate submission prevented (button disabled while processing)
- [ ] On completion: `order.status` = `paid` or `free`, `venue_seats.status` = `sold`, redirect to confirmation

---

## Step 1 — CheckoutController::show()

**Modify:** `app/Http/Controllers/CheckoutController.php` — add `show()`:

```php
public function show(Order $order): View|RedirectResponse
{
    // Redirect if already completed or expired
    if (in_array($order->status, ['paid', 'free'])) {
        return redirect()->route('checkout.confirmation', $order->id);
    }
    if ($order->status === 'expired' || $order->expires_at < now()) {
        return view('public.checkout-expired', ['order' => $order]);
    }
    abort_if($order->status !== 'draft', 404);

    $order->load(['lines.seat.seatCategory.ticketType', 'lines.ticketType', 'event']);

    return view('public.checkout', [
        'order'          => $order,
        'lines'          => $order->lines,
        'totalCents'     => $order->total_cents,
        'isFree'         => $order->total_cents === 0,
        'expiresAt'      => $order->expires_at->toIso8601String(),
        'stripeKey'      => config('services.stripe.key'),
    ]);
}
```

---

## Step 2 — CheckoutController::complete()

```php
public function complete(Request $request, Order $order): JsonResponse
{
    abort_if($order->status !== 'draft', 422, 'Order is no longer active.');
    abort_if($order->expires_at < now(), 422, 'Your hold has expired. Please start over.');

    $validated = $request->validate([
        'first_name'       => ['required', 'string', 'max:100'],
        'last_name'        => ['required', 'string', 'max:100'],
        'email'            => ['required', 'email', 'max:191'],
        'phone'            => ['nullable', 'string', 'max:30'],
        'stripe_payment_method' => ['required_if:is_free,false', 'nullable', 'string'],
    ]);

    return DB::transaction(function () use ($validated, $order): JsonResponse {
        // 1. Create or find buyer
        $buyer = Buyer::firstOrCreate(
            ['event_id' => $order->event_id, 'email' => $validated['email']],
            [
                'first_name' => $validated['first_name'],
                'last_name'  => $validated['last_name'],
                'phone'      => $validated['phone'] ?? null,
            ]
        );
        $order->buyer_id = $buyer->id;

        // 2. Payment
        if ($order->total_cents === 0) {
            $order->status = 'free';
        } else {
            // Stripe PaymentIntent confirm
            $stripe = new \Stripe\StripeClient(config('services.stripe.secret'));
            $intent = $stripe->paymentIntents->create([
                'amount'               => $order->total_cents,
                'currency'             => 'usd',
                'payment_method'       => $validated['stripe_payment_method'],
                'confirm'              => true,
                'return_url'           => route('checkout.confirmation', $order->id),
                'metadata'             => ['order_id' => $order->id, 'order_number' => $order->order_number],
            ]);
            if ($intent->status !== 'succeeded') {
                return response()->json(['message' => 'Payment failed. Please try again.'], 422);
            }
            $order->payment_method    = 'stripe';
            $order->amount_paid_cents = $order->total_cents;
            $order->status            = 'paid';
        }
        $order->save();

        // 3. Mark seats as sold + increment quantity_sold on ticket types
        $seatIds      = $order->lines->pluck('seat_id')->filter();
        $ticketTypeIds = $order->lines->pluck('ticket_type_id')->unique();

        VenueSeat::whereIn('id', $seatIds)->update(['status' => 'sold', 'held_until' => null]);

        foreach ($ticketTypeIds as $ttId) {
            $count = $order->lines->where('ticket_type_id', $ttId)->count();
            TicketType::where('id', $ttId)->increment('quantity_sold', $count);
        }

        return response()->json([
            'ok'               => true,
            'confirmation_url' => route('checkout.confirmation', $order->id),
        ]);
    });
}
```

---

## Step 3 — Checkout View

**Create:** `resources/views/public/checkout.blade.php`

Layout sections:

### Header
Event name, back link to event page, hold expiry countdown timer (JavaScript).

### Two-column layout (desktop)

**Left — Buyer Info Form:**
```
First Name *        Last Name *
Email *             Phone (optional)
```

**Left — Payment (if not free):**
- Stripe Elements card input (`#card-element`)
- Error message display below card input

**Right — Order Summary:**
- Table of selected seats: Seat Ref | Category | Price
- Subtotal, fees (if applicable), Total
- "Seats held for [timer]"

**Submit Button:**
- Free orders: "Complete Registration"
- Paid orders: "Pay $X.XX"
- Disabled while submitting, shows loading spinner text

### Countdown Timer (JS)

```js
const expiresAt = new Date(document.getElementById('expires-at').dataset.value);
function tick() {
    const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
    const m = Math.floor(diff / 60);
    const s = diff % 60;
    document.getElementById('hold-timer').textContent = `${m}:${s.toString().padStart(2,'0')}`;
    if (diff === 0) {
        // Disable form, show expired notice
        document.getElementById('checkout-form').querySelectorAll('input, button').forEach(el => el.disabled = true);
        document.getElementById('hold-expired-notice').classList.remove('hidden');
    }
}
setInterval(tick, 1000);
tick();
```

### Form Submission (JS — AJAX)

```js
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    submitBtn.disabled = true;
    submitBtn.textContent = isFree ? 'Processing…' : 'Processing payment…';

    let paymentMethodId = null;
    if (!isFree) {
        // Stripe: create payment method from card element
        const { paymentMethod, error } = await stripe.createPaymentMethod({
            type: 'card', card: cardElement,
            billing_details: { name: `${firstNameInput.value} ${lastNameInput.value}`, email: emailInput.value },
        });
        if (error) {
            showFieldError('card', error.message);
            submitBtn.disabled = false;
            submitBtn.textContent = originalBtnText;
            return;
        }
        paymentMethodId = paymentMethod.id;
    }

    const res = await fetch(completeUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
        body: JSON.stringify({ first_name, last_name, email, phone, stripe_payment_method: paymentMethodId }),
    });
    const data = await res.json();
    if (!res.ok) {
        // Show validation errors or general error toast
        submitBtn.disabled = false;
        submitBtn.textContent = originalBtnText;
        return;
    }
    window.location.href = data.confirmation_url;
});
```

---

## Step 4 — Stripe Setup

**Install Stripe PHP SDK** (if not already):
```
composer require stripe/stripe-php
```

**Add to `config/services.php`:**
```php
'stripe' => [
    'key'    => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
],
```

**Add to `.env.example`:**
```
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
```

**Load Stripe.js in checkout view:**
```html
<script src="https://js.stripe.com/v3/"></script>
```

---

## Step 5 — Expired View

**Create:** `resources/views/public/checkout-expired.blade.php`

Simple page: "Your seat hold has expired. Your seats have been released." + link back to event seat map.

---

## Files Summary

| Action | File |
|--------|------|
| Modify | `app/Http/Controllers/CheckoutController.php` |
| Create | `resources/views/public/checkout.blade.php` |
| Create | `resources/views/public/checkout-expired.blade.php` |
| Modify | `config/services.php` |
| Modify | `.env.example` |
| Shell  | `composer require stripe/stripe-php` |
