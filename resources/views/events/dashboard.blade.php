@extends('layouts.organizer')

@section('body_class', 'event-dashboard')

@section('title', $event->name.' • Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', $event->name)

@section('page_actions')
    @php
        $publishReadiness = $publishReadiness ?? ['is_ready' => true, 'blocking_reasons' => [], 'completed_checks' => []];
        $publishReady = (bool) ($publishReadiness['is_ready'] ?? true);
        $activeAttendees = (int) ($activeAttendees ?? 0);
        $canConfigureDashboard = (bool) ($canConfigureDashboard ?? false);
        $canViewOrdersDashboard = (bool) ($canViewOrdersDashboard ?? false);
        $canBrowseTicketCatalogDashboard = (bool) ($canBrowseTicketCatalogDashboard ?? false);
        $canDesignEventDashboard = (bool) ($canDesignEventDashboard ?? false);
        $canBrowseSeatPlannerDashboard = (bool) ($canBrowseSeatPlannerDashboard ?? false);
        $canBrowseSessionsDashboard = (bool) ($canBrowseSessionsDashboard ?? false);
        $canBrowseSpeakersDashboard = (bool) ($canBrowseSpeakersDashboard ?? false);
        $canViewTeamDashboard = (bool) ($canViewTeamDashboard ?? false);
        $modules = is_array($event->modules) ? $event->modules : [];
        $pretty = [
            'registration' => 'Ticketing & Registration',
            'fundraising' => 'Fundraising',
            'sessions' => 'Agenda & Sessions',
            'expo' => 'Expo',
            'networking' => 'Networking',
            'main_stage' => 'Main Stage',
            'analytics' => 'Analytics',
        ];

        $publicUrl = $event->publicUrl();
        $previewUrl = $event->previewUrl();
    @endphp

    <div class="dashboard-page-actions flex flex-wrap items-center gap-2 sm:gap-3">
        @if ($canViewOrdersDashboard)
            <span class="badge badge-published">
                Active Attendees: {{ $activeAttendees }}
            </span>
        @endif

        <a
            href="{{ $publicUrl }}"
            class="btn-ghost"
            target="_blank"
            rel="noopener noreferrer"
            title="{{ $publicUrl }}"
        >
            Public URL
        </a>

        <!-- <button
            type="button"
            class="btn-ghost"
            data-copy-text="{{ $publicUrl }}"
            onclick="(function(btn){ const t=btn.getAttribute('data-copy-text')||''; if(!t) return; navigator.clipboard?.writeText(t).then(()=>window.showToast?.('Public URL copied.', 'success')).catch(()=>window.showToast?.('Copy failed.', 'error')); })(this)"
        >
            Copy URL
        </button> -->

        <a href="{{ $previewUrl }}" class="btn-ghost">Preview</a>

        @if ($event->status !== 'published' && ($organizerPerm?->isOwner() ?? false))
            <form method="POST" action="{{ route('events.publish', $event) }}" class="inline">
                @csrf
                <button
                    type="submit"
                    class="btn-solid"
                    title="{{ $publishReady ? '' : 'Complete the checklist before publishing' }}"
                    @disabled(! $publishReady)
                    onclick="return confirm('Publish this event now?');"
                >
                    Publish
                </button>
            </form>
        @elseif ($event->status === 'published')
            <a
                href="{{ $event->publicUrl() }}"
                class="btn-solid"
            >
                View site
            </a>
        @endif
    </div>
@endsection

@section('content')
    @php
        $publishReadiness = $publishReadiness ?? ['is_ready' => true, 'blocking_reasons' => [], 'completed_checks' => []];
        $publishReady = (bool) ($publishReadiness['is_ready'] ?? true);
        $eventFormatLabels = [
            'in_person' => 'In person',
            'virtual' => 'Virtual',
            'hybrid' => 'Hybrid',
        ];
        $dashboardTeam = $dashboardTeam ?? ['roster' => [], 'access_count' => 0, 'pending_invite_count' => 0];
        $teamRoster = $dashboardTeam['roster'] ?? [];
        $teamAccessCount = (int) ($dashboardTeam['access_count'] ?? 0);
        $teamPendingInviteCount = (int) ($dashboardTeam['pending_invite_count'] ?? 0);
        $teamRosterMax = 8;
        $teamRosterVisible = array_slice($teamRoster, 0, $teamRosterMax);
        $teamRosterExtra = max(0, count($teamRoster) - $teamRosterMax);
        $organizerNameForDetails = trim((string) ($eventOrganizerDisplayName ?? ''));
    @endphp
    <div class="page-stack">
        {{-- HERO SECTION --}}
        <section class="dash-hero">
            <div class="dash-hero-grid">
                <div class="lg:col-span-2">
                    <p class="dash-hero-welcome">Welcome, {{ auth()->user()?->first_name ?? 'Organizer' }}</p>
                    @if ($event->status === 'published')
                        <h2 class="dash-hero-title">{{ __('Your event is live') }}</h2>
                        <p class="dash-hero-text">
                            {{ __('Registrations, orders, and your public site are active. Use the overview below and Preview when you want to check the attendee experience.') }}
                        </p>
                    @elseif ($event->status === 'ended')
                        <h2 class="dash-hero-title">{{ __('This event has ended') }}</h2>
                        <p class="dash-hero-text">
                            {{ __('Reporting and records stay available. You can still preview pages and review registrations from this dashboard.') }}
                        </p>
                    @elseif ($event->status === 'cancelled')
                        <h2 class="dash-hero-title">{{ __('This event was cancelled') }}</h2>
                        <p class="dash-hero-text">
                            {{ __('You can still review setup and historical data. Public registration is not expected to be active.') }}
                        </p>
                    @elseif ($publishReady)
                        <h2 class="dash-hero-title">{{ __('Ready to publish when you are') }}</h2>
                        <p class="dash-hero-text">
                            {{ __('Publishing checklist is complete. When you want the event public, use Publish (event owner). Preview your pages anytime.') }}
                        </p>
                    @else
                        <h2 class="dash-hero-title">{{ __('Finish setup before publishing') }}</h2>
                        <p class="dash-hero-text">
                            {{ __('Complete the publish readiness items below, then publish when you are ready. You can preview your event pages at any time.') }}
                        </p>
                    @endif

                    <div class="dash-hero-actions">
                        @if ($event->status !== 'published' && ($organizerPerm?->isOwner() ?? false))
                            <form method="POST" action="{{ route('events.publish', $event) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="btn-solid"
                                    title="{{ $publishReady ? '' : 'Complete the checklist before publishing' }}"
                                    @disabled(! $publishReady)
                                >
                                    Publish
                                </button>
                            </form>
                        @endif

                        <a href="{{ $event->previewUrl() }}" class="btn-ghost" target="_blank" rel="noopener noreferrer">
                            Preview event
                        </a>

                        @if ($canConfigureDashboard)
                            <a href="{{ route('events.details', $event) }}" class="btn-ghost">
                                Event details
                            </a>
                        @endif
                    </div>
                </div>

                <div class="dash-event-card">
                    <p class="dash-event-kicker">Event card</p>
                    <p class="dash-event-name">{{ $event->name }}</p>
                    <p class="dash-event-dates">
                        {{ optional($event->starts_at)->format('M j, Y g:i A') }} – {{ optional($event->ends_at)->format('M j, Y g:i A') }}
                    </p>
                </div>
            </div>
        </section>

        @if ($event->status !== 'published' && $canConfigureDashboard)
            <section class="section-card-compact">
                <h3 class="title-md">Publish readiness</h3>
                <p class="mt-1-sm-muted">All items must pass before you can publish this event.</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach (($publishReadiness['completed_checks'] ?? []) as $row)
                        <li class="flex flex-wrap items-start gap-2">
                            @if (! empty($row['ok']))
                                <span class="mt-0.5 text-green-600" aria-hidden="true">✓</span>
                            @else
                                <span class="mt-0.5 text-red-600" aria-hidden="true">✗</span>
                            @endif
                            @if (! empty($row['href']) && empty($row['ok']))
                                <a href="{{ $row['href'] }}" class="font-medium text-teal-700 underline-offset-2 hover:underline">{{ $row['label'] ?? '' }}</a>
                            @else
                                <span class="font-medium text-slate-800">{{ $row['label'] ?? '' }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if (! empty($publishReadiness['blocking_reasons']))
                    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                        <p class="font-semibold">Still needed</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($publishReadiness['blocking_reasons'] as $reason)
                                <li>{{ $reason }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif

        {{-- PLAN / USAGE --}}
        <section class="section-card-compact">
            <h3 class="title-md">Overview</h3>
            @if ($canViewOrdersDashboard)
                <p class="mt-1-sm-muted">Tickets sold, orders, and revenue for this event.</p>
            @else
                <p class="mt-1-sm-muted">You have dashboard access, but orders metrics require orders permissions.</p>
            @endif

            @php
                $available  = $seatStats['available'] ?? 0;
                $heldOnline = $seatStats['held_online'] ?? 0;
                $heldOffline = $seatStats['held_offline'] ?? 0;
                $sold       = $seatStats['sold'] ?? 0;
                $blocked    = $seatStats['blocked'] ?? 0;
                $heldTotal  = $heldOnline + $heldOffline;
                $totalSeats = $available + $heldOnline + $heldOffline + $sold + $blocked;
            @endphp

            @if ($canViewOrdersDashboard)
                <div class="dash-metrics">
                    <div class="metric-card">
                        <p class="metric-kicker">Tickets Sold</p>
                        <p class="metric-value">{{ number_format($ticketsSold ?? 0) }}</p>
                    </div>
                    <div class="metric-card">
                        <p class="metric-kicker">Orders</p>
                        <p class="metric-value">{{ number_format($totalAttendees ?? 0) }}</p>
                    </div>
                    <div class="metric-card">
                        <p class="metric-kicker">Gross Revenue</p>
                        <p class="metric-value">${{ number_format(($grossRevenueCents ?? 0) / 100, 2) }}</p>
                    </div>
                    @if ($heldTotal > 0)
                        <div class="metric-card">
                            <p class="metric-kicker">Held Seats</p>
                            <p class="metric-value">{{ number_format($heldTotal) }}</p>
                        </div>
                    @endif
                </div>
            @endif

            @if ($canViewOrdersDashboard && $totalSeats > 0)
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Seat Availability</p>
                    <div class="flex flex-wrap gap-4 text-sm">
                        <span class="text-slate-700">
                            <span class="font-semibold text-green-700">{{ number_format($available) }}</span>
                            <span class="text-slate-500"> available</span>
                        </span>
                        @if ($heldOnline > 0)
                            <span class="text-slate-700">
                                <span class="font-semibold text-amber-600">{{ number_format($heldOnline) }}</span>
                                <span class="text-slate-500"> held (online)</span>
                            </span>
                        @endif
                        @if ($heldOffline > 0)
                            <span class="text-slate-700">
                                <span class="font-semibold text-amber-600">{{ number_format($heldOffline) }}</span>
                                <span class="text-slate-500"> held (offline)</span>
                            </span>
                        @endif
                        <span class="text-slate-700">
                            <span class="font-semibold text-red-700">{{ number_format($sold) }}</span>
                            <span class="text-slate-500"> sold</span>
                        </span>
                        @if ($blocked > 0)
                            <span class="text-slate-700">
                                <span class="font-semibold text-slate-600">{{ number_format($blocked) }}</span>
                                <span class="text-slate-500"> blocked</span>
                            </span>
                        @endif
                        <span class="text-slate-500">of {{ number_format($totalSeats) }} total</span>
                    </div>
                </div>
            @endif
        </section>

        {{-- QUICK ACTIONS --}}
        <section class="section-card-compact">
            <h3 class="title-md">Event setup made easy</h3>
            <p class="mt-1-sm-muted">Quickly navigate to common pages by clicking the shortcuts below.</p>
            <div class="dash-shortcuts">
                @php
                    $mods = is_array($event->modules) ? array_values(array_unique(array_filter(array_map('strtolower', array_map('strval', $event->modules))))) : [];
                    $hasModuleConfig = count($mods) > 0;
                    $registrationEnabled = ! $hasModuleConfig || in_array('registration', $mods, true);
                @endphp

                @if ($registrationEnabled)
                    @if ($canBrowseTicketCatalogDashboard)
                        <a class="shortcut" href="{{ url('/organizer/events/' . $event->id . '/registration/tickets') }}">
                            <div class="shortcut-text">
                                <p class="shortcut-title">Ticket Types</p>
                                <p class="shortcut-desc">Create and manage ticket types with pricing for this event.</p>
                            </div>
                            <svg class="shortcut-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 18l6-6-6-6"/>
                            </svg>
                        </a>
                    @endif
                @else
                    <div class="shortcut shortcut--disabled" role="note" aria-label="{{ __('Not enabled for this event') }}" title="{{ __('Not enabled for this event') }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Ticket Types</p>
                            <p class="shortcut-desc">{{ __('Enable Registration in Event Details to configure tickets.') }}</p>
                        </div>
                    </div>
                @endif
                @if ($canDesignEventDashboard)
                    <a class="shortcut" href="{{ route('organizer.events.design', $event) }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Customize landing page</p>
                            <p class="shortcut-desc">About content, tabs, hero image.</p>
                        </div>
                        <svg class="shortcut-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </a>
                @endif
                @if (($event->event_format ?? '') !== 'virtual' && $canBrowseSeatPlannerDashboard)
                    <a class="shortcut" href="{{ route('events.seat-design', $event) }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Seat map designer</p>
                            <p class="shortcut-desc">Draw rows and tables; save and publish for buyers.</p>
                        </div>
                        <svg class="shortcut-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </a>
                @endif

                @php
                    $sessionsEnabled = ! $hasModuleConfig || in_array('sessions', $mods, true) || in_array('main_stage', $mods, true);
                @endphp
                @if ($sessionsEnabled && $canBrowseSessionsDashboard)
                    <a class="shortcut" href="{{ route('events.sessions.index', $event) }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Add Sessions</p>
                            <p class="shortcut-desc">Build your agenda with time slots, rooms, and capacity.</p>
                        </div>
                        <svg class="shortcut-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </a>

                    @if ($canBrowseSpeakersDashboard)
                        <a class="shortcut" href="{{ route('events.speakers.index', $event) }}">
                            <div class="shortcut-text">
                                <p class="shortcut-title">Add Speakers</p>
                                <p class="shortcut-desc">Create speaker profiles and link them to sessions.</p>
                            </div>
                            <svg class="shortcut-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 18l6-6-6-6"/>
                            </svg>
                        </a>
                    @endif
                @elseif (! $sessionsEnabled)
                    <div class="shortcut shortcut--disabled" role="note" aria-label="{{ __('Not enabled for this event') }}" title="{{ __('Not enabled for this event') }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Add Sessions</p>
                            <p class="shortcut-desc">{{ __('Enable Sessions in Event Details to use this module.') }}</p>
                        </div>
                    </div>
                    <div class="shortcut shortcut--disabled" role="note" aria-label="{{ __('Not enabled for this event') }}" title="{{ __('Not enabled for this event') }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Add Speakers</p>
                            <p class="shortcut-desc">{{ __('Enable Sessions in Event Details to use this module.') }}</p>
                        </div>
                    </div>
                @endif
                @if (! $canBrowseSessionsDashboard && ! $canBrowseSpeakersDashboard && $sessionsEnabled)
                    <div class="shortcut shortcut--disabled" role="note" aria-label="{{ __('You do not have permissions for sessions or speakers') }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Sessions & Speakers</p>
                            <p class="shortcut-desc">{{ __('You do not have permission to view sessions or speakers.') }}</p>
                        </div>
                    </div>
                @endif
                @if ((string) $event->organizer_id === (string) auth()->id())
                    <a class="shortcut" href="{{ route('organizer.events.settings.team', $event) }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Add team members</p>
                            <p class="shortcut-desc">Invite staff or event admins to help with this event.</p>
                        </div>
                        <svg class="shortcut-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                    </a>
                @else
                    <div class="shortcut shortcut--disabled" role="note" aria-label="{{ __('Only the event owner can manage team members') }}">
                        <div class="shortcut-text">
                            <p class="shortcut-title">Add team members</p>
                            <p class="shortcut-desc">{{ __('Only the event owner can invite team members.') }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- DETAILS + FEATURES --}}
        <div class="two-col">
            <section class="section-card-compact">
                <h3 class="title-md">Event details</h3>
                <div class="keyvals">
                    <div class="keyval">
                        <span class="keyval-key">Date & time</span>
                        <span class="keyval-val">
                            {{ optional($event->starts_at)->format('M j, Y g:i A') }} – {{ optional($event->ends_at)->format('M j, Y g:i A') }}
                        </span>
                    </div>
                    <div class="keyval">
                        <span class="keyval-key">Format</span>
                        <span class="keyval-val">{{ $event->event_format ? ($eventFormatLabels[$event->event_format] ?? $event->event_format) : '—' }}</span>
                    </div>
                    <div class="keyval">
                        <span class="keyval-key">Organizer</span>
                        <span class="keyval-val">{{ $organizerNameForDetails !== '' ? $organizerNameForDetails : '—' }}</span>
                    </div>
                    <div class="keyval">
                        <span class="keyval-key">Timezone</span>
                        <span class="keyval-val">{{ $event->timezone }}</span>
                    </div>
                </div>
            </section>

            <section class="section-card-compact">
                <h3 class="title-md">Event features</h3>
                <div class="feature-grid">
                    @foreach ($modules as $m)
                        <div class="feature-pill">
                            <span class="check-dot">✓</span>
                            <span class="option-title">{{ $pretty[$m] ?? $m }}</span>
                        </div>
                    @endforeach
                    @if (count($modules) === 0)
                        <p class="text-sm-muted">No modules enabled.</p>
                    @endif
                </div>
            </section>
        </div>

        {{-- REGISTRATION + TEAM --}}
        <div class="two-col">
            <section class="section-card-compact">
                <div class="row-between">
                    <h3 class="title-md">Registrations</h3>
                    @if ($canBrowseTicketCatalogDashboard)
                        <a class="link-primary" href="{{ url('/event/' . $event->id . '/ticket-types') }}">View</a>
                    @endif
                </div>
                @if ($canViewOrdersDashboard)
                    <div class="dash-reg-grid">
                        <div class="metric-card">
                            <p class="metric-kicker">Tickets Sold</p>
                            <p class="metric-value">{{ number_format($ticketsSold ?? 0) }}</p>
                        </div>
                        <div class="metric-card">
                            <p class="metric-kicker">Orders</p>
                            <p class="metric-value">{{ number_format($totalAttendees ?? 0) }}</p>
                        </div>
                        <div class="metric-card">
                            <p class="metric-kicker">Revenue</p>
                            <p class="metric-value">${{ number_format(($grossRevenueCents ?? 0) / 100, 2) }}</p>
                        </div>
                    </div>
                @else
                    <p class="text-sm-muted mt-1">{{ __('Orders and revenue cards are hidden because your role does not include orders access.') }}</p>
                @endif
            </section>

            <section class="section-card-compact">
                <div class="row-between">
                    <h3 class="title-md">Team members</h3>
                    @if ($canViewTeamDashboard)
                        <a class="link-primary" href="{{ route('organizer.events.settings.team', $event) }}">{{ __('Manage') }}</a>
                    @endif
                </div>
                <p class="text-sm-muted mt-1">
                    {{ trans_choice(':count person has access|:count people have access', $teamAccessCount, ['count' => $teamAccessCount]) }}
                    @if ($teamPendingInviteCount > 0)
                        <span class="block sm:inline sm:ml-1">{{ trans_choice(':count pending invite|:count pending invites', $teamPendingInviteCount, ['count' => $teamPendingInviteCount]) }}</span>
                    @endif
                </p>
                @if (count($teamRosterVisible) > 0)
                    <ul class="mt-3 space-y-2 text-sm text-slate-800">
                        @foreach ($teamRosterVisible as $row)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 border-b border-slate-100 pb-2 last:border-0 last:pb-0">
                                <span class="font-medium">{{ $row['name'] }}</span>
                                <span class="text-slate-500">{{ $row['role'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($teamRosterExtra > 0)
                        <p class="mt-2 text-xs text-slate-500">{{ __('And :count more…', ['count' => $teamRosterExtra]) }}</p>
                    @endif
                @endif
                @if ($canViewTeamDashboard)
                    <p class="text-sm-muted mt-3">{{ __('Invite people to help with check-in, orders, and event setup (based on their role).') }}</p>
                @else
                    <p class="text-sm-muted mt-3">{{ __('Team invitations are managed by the event owner.') }}</p>
                @endif
            </section>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const targetUrl = @json(url('/organizer/events/' . $event->id . '/registration/tickets'));
            const shortcuts = document.querySelectorAll('.dash-shortcuts a.shortcut');

            shortcuts.forEach(function (a) {
                const titleEl = a.querySelector('.shortcut-title');
                const title = (titleEl && titleEl.textContent ? titleEl.textContent : '').trim();
                if (title !== 'Ticket Types') return;

                // Capture-phase listener to beat any bubbling handlers elsewhere.
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') {
                        e.stopImmediatePropagation();
                    }
                    window.location.href = targetUrl;
                }, true);
            });
        });
    </script>
@endsection

