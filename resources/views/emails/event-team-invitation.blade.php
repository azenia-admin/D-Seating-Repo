@php
    $eventName = $event->name ?? __('Event');
    $appName = $appName ?? config('app.name', 'Seating');
    $customRoleName = $eventTeamMember->eventRole?->name;
    $roleLabel = $customRoleName
        ?: ($eventTeamMember->role === \App\Models\EventTeamMember::ROLE_EVENT_ADMIN
            ? __('Event admin')
            : __('Event staff'));
    $inviteeName = trim((string) (($eventTeamMember->invite_first_name ?? '').' '.($eventTeamMember->invite_last_name ?? '')));
    $inviteeGreeting = $inviteeName !== '' ? $inviteeName : __('there');
    $inviterName = $eventTeamMember->invitedByUser?->name;
    $inviteNote = trim((string) ($eventTeamMember->invite_note ?? ''));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Event team invitation') }}</title>
</head>
<body style="margin:0;padding:24px;background:#f9fafb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#0d9488;color:#ffffff;padding:20px 22px;">
                            <h1 style="margin:0;font-size:22px;line-height:1.2;">{{ __('You are invited to the team') }}</h1>
                            <p style="margin:8px 0 0;font-size:13px;opacity:.92;">{{ e($eventName) }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px;">
                            <p style="margin:0 0 12px;font-size:15px;">{{ __('Hello :name,', ['name' => e($inviteeGreeting)]) }}</p>
                            <p style="margin:0 0 18px;font-size:14px;color:#4b5563;line-height:1.55;">
                                {{ __('You have been invited to join the event team for :event as :role.', ['event' => e($eventName), 'role' => e($roleLabel)]) }}
                                @if ($inviterName)
                                    {{ __('This invitation was sent by :inviter.', ['inviter' => e($inviterName)]) }}
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0fdfa;border:1px solid #ccfbf1;border-radius:10px;margin-bottom:18px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <p style="margin:0 0 8px;font-size:13px;color:#115e59;">
                                            <strong>{{ __('Event') }}</strong> — {{ e($eventName) }}
                                        </p>
                                        <p style="margin:0;font-size:13px;color:#115e59;">
                                            <strong>{{ __('Role') }}</strong> — {{ e($roleLabel) }}
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            @if ($inviteNote !== '')
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:18px;">
                                    <tr>
                                        <td style="padding:14px 16px;">
                                            <p style="margin:0 0 8px;font-size:13px;color:#111827;">
                                                <strong>{{ __('Message from organizer') }}</strong>
                                            </p>
                                            <p style="margin:0;font-size:13px;color:#4b5563;line-height:1.55;white-space:pre-wrap;">{{ e($inviteNote) }}</p>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <div style="text-align:center;padding:6px 0 18px;">
                                <a href="{{ $acceptUrl }}"
                                   style="display:inline-block;background:#0d9488;color:#ffffff;font-size:15px;font-weight:600;text-decoration:none;padding:12px 22px;border-radius:10px;">
                                    {{ __('Accept invitation') }}
                                </a>
                            </div>

                            <p style="margin:0 0 10px;font-size:13px;color:#374151;line-height:1.55;">
                                <strong>{{ __('What happens next?') }}</strong><br>
                                {{ __('After accepting, this event will appear in your organizer workspace with access based on your assigned role.') }}
                            </p>

                            <p style="margin:0 0 8px;font-size:12px;color:#6b7280;text-align:center;">{{ __('Or copy this link:') }}</p>
                            <p style="margin:0;font-family:ui-monospace,Consolas,monospace;font-size:12px;color:#374151;word-break:break-all;text-align:center;line-height:1.45;">
                                <a href="{{ $acceptUrl }}" style="color:#0d9488;font-weight:600;text-decoration:none;">{{ $acceptUrl }}</a>
                            </p>

                            <p style="margin:20px 0 0;font-size:12px;color:#6b7280;text-align:center;line-height:1.45;">
                                {{ __('This link expires in 7 days. If you did not expect this email, you can ignore it.') }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 22px;border-top:1px solid #e5e7eb;color:#6b7280;font-size:12px;text-align:center;">
                            {{ __('You received this from :app because an event organizer invited you.', ['app' => e($appName)]) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
