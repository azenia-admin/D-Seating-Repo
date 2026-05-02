<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Ticket QR Code</title>
</head>
<body style="margin:0;padding:24px;background:#f9fafb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#0d9488;color:#ffffff;padding:20px 22px;">
                            <h1 style="margin:0;font-size:22px;line-height:1.2;">Your Ticket</h1>
                            <p style="margin:8px 0 0;font-size:13px;opacity:.92;">{{ $order->event?->name ?? 'Event' }} · Order {{ $order->order_number }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px;">
                            <p style="margin:0 0 12px;font-size:15px;">Hi {{ $attendee->first_name ?: 'Attendee' }},</p>
                            <p style="margin:0 0 18px;font-size:14px;color:#4b5563;">Your registration is confirmed. Show this QR code at check-in.</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0fdfa;border:1px solid #ccfbf1;border-radius:10px;margin-bottom:18px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <p style="margin:0 0 6px;font-size:13px;"><strong>Attendee</strong> — {{ trim(($attendee->first_name ?? '').' '.($attendee->last_name ?? '')) }}</p>
                                        @if ($line)
                                            <p style="margin:0 0 6px;font-size:13px;"><strong>Ticket</strong> — {{ $line->ticket_name_snapshot }}</p>
                                        @endif
                                        @if ($attendee->seat)
                                            <p style="margin:0;font-size:13px;"><strong>Seat</strong> — {{ ($line && trim((string) ($line->seat_title_snapshot ?? '')) !== '') ? trim((string) $line->seat_title_snapshot) : ($seatLabels[$attendee->seat->id] ?? $attendee->seat->seat_ref) }}</p>
                                        @endif
                                        @if ($attendee->hasVirtualLink())
                                            <p style="margin:8px 0 0;font-size:13px;">
                                                <strong>Join online</strong> —
                                                <a href="{{ $attendee->virtual_link }}" style="color:#0d9488;font-weight:600;">{{ $attendee->virtual_link }}</a>
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <div style="text-align:center;padding:8px 0 6px;">
                                @if (!empty($qrImageUrl))
                                    <img src="{{ $qrImageUrl }}"
                                         width="220"
                                         height="220"
                                         alt="Ticket QR code"
                                         style="display:block;margin:0 auto 12px;border:1px solid #e5e7eb;border-radius:10px;">
                                    <p style="margin:0;font-family:ui-monospace,Consolas,monospace;font-size:13px;word-break:break-all;">{{ $order->qr_code }}</p>
                                @elseif ($qrInline)
                                    <img src="{{ $message->embedData($qrInline['body'], $qrInline['filename'], $qrInline['mime']) }}"
                                         width="220"
                                         height="220"
                                         alt="Ticket QR code"
                                         style="display:block;margin:0 auto 12px;border:1px solid #e5e7eb;border-radius:10px;">
                                    <p style="margin:0;font-family:ui-monospace,Consolas,monospace;font-size:13px;word-break:break-all;">{{ $order->qr_code }}</p>
                                @else
                                    <p style="margin:0;font-size:13px;color:#4b5563;">QR code is unavailable right now. Use order {{ $order->order_number }} at check-in.</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 22px;border-top:1px solid #e5e7eb;color:#6b7280;font-size:12px;text-align:center;">
                            You received this from {{ $appName }} because your email was added as an attendee.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

