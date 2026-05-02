{{--
  Booking confirmation — matches public-flow palette (:root tokens in app.css).
  Inline-friendly: table layout + embedded styles for common mail clients.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $order->status === 'pending_payment' ? 'Booking pending payment' : 'Booking confirmed' }}</title>
    <style type="text/css">
        /* Design tokens (mirror resources/css/app.css :root) */
        body {
            margin: 0;
            padding: 0;
            background-color: #f9fafb;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #111827;
            font-size: 15px;
            line-height: 1.55;
            -webkit-text-size-adjust: 100%;
        }
        a { color: #0d9488; font-weight: 600; text-decoration: none; }
        a:hover { color: #0f766e; text-decoration: underline; }
        .preheader {
            display: none !important;
            visibility: hidden;
            opacity: 0;
            color: transparent;
            height: 0;
            width: 0;
            max-height: 0;
            max-width: 0;
            overflow: hidden;
            mso-hide: all;
        }
        @media only screen and (max-width: 620px) {
            .wrapper { width: 100% !important; padding: 16px !important; }
            .inner { padding: 20px !important; }
        }
    </style>
</head>
<body>
<span class="preheader">
    @if ($order->status === 'pending_payment')
        Your booking for {{ $order->event?->name ?? 'your event' }} is pending payment. Order {{ $order->order_number }}.
    @else
        Your booking for {{ $order->event?->name ?? 'your event' }} is confirmed. Order {{ $order->order_number }}.
    @endif
</span>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f9fafb;">
    <tr>
        <td align="center" style="padding: 28px 16px;">
            <table role="presentation" class="wrapper" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

                {{-- Brand strip --}}
                <tr>
                    <td style="padding:0 0 12px 16px;border-left:4px solid #0d9488;">
                        <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#0d9488;">
                            {{ $appName }}
                        </p>
                    </td>
                </tr>

                {{-- Card --}}
                <tr>
                    <td style="background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.06);">

                        {{-- Header band --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0d9488;">
                            <tr>
                                <td class="inner" style="padding:28px 28px;text-align:center;">
                                    <p style="margin:0 0 8px;font-size:28px;line-height:1;color:#ffffff;">✓</p>
                                    <h1 style="margin:0;font-size:22px;font-weight:700;letter-spacing:-0.02em;color:#ffffff;">
                                        @if ($order->status === 'pending_payment')
                                            Booking pending payment
                                        @else
                                            Booking confirmed
                                        @endif
                                    </h1>
                                    <p style="margin:10px 0 0;font-size:14px;color:rgba(255,255,255,0.9);">
                                        Order <span style="font-family:ui-monospace,monospace;font-weight:600;">{{ $order->order_number }}</span>
                                        @if ($order->event)
                                            <span style="opacity:0.85;"> · {{ $order->event->name }}</span>
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        </table>

                        <div class="inner" style="padding:28px 28px 24px;">

                            @if ($order->buyer)
                                <p style="margin:0 0 8px;color:#111827;">Hi {{ $order->buyer->first_name }},</p>
                                <p style="margin:0 0 22px;color:#4b5563;">Thanks for your booking. Below are your details and check-in QR code.</p>
                            @else
                                <p style="margin:0 0 22px;color:#4b5563;">Your booking is confirmed. Below are your details and check-in QR code.</p>
                            @endif

                            {{-- Meta panel --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0fdfa;border:1px solid #ccfbf1;border-radius:12px;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        @if ($order->event)
                                            <p style="margin:0 0 6px;font-size:13px;color:#4b5563;"><strong style="color:#111827;">Event</strong> — {{ $order->event->name }}</p>
                                            @if ($order->event->starts_at)
                                                <p style="margin:0 0 6px;font-size:13px;color:#4b5563;">
                                                    <strong style="color:#111827;">When</strong> —
                                                    {{ $order->event->starts_at->format('l, F j, Y \a\t g:i A') }} ({{ $order->event->timezone }})
                                                </p>
                                            @endif
                                            @if ($order->event->location_name)
                                                <p style="margin:0 0 6px;font-size:13px;color:#4b5563;"><strong style="color:#111827;">Venue</strong> — {{ $order->event->location_name }}</p>
                                            @endif
                                        @endif
                                        <p style="margin:0 0 6px;font-size:13px;color:#4b5563;">
                                            <strong style="color:#111827;">Payment</strong> —
                                            @if ($order->status === 'free')
                                                Free registration
                                            @elseif ($order->status === 'pending_payment')
                                                Pending payment ({{ strtoupper((string) ($order->payment_method ?? '')) }})
                                            @else
                                                Paid
                                            @endif
                                        </p>
                                        @if ($order->buyer)
                                            <p style="margin:0;font-size:13px;color:#4b5563;">
                                                <strong style="color:#111827;">Booked as</strong> —
                                                {{ $order->buyer->first_name }} {{ $order->buyer->last_name }} · {{ $order->buyer->email }}
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            @if ($order->status === 'pending_payment')
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;margin-bottom:24px;">
                                    <tr>
                                        <td style="padding:16px 18px;">
                                            <p style="margin:0 0 6px;font-size:13px;color:#4b5563;">
                                                <strong style="color:#111827;">Next step</strong> — Complete payment to finalize your booking.
                                            </p>
                                            <p style="margin:0;font-size:13px;color:#4b5563;">
                                                Payment method: <strong style="color:#111827;">{{ strtoupper((string) ($order->payment_method ?? '')) }}</strong>
                                                @if ($order->expires_at)
                                                    <span style="color:#6b7280;"> · Hold expires {{ $order->expires_at->diffForHumans() }}</span>
                                                @endif
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <h2 style="margin:0 0 12px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;">
                                Seats booked
                            </h2>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                                <thead>
                                    <tr style="background:#f0fdfa;">
                                        <th align="left" style="padding:10px 12px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;border-bottom:1px solid #e5e7eb;">Seat</th>
                                        <th align="left" style="padding:10px 12px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;border-bottom:1px solid #e5e7eb;">Category</th>
                                        <th align="right" style="padding:10px 12px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;border-bottom:1px solid #e5e7eb;">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $seatLines = $order->lines->filter(fn ($l) => $l->seat_id !== null);
                                        $gaLines = $order->lines->filter(fn ($l) => $l->seat_id === null)->groupBy('ticket_type_id');
                                    @endphp

                                    @foreach ($seatLines as $line)
                                        <tr>
                                            <td style="padding:12px;font-size:14px;color:#111827;border-bottom:1px solid #e5e7eb;">
                                                {{ $line->seat ? (trim((string) ($line->seat_title_snapshot ?? '')) !== '' ? trim((string) $line->seat_title_snapshot) : ($seatLabels[$line->seat->id] ?? $line->seat->seat_ref)) : '—' }}
                                            </td>
                                            <td style="padding:12px;font-size:14px;color:#4b5563;border-bottom:1px solid #e5e7eb;">
                                                {{ $line->seat?->ticketType?->name ?? $line->ticket_name_snapshot }}
                                            </td>
                                            <td align="right" style="padding:12px;font-size:14px;font-weight:600;color:#111827;border-bottom:1px solid #e5e7eb;white-space:nowrap;">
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
                                            <td style="padding:12px;font-size:14px;color:#111827;border-bottom:1px solid #e5e7eb;">
                                                General admission × {{ $qty }}
                                            </td>
                                            <td style="padding:12px;font-size:14px;color:#4b5563;border-bottom:1px solid #e5e7eb;">
                                                {{ $first->ticket_name_snapshot }}
                                            </td>
                                            <td align="right" style="padding:12px;font-size:14px;font-weight:600;color:#111827;border-bottom:1px solid #e5e7eb;white-space:nowrap;">
                                                @if ($lineTotal === 0)
                                                    Free
                                                @else
                                                    ${{ number_format($lineTotal / 100, 2) }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td colspan="2" style="padding:14px 12px 8px;font-size:15px;font-weight:700;color:#111827;">Total</td>
                                        <td align="right" style="padding:14px 12px 8px;font-size:15px;font-weight:700;color:#111827;white-space:nowrap;">
                                            @if ($order->total_cents === 0)
                                                Free
                                            @else
                                                ${{ number_format($order->total_cents / 100, 2) }}
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            @php
                                $virtualJoinRows = $order->lines
                                    ->where('status', 'active')
                                    ->filter(function ($l) {
                                        $a = $l->attendee;
                                        return $a && $a->isVirtual() && $a->hasVirtualLink();
                                    });
                            @endphp
                            @if ($virtualJoinRows->isNotEmpty())
                                <h2 style="margin:28px 0 12px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;">
                                    Online access
                                </h2>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;margin-bottom:24px;">
                                    <tr>
                                        <td style="padding:16px 18px;">
                                            @foreach ($virtualJoinRows as $vline)
                                                @php $va = $vline->attendee; @endphp
                                                <p style="margin:0 0 12px;font-size:14px;color:#111827;line-height:1.5;">
                                                    <strong>{{ $vline->ticket_name_snapshot }}</strong>
                                                    @if (trim(($va->first_name ?? '').' '.($va->last_name ?? '')) !== '')
                                                        <span style="color:#6b7280;"> — {{ trim($va->first_name.' '.$va->last_name) }}</span>
                                                    @endif
                                                    <br>
                                                    <a href="{{ $va->virtual_link }}" style="color:#0d9488;font-weight:600;word-break:break-all;">{{ $va->virtual_link }}</a>
                                                </p>
                                            @endforeach
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <h2 style="margin:28px 0 12px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;">
                                Check-in
                            </h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fafafa;border:1px solid #e5e7eb;border-radius:12px;">
                                <tr>
                                    <td align="center" style="padding:20px 18px;">
                                        @if (!empty($qrImageUrl))
                                            <img src="{{ $qrImageUrl }}"
                                                 width="220"
                                                 height="220"
                                                 alt="Check-in QR code"
                                                 style="display:block;margin:0 auto 14px;border:1px solid #e5e7eb;border-radius:12px;">
                                            <p style="margin:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.04em;">Code</p>
                                            <p style="margin:0 0 14px;font-family:ui-monospace,Consolas,monospace;font-size:15px;font-weight:600;color:#111827;word-break:break-all;">
                                                {{ $order->qr_code }}
                                            </p>
                                            <p style="margin:0;font-size:13px;color:#4b5563;line-height:1.5;">
                                                Present this QR code or the code above at the venue for check-in.
                                            </p>
                                        @elseif ($qrInline)
                                            <img src="{{ $message->embedData($qrInline['body'], $qrInline['filename'], $qrInline['mime']) }}"
                                                 width="220"
                                                 height="220"
                                                 alt="Check-in QR code"
                                                 style="display:block;margin:0 auto 14px;border:1px solid #e5e7eb;border-radius:12px;">
                                            <p style="margin:0 0 8px;font-size:12px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.04em;">Code</p>
                                            <p style="margin:0 0 14px;font-family:ui-monospace,Consolas,monospace;font-size:15px;font-weight:600;color:#111827;word-break:break-all;">
                                                {{ $order->qr_code }}
                                            </p>
                                            <p style="margin:0;font-size:13px;color:#4b5563;line-height:1.5;">
                                                Present this QR code or the code above at the venue for check-in.
                                            </p>
                                        @else
                                            <p style="margin:0;font-size:13px;color:#4b5563;line-height:1.5;">
                                                Your check-in QR code will appear here once your booking is complete.
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                        </div>

                        {{-- Footer --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e5e7eb;">
                            <tr>
                                <td style="padding:20px 28px;text-align:center;">
                                    @if (! empty($organizerTaxId))
                                        <p style="margin:0 0 10px;font-size:12px;color:#4b5563;line-height:1.5;">
                                            <strong style="color:#111827;">{{ __('Organiser tax ID') }}</strong> — {{ $organizerTaxId }}
                                        </p>
                                    @endif
                                    <p style="margin:0;font-size:12px;color:#6b7280;line-height:1.5;">
                                        Questions? Contact the event organiser.<br>
                                        You received this because you completed a booking with {{ $appName }}.
                                    </p>
                                </td>
                            </tr>
                        </table>

                    </td>
                </tr>

                <tr>
                    <td style="padding:16px 8px 0;text-align:center;">
                        <p style="margin:0;font-size:11px;color:#9ca3af;">
                            &copy; {{ date('Y') }} {{ $appName }}
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
