# TASK-08 — Order Confirmation Page

## Overview
After a buyer completes payment (or a free registration), they land on `/checkout/{order}/confirmation`. This page summarises the order, shows the QR code, and gives the buyer a way to save or print their tickets. It also sends a confirmation email.

## Prerequisites
- TASK-07 complete (order `status` = `paid` or `free`, seats are `sold`)

## Acceptance Criteria
- [ ] Page only accessible for orders with `status` in `['paid', 'free']`
- [ ] Shows: order number, event name/date, list of seats purchased (seat ref, category, price)
- [ ] Shows: total paid, buyer name + email
- [ ] QR code rendered from `order.qr_code` UUID value
- [ ] "Print" button triggers browser print for the confirmation page
- [ ] Confirmation email sent to buyer (queued job) containing the same details
- [ ] Accessing the confirmation URL a second time still works (idempotent)

---

## Step 1 — CheckoutController::confirmation()

**Modify:** `app/Http/Controllers/CheckoutController.php` — add `confirmation()`:

```php
public function confirmation(Order $order): View
{
    abort_if(
        ! in_array($order->status, ['paid', 'free']),
        404
    );

    $order->load(['event', 'buyer', 'lines.seat.seatCategory', 'lines.ticketType']);

    return view('public.checkout-confirmation', [
        'order' => $order,
        'event' => $order->event,
        'buyer' => $order->buyer,
        'lines' => $order->lines,
    ]);
}
```

---

## Step 2 — Confirmation View

**Create:** `resources/views/public/checkout-confirmation.blade.php`

### Header section
```
✓ Booking Confirmed!
Order #ABC-123456  •  [Event Name]  •  [Event Date]
```

### QR Code
Render QR code using a simple JS library (`qrcode.js` loaded from CDN, or server-side via a PHP package):

```html
<div id="qr-code" data-value="{{ $order->qr_code }}"></div>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs/qrcode.min.js"></script>
<script>
new QRCode(document.getElementById('qr-code'), {
    text: document.getElementById('qr-code').dataset.value,
    width: 160, height: 160,
});
</script>
```

Show `order.qr_code` below the QR image as a fallback text.

### Order details table

| Seat | Category | Price |
|------|----------|-------|
| A-1  | VIP      | $150.00 |
| A-2  | VIP      | $150.00 |

Total: $300.00

### Buyer info section
```
Name:  John Smith
Email: john@example.com
```

### Action buttons
```
[Print Tickets]    [Back to Event]
```

Print button:
```js
document.getElementById('btn-print').addEventListener('click', () => window.print());
```

Add print-only CSS to hide navigation, selection panel, buttons (keep only the ticket details and QR code).

---

## Step 3 — Confirmation Email

**Create:** `app/Mail/OrderConfirmed.php`

```php
namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function content(): \Illuminate\Mail\Mailables\Content
    {
        return new \Illuminate\Mail\Mailables\Content(
            view: 'emails.order-confirmed',
        );
    }

    public function envelope(): \Illuminate\Mail\Mailables\Envelope
    {
        return new \Illuminate\Mail\Mailables\Envelope(
            subject: "Booking Confirmed — {$this->order->event->name} #{$this->order->order_number}",
        );
    }
}
```

**Create:** `resources/views/emails/order-confirmed.blade.php`

Simple, clean HTML email:
- Event name, date, location
- Order number
- Seat list with prices
- Total paid
- QR code value (text fallback; image in email is unreliable)
- Support link

**Dispatch in `CheckoutController::complete()`** after successful payment:

```php
// After $order->save() with status = paid/free:
\Illuminate\Support\Facades\Mail::to($buyer->email)
    ->queue(new \App\Mail\OrderConfirmed($order));
```

---

## Step 4 — Re-send / Duplicate Protection

The confirmation URL must remain accessible indefinitely. Guard in `confirmation()` already only allows `paid` / `free` status — no further protection needed.

If the buyer lands on the confirmation URL while the order is still `draft` (e.g. navigating back), redirect them to the checkout page:

```php
if ($order->status === 'draft') {
    return redirect()->route('checkout.show', $order->id);
}
```

---

## Files Summary

| Action | File |
|--------|------|
| Modify | `app/Http/Controllers/CheckoutController.php` |
| Create | `resources/views/public/checkout-confirmation.blade.php` |
| Create | `app/Mail/OrderConfirmed.php` |
| Create | `resources/views/emails/order-confirmed.blade.php` |
