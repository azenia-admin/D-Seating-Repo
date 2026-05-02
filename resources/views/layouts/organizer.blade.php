<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Events')</title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])
</head>
@php
    $toastSuccess = session('toast_success') ?? session('success');
    $toastError = session('toast_error');
    $toastWarning = session('toast_warning');
@endphp
<body
    class="org-body @yield('body_class')"
    {!! $toastSuccess ? 'data-admin-toast-success="'.e($toastSuccess).'"' : '' !!}
    {!! $toastError ? 'data-admin-toast-error="'.e($toastError).'"' : '' !!}
    {!! $toastWarning ? 'data-admin-toast-warning="'.e($toastWarning).'"' : '' !!}
>

<div class="org-shell">
    <div class="org-container">
        {{-- Left sidebar --}}
        <aside id="org-sidebar" class="org-sidebar" aria-label="Organizer navigation">
            <div class="org-sidebar-top">
                <a href="{{ route('organizer.dashboard') }}" class="org-sidebar-logo">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <span class="org-sidebar-role">Organizer</span>
            </div>

            <nav class="org-nav" aria-label="Sidebar navigation">
                    @php
                        $userId = auth()->id();
                        $accessibleEventsQuery = \App\Models\Event::query()
                            ->where(function ($q) use ($userId): void {
                                $q->where('organizer_id', $userId)
                                    ->orWhereIn('id', function ($sub) use ($userId): void {
                                        $sub->select('event_id')
                                            ->from('event_team_members')
                                            ->where('user_id', $userId)
                                            ->whereNotNull('accepted_at')
                                            ->whereNull('revoked_at');
                                    });
                            });
                        $accessibleEvents = (clone $accessibleEventsQuery)
                            ->orderByDesc('created_at')
                            ->get(['id', 'name', 'starts_at', 'created_at', 'organizer_id', 'modules']);
                        $hasAnyEvent = $accessibleEvents->isNotEmpty();

                        $currentEvent = request()->route('event');
                        if (is_string($currentEvent) && $currentEvent !== '') {
                            $currentEvent = \App\Models\Event::find($currentEvent);
                        }
                        // If we are not on an /events/{event}/... route, still allow
                        // event-specific sidebar sections to be clickable by falling back
                        // to an accessible event. Prefer one the user **owns** so team-only
                        // memberships (limited custom roles) do not shrink the nav for owners.
                        if (!($currentEvent instanceof \App\Models\Event) && $hasAnyEvent) {
                            $ownedNavEvent = $accessibleEvents->first(function ($ev) use ($userId): bool {
                                return (string) ($ev->organizer_id ?? '') === (string) $userId;
                            });
                            $currentEvent = $ownedNavEvent ?? $accessibleEvents->first();
                        }
                        $hasCurrentEvent = $currentEvent instanceof \App\Models\Event;
                        $currentRoute = request()->route();
                        $currentRouteName = $currentRoute?->getName();
                        $currentRouteParamNames = $currentRoute?->parameterNames() ?? [];
                        $canKeepRouteWhenSwitchingEvent = is_string($currentRouteName)
                            && in_array('event', $currentRouteParamNames, true)
                            && count($currentRouteParamNames) === 1;
                        $eventTs = static function ($ev): ?int {
                            $startsAt = $ev->starts_at ?? null;
                            if ($startsAt instanceof \Carbon\CarbonInterface) {
                                return $startsAt->getTimestamp();
                            }
                            if (is_string($startsAt) && trim($startsAt) !== '') {
                                $ts = strtotime($startsAt);
                                return $ts === false ? null : $ts;
                            }
                            return null;
                        };
                        $nowTs = now()->getTimestamp();
                        $upcomingEvents = $accessibleEvents
                            ->filter(fn ($ev) => ($eventTs($ev) ?? $nowTs) >= $nowTs)
                            ->sortBy(fn ($ev) => $eventTs($ev) ?? PHP_INT_MAX)
                            ->values();
                        $pastEvents = $accessibleEvents
                            ->filter(fn ($ev) => ($eventTs($ev) ?? $nowTs) < $nowTs)
                            ->sortByDesc(fn ($ev) => $eventTs($ev) ?? 0)
                            ->values();
                        $enabledModules = $hasCurrentEvent && is_array($currentEvent->modules) ? array_map('strval', $currentEvent->modules) : [];
                        $enabledModules = array_values(array_unique(array_filter(array_map('strtolower', $enabledModules))));
                        $gateUser = auth()->user();
                        $canConfigureEvent = ! $hasCurrentEvent
                            || ! ($gateUser instanceof \App\Models\User)
                            || \Illuminate\Support\Facades\Gate::forUser($gateUser)->allows('configure', $currentEvent);
                        $isEventOwnerNav = ! $hasCurrentEvent
                            || ! ($gateUser instanceof \App\Models\User)
                            || (string) $currentEvent->organizer_id === (string) $gateUser->id;
                        $canBrowseEventSetup = ! $hasCurrentEvent
                            || ! ($gateUser instanceof \App\Models\User)
                            || \Illuminate\Support\Facades\Gate::forUser($gateUser)->allows('browseEventSetup', $currentEvent);
                        $gateForCurrentEvent = ($hasCurrentEvent && $gateUser instanceof \App\Models\User)
                            ? \Illuminate\Support\Facades\Gate::forUser($gateUser)
                            : null;
                        $canManageSettings = $hasCurrentEvent
                            && $gateUser instanceof \App\Models\User
                            && ($gateForCurrentEvent?->allows('manageSettings', $currentEvent) ?? false);
                        $organizerPermForNav = ($hasCurrentEvent && $gateUser instanceof \App\Models\User)
                            ? new \App\Support\OrganizerPermissionBag(
                                $currentEvent,
                                $gateUser,
                                (string) $currentEvent->organizer_id === (string) $gateUser->id,
                            )
                            : null;
                        // Promo hub: must match EventPolicy::browseRegistrationPromoHub (no broad "configure" shortcut).
                        $canBrowseRegistrationPromoHub = ! $hasCurrentEvent
                            || ! ($gateUser instanceof \App\Models\User)
                            || ($gateForCurrentEvent?->allows('browseRegistrationPromoHub', $currentEvent) ?? false);
                        $canBrowseTicketCatalogNav = ! $hasCurrentEvent
                            || ! ($gateUser instanceof \App\Models\User)
                            || ($gateForCurrentEvent?->allows('browseTicketCatalog', $currentEvent) ?? false);
                        $canBrowseEmailTemplatesNav = ! $hasCurrentEvent
                            || ! ($gateUser instanceof \App\Models\User)
                            || $gateForCurrentEvent->allows('browseEmailTemplates', $currentEvent);
                        $routeEventRaw = request()->route('event');
                        if (is_string($routeEventRaw) && $routeEventRaw !== '') {
                            $routeEventRaw = \App\Models\Event::find($routeEventRaw);
                        }
                        $organizerPerm = ($routeEventRaw instanceof \App\Models\Event && $gateUser instanceof \App\Models\User)
                            ? new \App\Support\OrganizerPermissionBag(
                                $routeEventRaw,
                                $gateUser,
                                (string) $routeEventRaw->organizer_id === (string) $gateUser->id,
                            )
                            : $organizerPermForNav;

                        $nav = [
                            ['label' => 'Dashboard', 'route' => 'organizer.dashboard', 'icon' => 'grid'],
                            ['label' => 'Events', 'route' => 'organizer.events.index', 'icon' => 'calendar'],
                        ];
                        $hasModuleConfig = count($enabledModules) > 0;
                        $moduleEnabled = function (string $key) use ($enabledModules, $hasModuleConfig): bool {
                            return ! $hasModuleConfig || in_array(strtolower($key), $enabledModules, true);
                        };
                        $eventNav = [
                            ['label' => 'Analytics', 'route' => 'organizer.analytics', 'icon' => 'chart'],
                            // IMPORTANT: use the current {event} context when available. The legacy shortcut route
                            // (organizer.events.details) always redirects to the first accessible event.
                            ['label' => 'Event Details', 'route' => $hasCurrentEvent ? 'organizer.events.edit' : 'organizer.events.details', 'icon' => 'info'],
                            ['label' => 'Event Design', 'route' => $hasCurrentEvent ? 'organizer.events.design' : null, 'icon' => 'palette'],
                            ['label' => 'Registration', 'route' => $hasCurrentEvent ? 'organizer.events.registration.tickets' : null, 'icon' => 'ticket'],
                            ['label' => 'Attendees', 'route' => $hasCurrentEvent ? 'organizer.events.attendees.orders' : null, 'icon' => 'users'],
                            ['label' => 'Settings', 'route' => $hasCurrentEvent ? 'organizer.events.settings.team' : null, 'icon' => 'cog'],
                        ];

                        // Hide module sections when event has explicit module selections.
                        if ($hasCurrentEvent && $hasModuleConfig) {
                            $eventNav = array_values(array_filter($eventNav, function (array $row) use ($moduleEnabled): bool {
                                $label = (string) ($row['label'] ?? '');

                                return match ($label) {
                                    'Registration', 'Attendees' => $moduleEnabled('registration'),
                                    'Analytics' => $moduleEnabled('analytics'),
                                    default => true,
                                };
                            }));
                        }

                        $registrationNav = [];
                        if ($hasCurrentEvent && $moduleEnabled('registration')) {
                            if ($canBrowseTicketCatalogNav) {
                                $registrationNav[] = ['label' => 'Set Up Tickets', 'route' => 'organizer.events.registration.tickets'];
                            }
                            if ($canBrowseRegistrationPromoHub) {
                                $registrationNav[] = ['label' => 'Discount & Access Codes', 'route' => 'organizer.events.registration.discountCodes'];
                            }
                            if ($canBrowseEmailTemplatesNav) {
                                $registrationNav[] = ['label' => 'Confirmation & Reminders', 'route' => 'organizer.events.registration.confirmation'];
                            }
                        }

                        $attendeesNav = [];
                        if ($hasCurrentEvent && $moduleEnabled('registration') && $gateUser instanceof \App\Models\User) {
                            if ($gateForCurrentEvent?->allows('viewOrders', $currentEvent) ?? false) {
                                $attendeesNav[] = ['label' => 'Orders', 'route' => 'organizer.events.attendees.orders'];
                            }
                            if ($gateForCurrentEvent?->allows('addManualAttendees', $currentEvent) ?? false) {
                                $attendeesNav[] = ['label' => 'Add Attendees', 'route' => 'organizer.events.attendees.add'];
                            }
                            if ($gateForCurrentEvent?->allows('checkInAttendees', $currentEvent) ?? false) {
                                $attendeesNav[] = ['label' => 'Check In Attendees', 'route' => 'organizer.events.attendees.checkin'];
                            }
                            if ($gateForCurrentEvent?->allows('browseAttendeeManagement', $currentEvent) ?? false) {
                                $attendeesNav[] = ['label' => 'Attendee Management', 'route' => 'organizer.events.attendees.management'];
                            }
                        }

                        $settingsNav = [];
                        if ($hasCurrentEvent) {
                            if ($isEventOwnerNav) {
                                $settingsNav = [
                                    ['label' => 'Manage Team', 'route' => 'organizer.events.settings.team'],
                                    ['label' => 'Roles & Permissions', 'route' => 'organizer.events.roles.index'],
                                    [
                                        'label' => 'Payment Processing',
                                        'route' => 'organizer.events.settings.payment',
                                        'active_routes' => ['organizer.events.settings.payment', 'organizer.events.settings.payment.taxes'],
                                    ],
                                ];
                            } elseif ($canManageSettings) {
                                $settingsNav = [
                                    [
                                        'label' => 'Payment Processing',
                                        'route' => 'organizer.events.settings.payment',
                                        'active_routes' => ['organizer.events.settings.payment', 'organizer.events.settings.payment.taxes'],
                                    ],
                                ];
                            }
                        }
                        $icon = [
                            'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5l9-7 9 7V20a1 1 0 01-1 1h-5v-7H9v7H4a1 1 0 01-1-1v-9.5z"/></svg>',
                            'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M6 5h12a2 2 0 012 2v13a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>',
                            'user' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 11a4 4 0 100-8 4 4 0 000 8z"/></svg>',
                            'grid' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h7v7H3V3zm11 0h7v7h-7V3zM3 14h7v7H3v-7zm11 0h7v7h-7v-7z"/></svg>',
                            'chart' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m5 14V9m5 10V4m5 15v-7"/></svg>',
                            'info' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 110-16 8 8 0 010 16z"/></svg>',
                            'palette' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 00-9 9 4 4 0 004 4h1a2 2 0 012 2 3 3 0 003 3 9 9 0 000-18z"/></svg>',
                            'ticket' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 010 4v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2a2 2 0 010-4V8z"/></svg>',
                            'users' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21a4 4 0 00-4-4H7a4 4 0 00-4 4m16 0a4 4 0 00-3-3.87M7 7a4 4 0 118 0 4 4 0 01-8 0z"/></svg>',
                            'gavel' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14 13l-3 3m0 0l-7-7 3-3 7 7zm0 0l3-3m-3 3l7 7-3 3-7-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l3-3 3 3-3 3-3-3z"/></svg>',
                            'fund' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5 7h6m-6 4h6m-6 4h6"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 7h4l-1 4h-3v4h3l1 4h-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 6a2 2 0 012-2h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6z"/></svg>',
                            'doc' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l3 3v15a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v4h4"/></svg>',
                            'sms' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6m-6 8l-4 1 1-4V5a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H8l-1 3z"/></svg>',
                            'meet' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.6-2.3a1 1 0 011.4.9v7.8a1 1 0 01-1.4.9L15 15M4 6h8a3 3 0 013 3v6a3 3 0 01-3 3H4a3 3 0 01-3-3V9a3 3 0 013-3z"/></svg>',
                            'spark' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l1.5 6L20 10l-6.5 2L12 22l-1.5-10L4 10l6.5-2L12 2z"/></svg>',
                            'cog' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 3.3l.7 2.1a7.8 7.8 0 012 0l.7-2.1 2.2 1.3-1.2 1.9a8 8 0 011.4 1.4l1.9-1.2 1.3 2.2-2.1.7a7.8 7.8 0 010 2l2.1.7-1.3 2.2-1.9-1.2a8 8 0 01-1.4 1.4l1.2 1.9-2.2 1.3-.7-2.1a7.8 7.8 0 01-2 0l-.7 2.1-2.2-1.3 1.2-1.9a8 8 0 01-1.4-1.4l-1.9 1.2-1.3-2.2 2.1-.7a7.8 7.8 0 010-2L2.4 11l1.3-2.2 1.9 1.2A8 8 0 017 8.6L5.8 6.7l2.2-1.3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 110-6 3 3 0 010 6z"/></svg>',
                        ];

                        $eventFromRoute = request()->route('event');
                        $eventForBack = $eventFromRoute instanceof \App\Models\Event ? $eventFromRoute : null;

                        if (request()->routeIs('profile.edit')) {
                            $organizerHeaderBackUrl = route('organizer.dashboard');
                            $organizerHeaderBackLabel = __('Back to dashboard');
                        } elseif (request()->routeIs('organizer.events.edit') && $eventForBack) {
                            $organizerHeaderBackUrl = route('organizer.events.index');
                            $organizerHeaderBackLabel = __('Back to events');
                        } elseif (request()->routeIs('events.dashboard') && $eventForBack) {
                            $organizerHeaderBackUrl = route('organizer.events.index');
                            $organizerHeaderBackLabel = __('Back to events');
                        } elseif ($eventForBack && request()->routeIs('events.ticket-types.create', 'events.ticket-types.edit')) {
                            $organizerHeaderBackUrl = route('events.ticket-types.index', $eventForBack);
                            $organizerHeaderBackLabel = __('Back to ticket types');
                        } elseif ($eventForBack) {
                            $organizerHeaderBackUrl = route('events.dashboard', $eventForBack);
                            $organizerHeaderBackLabel = __('Back to event dashboard');
                        } elseif ($hasCurrentEvent) {
                            $organizerHeaderBackUrl = route('events.dashboard', $currentEvent);
                            $organizerHeaderBackLabel = __('Back to event dashboard');
                        } else {
                            $organizerHeaderBackUrl = route('organizer.dashboard');
                            $organizerHeaderBackLabel = __('Back to organizer dashboard');
                        }
                    @endphp

                    @if ($hasAnyEvent)
                        <div class="mb-3 px-3">
                            <label for="orgEventSwitcher" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                Event switcher
                            </label>
                            <select
                                id="orgEventSwitcher"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-200"
                                onchange="if(this.value){ window.location.href = this.value; }"
                            >
                                @if ($upcomingEvents->isNotEmpty())
                                    <optgroup label="Upcoming">
                                        @foreach ($upcomingEvents as $evt)
                                            @php
                                                $switchUrl = $canKeepRouteWhenSwitchingEvent
                                                    ? route($currentRouteName, ['event' => $evt])
                                                    : route('organizer.events.edit', ['event' => $evt]);
                                            @endphp
                                            <option value="{{ $switchUrl }}" @selected($hasCurrentEvent && (string) $currentEvent->id === (string) $evt->id)>
                                                {{ $evt->name ?: 'Untitled event' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if ($pastEvents->isNotEmpty())
                                    <optgroup label="Past">
                                        @foreach ($pastEvents as $evt)
                                            @php
                                                $switchUrl = $canKeepRouteWhenSwitchingEvent
                                                    ? route($currentRouteName, ['event' => $evt])
                                                    : route('organizer.events.edit', ['event' => $evt]);
                                            @endphp
                                            <option value="{{ $switchUrl }}" @selected($hasCurrentEvent && (string) $currentEvent->id === (string) $evt->id)>
                                                {{ $evt->name ?: 'Untitled event' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                    @endif


                    @foreach ($nav as $item)
                        @php
                            $routeName = $item['route'] ?? null;
                            $hasRoute = is_string($routeName) && $routeName !== '';
                            $isEventsGroup = $hasRoute ? str_starts_with($routeName, 'events.') : false;
                            $isActive = $hasRoute
                                ? request()->routeIs($routeName)
                                    || ($isEventsGroup && request()->routeIs('events.*') && $routeName === 'events.index')
                                : false;
                        @endphp

                        @if ($hasRoute)
                            <a
                                href="{{ route($routeName) }}"
                                class="org-nav-link {{ $isActive ? 'org-nav-link-active' : '' }}"
                            >
                                <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon[$item['icon']] !!}</span>
                                <span class="org-nav-text">{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach

                    @foreach ($eventNav as $item)
                        @php
                            // Hide sidebar entries the user cannot use (matches EventPolicy + controller gates).
                            $navLabel = (string) ($item['label'] ?? '');
                            if ($hasCurrentEvent && $gateUser instanceof \App\Models\User) {
                                $allowedByPolicy = match ($navLabel) {
                                    'Overview' => $canConfigureEvent
                                        || ($organizerPermForNav?->allows(\App\Enums\OrganizerPermission::DASHBOARD_VIEW) ?? false),
                                    'Analytics' => $canConfigureEvent
                                        || ($organizerPermForNav?->allows(\App\Enums\OrganizerPermission::ANALYTICS_VIEW) ?? false),
                                    'Event Details' => $canBrowseEventSetup,
                                    'Event Design' => ! $hasCurrentEvent
                                        || ! ($gateUser instanceof \App\Models\User)
                                        || $gateForCurrentEvent->allows('designEvent', $currentEvent),
                                    'Registration' => $hasCurrentEvent && count($registrationNav) > 0,
                                    'Attendees' => $hasCurrentEvent && $moduleEnabled('registration') && count($attendeesNav) > 0,
                                    'Settings' => $isEventOwnerNav || $canManageSettings,
                                    default => true,
                                };
                                if (! $allowedByPolicy) {
                                    continue;
                                }
                            }

                            // PRD: hide modules that aren't enabled for this event (don't show as "locked").
                            $label = (string) ($item['label'] ?? '');
                            $requiresModule = null;
                            if (in_array($label, ['Registration', 'Attendees'], true)) {
                                $requiresModule = 'registration';
                            } elseif ($label === 'Analytics') {
                                $requiresModule = 'analytics';
                            }
                            if ($requiresModule !== null && $hasCurrentEvent && ! in_array($requiresModule, $enabledModules, true)) {
                                continue;
                            }
                            $routeName = $item['route'] ?? null;
                            $hasRoute = is_string($routeName) && $routeName !== '';
                            $isActive = $hasRoute ? request()->routeIs($routeName) : false;
                            // Before an organizer creates their first event, keep these dashboard tabs locked.
                            $isLocked = !$hasAnyEvent;
                        @endphp

                        @if ($hasRoute && !$isLocked)
                            @php
                                $isRegistration = ($item['label'] ?? null) === 'Registration';
                                $isOnRegistrationRoute = $isRegistration && request()->routeIs('organizer.events.registration.*');
                                $isAttendees = ($item['label'] ?? null) === 'Attendees';
                                $isOnAttendeesRoute = $isAttendees && request()->routeIs('organizer.events.attendees.*');
                                $isSettings = ($item['label'] ?? null) === 'Settings';
                                $isOnSettingsRoute = $isSettings && request()->routeIs('organizer.events.settings.*');
                            @endphp
                            @if ($isRegistration && $hasCurrentEvent)
                                <div class="menu-section {{ $isOnRegistrationRoute ? 'open' : '' }}">
                                    <div
                                        class="menu-section-header {{ $isOnRegistrationRoute ? 'registration-active' : '' }}"
                                        role="button"
                                        tabindex="0"
                                        aria-expanded="{{ $isOnRegistrationRoute ? 'true' : 'false' }}"
                                    >
                                        <span class="menu-section-left">
                                            <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon[$item['icon']] !!}</span>
                                            <span class="menu-section-title">{{ $item['label'] }}</span>
                                        </span>
                                        <span class="arrow" aria-hidden="true"></span>
                                    </div>

                                    <div class="menu-section-body" aria-label="Registration sub navigation">
                                        @foreach ($registrationNav as $sub)
                                            @php
                                                $subRoute = $sub['route'] ?? null;
                                                $subHasRoute = is_string($subRoute) && $subRoute !== '';
                                                $subActive = $subHasRoute ? request()->routeIs($subRoute) : false;
                                            @endphp

                                            @if ($subHasRoute)
                                                <a
                                                    href="{{ route($subRoute, ['event' => $currentEvent]) }}"
                                                    class="{{ $subActive ? 'active' : '' }}"
                                                >
                                                    {{ $sub['label'] }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @elseif ($isAttendees && $hasCurrentEvent)
                                <div class="menu-section {{ $isOnAttendeesRoute ? 'open' : '' }}">
                                    <div
                                        class="menu-section-header {{ $isOnAttendeesRoute ? 'registration-active' : '' }}"
                                        role="button"
                                        tabindex="0"
                                        aria-expanded="{{ $isOnAttendeesRoute ? 'true' : 'false' }}"
                                    >
                                        <span class="menu-section-left">
                                            <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon[$item['icon']] !!}</span>
                                            <span class="menu-section-title">{{ $item['label'] }}</span>
                                        </span>
                                        <span class="arrow" aria-hidden="true"></span>
                                    </div>

                                    <div class="menu-section-body" aria-label="Attendees sub navigation">
                                        @foreach ($attendeesNav as $sub)
                                            @php
                                                $subRoute = $sub['route'] ?? null;
                                                $subHasRoute = is_string($subRoute) && $subRoute !== '';
                                                $subActive = $subHasRoute ? request()->routeIs($subRoute) : false;
                                            @endphp

                                            @if ($subHasRoute)
                                                <a
                                                    href="{{ route($subRoute, ['event' => $currentEvent]) }}"
                                                    class="{{ $subActive ? 'active' : '' }}"
                                                >
                                                    {{ $sub['label'] }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @elseif ($isSettings && $hasCurrentEvent)
                                <div class="menu-section {{ $isOnSettingsRoute ? 'open' : '' }}">
                                    <div
                                        class="menu-section-header {{ $isOnSettingsRoute ? 'registration-active' : '' }}"
                                        role="button"
                                        tabindex="0"
                                        aria-expanded="{{ $isOnSettingsRoute ? 'true' : 'false' }}"
                                    >
                                        <span class="menu-section-left">
                                            <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon[$item['icon']] !!}</span>
                                            <span class="menu-section-title">{{ $item['label'] }}</span>
                                        </span>
                                        <span class="arrow" aria-hidden="true"></span>
                                    </div>

                                    <div class="menu-section-body" aria-label="Settings sub navigation">
                                        @foreach ($settingsNav as $sub)
                                            @php
                                                $subRoute = $sub['route'] ?? null;
                                                $subHasRoute = is_string($subRoute) && $subRoute !== '';
                                                $subActiveRouteNames = $sub['active_routes'] ?? ($subHasRoute ? [$subRoute] : []);
                                                $subActive = $subHasRoute && $subActiveRouteNames !== []
                                                    ? request()->routeIs(...$subActiveRouteNames)
                                                    : false;
                                            @endphp

                                            @if ($subHasRoute)
                                                <a
                                                    href="{{ route($subRoute, ['event' => $currentEvent]) }}"
                                                    class="{{ $subActive ? 'active' : '' }}"
                                                >
                                                    {{ $sub['label'] }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                @php
                                    // Some organizer routes require the current {event} param.
                                    $needsEventParam = $hasCurrentEvent && str_starts_with((string) $routeName, 'organizer.events.');
                                @endphp
                                <a
                                    href="{{ $needsEventParam ? route($routeName, ['event' => $currentEvent]) : route($routeName) }}"
                                    class="org-nav-link {{ $isActive ? 'org-nav-link-active' : '' }}"
                                >
                                    <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon[$item['icon']] !!}</span>
                                    <span class="org-nav-text">{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @else
                            <a
                                href="#"
                                class="org-nav-link org-nav-link-disabled"
                                aria-disabled="true"
                                tabindex="-1"
                            >
                                <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon[$item['icon']] !!}</span>
                                <span class="org-nav-text">{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach

                    <a
                        href="{{ route('profile.edit') }}"
                        class="org-nav-link {{ request()->routeIs('profile.edit') ? 'org-nav-link-active' : '' }}"
                    >
                        <span class="org-nav-iconWrap" aria-hidden="true">{!! $icon['user'] !!}</span>
                        <span class="org-nav-text">{{ __('Profile') }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="org-nav-link">
                            <span class="org-nav-iconWrap" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3"/>
                                </svg>
                            </span>
                            <span class="org-nav-text">Log out</span>
                        </button>
                    </form>
            </nav>

            <div class="org-sidebar-footer">
                <p class="org-footer-email">{{ auth()->user()?->email }}</p>
            </div>
        </aside>

        {{-- Main content --}}
        <div id="org-sidebar-overlay" class="org-sidebar-overlay" hidden></div>

        <div class="org-main">
            <div class="org-mobileTop lg:hidden">
                <button
                    type="button"
                    id="org-mobile-nav-toggle"
                    class="org-mobileTop-btn"
                    aria-controls="org-sidebar"
                    aria-expanded="false"
                >
                    <span aria-hidden="true">☰</span>
                    <span>Menu</span>
                </button>
            </div>
            @php
                $isWizard = request()->routeIs('events.wizard.*');
            @endphp

            {{-- Top header bar (premium) --}}
            @if (!$isWizard)
                @php
                    // Header back button should always be available.
                    $showHeaderBack = true;
                @endphp
                @if (session()->has('impersonating_admin_id'))
                    <div class="mx-6 mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <span class="font-semibold">Admin support:</span>
                                You are impersonating this organizer.
                            </div>
                            <form method="POST" action="{{ route('impersonate.leave') }}">
                                @csrf
                                <button type="submit" class="btn-secondary">Return to admin</button>
                            </form>
                        </div>
                    </div>
                @endif
                @hasSection('page_title')
                    <div class="org-header">
                        <div class="org-header-inner">
                            <div>
                                <h1 class="org-title">@yield('page_title')</h1>
                                @hasSection('page_subtitle')
                                    <p class="org-subtitle">@yield('page_subtitle')</p>
                                @endif
                            </div>
                            <div class="org-header-right">
                                <div class="org-actions">
                                    @yield('page_actions_before_back')
                                    @if ($showHeaderBack)
                                        <a
                                            href="{{ $organizerHeaderBackUrl }}"
                                            class="btn-secondary"
                                            aria-label="{{ $organizerHeaderBackLabel }}"
                                            title="{{ $organizerHeaderBackLabel }}"
                                        >
                                            ← {{ __('Back') }}
                                        </a>
                                    @endif
                                    @yield('page_actions')
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="org-header-divider"></div>
                @endif
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <main>
                @yield('content')
            </main>
        </div>
    </div>
</div>

<x-organizer.delete-confirm-modal />
<x-admin.toast-stack />
<script>
    (function () {
        const body = document.body;
        const toggle = document.getElementById('org-mobile-nav-toggle');
        const overlay = document.getElementById('org-sidebar-overlay');
        const sidebar = document.getElementById('org-sidebar');
        if (!toggle || !overlay || !sidebar) return;

        const closeMenu = () => {
            body.classList.remove('org-mobile-nav-open');
            toggle.setAttribute('aria-expanded', 'false');
            overlay.setAttribute('hidden', '');
        };
        const openMenu = () => {
            body.classList.add('org-mobile-nav-open');
            toggle.setAttribute('aria-expanded', 'true');
            overlay.removeAttribute('hidden');
        };

        toggle.addEventListener('click', () => {
            if (body.classList.contains('org-mobile-nav-open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        overlay.addEventListener('click', closeMenu);

        sidebar.querySelectorAll('a, button').forEach((el) => {
            el.addEventListener('click', () => {
                if (window.innerWidth < 1024) closeMenu();
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) closeMenu();
        });
    })();
</script>
@stack('scripts')
</body>
</html>

