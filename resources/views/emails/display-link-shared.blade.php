@php
    $eventName = $event->name ?? __('Event');
    $label = trim((string) ($displayLink->label ?? ''));
    $appName = config('app.name', 'Seating');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Limited display link') }}</title>
</head>
<body style="margin:0;padding:24px;background:#f9fafb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#0d9488;color:#ffffff;padding:20px 22px;">
                            <h1 style="margin:0;font-size:22px;line-height:1.2;">{{ __('Limited display link') }}</h1>
                            <p style="margin:8px 0 0;font-size:13px;opacity:.92;">{{ e($eventName) }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px;">
                            <p style="margin:0 0 12px;font-size:15px;">{{ __('Hello,') }}</p>
                            <p style="margin:0 0 18px;font-size:14px;color:#4b5563;">
                                {{ __('You have been sent a link to view selected ticket options for this event on the public registration page.') }}
                            </p>

                            @if ($label !== '')
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0fdfa;border:1px solid #ccfbf1;border-radius:10px;margin-bottom:18px;">
                                    <tr>
                                        <td style="padding:14px 16px;">
                                            <p style="margin:0;font-size:13px;"><strong>{{ __('Link label') }}</strong> — {{ e($label) }}</p>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <div style="text-align:center;padding:6px 0 18px;">
                                <a href="{{ $publicUrl }}"
                                   style="display:inline-block;background:#0d9488;color:#ffffff;font-size:15px;font-weight:600;text-decoration:none;padding:12px 22px;border-radius:10px;">
                                    {{ __('View ticket options') }}
                                </a>
                            </div>

                            <p style="margin:0 0 8px;font-size:12px;color:#6b7280;text-align:center;">{{ __('Or copy this link:') }}</p>
                            <p style="margin:0;font-family:ui-monospace,Consolas,monospace;font-size:12px;color:#374151;word-break:break-all;text-align:center;line-height:1.45;">
                                <a href="{{ $publicUrl }}" style="color:#0d9488;font-weight:600;text-decoration:none;">{{ $publicUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 22px;border-top:1px solid #e5e7eb;color:#6b7280;font-size:12px;text-align:center;">
                            {{ __('You received this from :app because an organizer shared a limited display link with you.', ['app' => e($appName)]) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
