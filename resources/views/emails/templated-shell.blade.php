{{--
  Wrapper for organizer-editable HTML bodies (transactional mail).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Message' }}</title>
    <style type="text/css">
        body { margin: 0; padding: 0; background-color: #f9fafb; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #111827; font-size: 15px; line-height: 1.55; }
        a { color: #0d9488; font-weight: 600; text-decoration: none; }
        a:hover { color: #0f766e; text-decoration: underline; }
        .preheader { display: none !important; visibility: hidden; opacity: 0; height: 0; width: 0; overflow: hidden; mso-hide: all; }
    </style>
</head>
<body>
@if (! empty($preheader))
    <span class="preheader">{{ $preheader }}</span>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f9fafb;">
    <tr>
        <td align="center" style="padding: 28px 16px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">
                <tr>
                    <td style="padding:0 0 12px 16px;border-left:4px solid #0d9488;">
                        <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#0d9488;">
                            {{ $appName }}
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;padding:28px;text-align:left;">
                        {!! $innerHtml !!}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
