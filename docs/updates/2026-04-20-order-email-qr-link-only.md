## Task
Booking confirmation email: do not show the QR / check-in code in the email body; only after opening the confirmation link.

## File modified
- `resources/views/emails/order-confirmed.blade.php`

## What changed
- Removed the inline “Present at check-in” block that output `order.qr_code` in the email.
- Copy now directs the buyer to the confirmation page (same URL as the primary CTA) for the scannable QR code.
- Greeting text updated so it no longer promises the check-in code in the email.

## Notes
- The confirmation web page (`checkout.confirmation`) is unchanged; it still shows the QR for check-in.
