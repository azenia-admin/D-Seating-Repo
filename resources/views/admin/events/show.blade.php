@extends('layouts.admin')

@section('title', __('Event'))

@section('page_title', $event->name ?: __('Event'))
@section('page_subtitle', __('Admin inspection view'))

@section('content')
    @php
        $publishReadiness = $publishReadiness ?? ['is_ready' => true, 'blocking_reasons' => [], 'completed_checks' => []];
        $publishValidationErrors = $publishValidationErrors ?? [];
        $canAdminPublish = $event->status === 'draft' && count($publishValidationErrors) === 0;
    @endphp
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-sm text-slate-600">Slug: <span class="font-mono text-slate-900">{{ $event->slug }}</span></div>
                <div class="mt-1 text-sm text-slate-600">Event ID: <span class="font-mono text-slate-900">{{ $event->id }}</span></div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.events.index') }}" class="btn-secondary">{{ __('Back to events') }}</a>
                <a href="{{ route('admin.users.show', $event->organizer_id) }}" class="btn-secondary">{{ __('Organizer') }}</a>
                <a class="btn-secondary" href="{{ $event->previewUrl() }}" target="_blank" rel="noopener">{{ __('Public preview') }}</a>
                @if ($event->status === 'draft')
                    <form method="POST" action="{{ route('admin.events.publish', $event) }}" class="inline">
                        @csrf
                        <button
                            type="submit"
                            class="btn-primary disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50"
                            @disabled(! $canAdminPublish)
                            title="{{ $canAdminPublish ? '' : __('Same publish rules as the organizer: complete the checklist below first.') }}"
                        >{{ __('Publish') }}</button>
                    </form>
                @endif
                @if ($event->status === 'published')
                    <form
                        method="POST"
                        action="{{ route('admin.events.unpublish', $event) }}"
                        class="inline"
                        onsubmit="return confirm(@js(__('Return this event to draft? It will disappear from public listings until published again.')))"
                    >
                        @csrf
                        <button type="submit" class="btn-secondary">{{ __('Unpublish') }}</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($errors->has('publish'))
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="alert">
                <p class="font-medium">{{ __('Publish blocked') }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->get('publish') as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($event->status === 'draft')
            <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Publish criteria (organizer rules)') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-slate-600">
                    {{ __('Admin publish uses the same checks as the organizer dashboard Publish button: required event details, ticket rules when registration is enabled, and publish readiness (design, seat map for in-person / hybrid, ticket types for virtual). Checklist links go to the organizer console—use Impersonate on the organizer user if you need access.') }}
                </p>
                @if (! empty($publishReadiness['completed_checks']))
                    <ul class="mt-4 space-y-2 text-sm text-slate-800">
                        @foreach ($publishReadiness['completed_checks'] as $row)
                            <li class="flex flex-wrap items-start gap-2">
                                @if (! empty($row['ok']))
                                    <span class="mt-0.5 text-emerald-600" aria-hidden="true">✓</span>
                                @else
                                    <span class="mt-0.5 text-red-600" aria-hidden="true">✗</span>
                                @endif
                                @if (! empty($row['href']) && empty($row['ok']))
                                    <a href="{{ $row['href'] }}" class="font-medium text-sky-800 underline-offset-2 hover:underline" target="_blank" rel="noopener">{{ $row['label'] ?? '' }}</a>
                                @else
                                    <span class="font-medium">{{ $row['label'] ?? '' }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if (count($publishValidationErrors) > 0)
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
                        <p class="font-semibold">{{ __('Must pass before publish') }}</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($publishValidationErrors as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="mt-4 text-sm font-medium text-emerald-800">{{ __('All current validation rules pass.') }}</p>
                @endif
            </div>
        @endif

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <x-admin.card title="{{ __('Status') }}" description="{{ __('Current event status') }}">
                <div class="text-xl font-semibold text-slate-900">{{ \Illuminate\Support\Str::headline((string) ($event->status ?? '')) ?: '—' }}</div>
            </x-admin.card>
            <x-admin.card title="{{ __('Ticket types') }}" description="{{ __('Configured ticket types') }}">
                <div class="text-xl font-semibold text-slate-900">{{ ($ticketTypes ?? collect())->count() }}</div>
            </x-admin.card>
            <x-admin.card title="{{ __('Reserved seats on map') }}" description="{{ __('Venue seats linked to ticket types') }}">
                <div class="text-xl font-semibold text-slate-900">{{ $event->venueLayout ? (int) $event->venueLayout->seats()->count() : 0 }}</div>
            </x-admin.card>
            <x-admin.card title="{{ __('Discount codes') }}" description="{{ __('Promo codes') }}">
                <div class="text-xl font-semibold text-slate-900">{{ ($discountCodes ?? collect())->count() }}</div>
            </x-admin.card>
        </div>

        <x-admin.table-shell title="{{ __('Event configuration') }}" description="{{ __('Core settings snapshot') }}">
            <tbody class="divide-y divide-slate-200 bg-white">
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Timezone') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">{{ $event->timezone ?? config('app.timezone') }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Dates') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">
                        {{ optional($event->starts_at)->format('M j, Y g:i A') ?? '—' }}
                        —
                        {{ optional($event->ends_at)->format('M j, Y g:i A') ?? '—' }}
                    </td>
                </tr>
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Modules') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">
                        @php $mods = (array) (($event->setting?->modules ?? []) ?: []); @endphp
                        @if (count($mods) > 0)
                            <div class="flex flex-wrap gap-2">
                                @foreach ($mods as $m)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ \Illuminate\Support\Str::headline((string) $m) }}</span>
                                @endforeach
                            </div>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Website tabs') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">
                        @php $tabs = (array) (($event->website?->visible_tabs ?? []) ?: []); @endphp
                        @if (count($tabs) > 0)
                            <span class="font-mono text-xs">{{ implode(', ', $tabs) }}</span>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Venue layout') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">
                        @if ($event->venueLayout)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs">{{ $event->venueLayout->id }}</span>
                            </div>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            </tbody>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Ticket types') }}" description="{{ __('Pricing + inventory') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Name') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Scope') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Visibility') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Price') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Sold') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Held') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse (($ticketTypes ?? collect()) as $t)
                    <tr>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ $t->name }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">
                            @if ($t->event_id === null)
                                <span class="rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-900">{{ __('Generic') }}</span>
                            @else
                                <span class="text-slate-600">{{ __('This event') }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) ($t->visibility ?? '')) ?: '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">${{ number_format(((int) ($t->price_cents ?? 0)) / 100, 2) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($t->quantity_sold ?? 0) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($t->quantity_held ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-sm text-slate-600">{{ __('No ticket types.') }}</td></tr>
                @endforelse
            </tbody>
            <x-slot:footer>
                <a class="btn-secondary" href="{{ route('admin.ticket-types.index', ['event_id' => $event->id]) }}">{{ __('Open in Ticket Types') }}</a>
            </x-slot:footer>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Discount codes') }}" description="{{ __('Codes + usage') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Code') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Type') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Value') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Used') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Active') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse (($discountCodes ?? collect()) as $d)
                    <tr>
                        <td class="px-6 py-4 text-sm font-mono text-slate-900">{{ $d->code }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) ($d->discount_type ?? '')) ?: '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (string) ($d->discount_value ?? '') }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($d->times_used ?? 0) }} / {{ $d->max_uses !== null ? (int) $d->max_uses : '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ !empty($d->is_active) ? __('Yes') : __('No') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-slate-600">{{ __('No discount codes.') }}</td></tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Access codes') }}" description="{{ __('Invite-only access') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Code') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Active') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Max uses') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Uses') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse (($accessCodes ?? collect()) as $c)
                    <tr>
                        <td class="px-6 py-4 text-sm font-mono text-slate-900">{{ $c->code ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ !empty($c->is_active) ? __('Yes') : __('No') }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ $c->max_uses !== null ? (int) $c->max_uses : '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($c->times_used ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-slate-600">{{ __('No access codes.') }}</td></tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Sessions & speakers') }}" description="{{ __('Agenda modules data') }}">
            <tbody class="divide-y divide-slate-200 bg-white">
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Sessions') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">{{ ($sessions ?? collect())->count() }}</td>
                </tr>
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-slate-700">{{ __('Speakers') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-900">{{ ($speakers ?? collect())->count() }}</td>
                </tr>
            </tbody>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Orders (latest 15)') }}" description="{{ __('Operational order list') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Order #') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Status') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Total') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Paid') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Check-ins') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Created') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse (($orders ?? collect()) as $o)
                    <tr>
                        <td class="px-6 py-4 text-sm font-mono text-slate-900">
                            <a class="text-sky-800 hover:underline" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->order_number ?? '—' }}</a>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) ($o->status ?? '')) ?: '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">${{ number_format(((int) ($o->total_cents ?? 0)) / 100, 2) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">${{ number_format(((int) ($o->amount_paid_cents ?? 0)) / 100, 2) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($o->checkin_count ?? 0) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ optional($o->created_at)->format('M j, Y g:i A') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-sm text-slate-600">{{ __('No orders yet.') }}</td></tr>
                @endforelse
            </tbody>
            <x-slot:footer>
                <a class="btn-secondary" href="{{ route('admin.orders.index', ['event_id' => $event->id]) }}">{{ __('All orders for this event') }}</a>
            </x-slot:footer>
        </x-admin.table-shell>

        <x-admin.table-shell title="{{ __('Audit logs (latest 25)') }}" description="{{ __('Operational traceability for support') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('When') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Event name') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Auditable') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('User') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse (($audit ?? collect()) as $a)
                    <tr>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ optional($a->created_at)->format('M j, Y g:i A') ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm font-mono text-slate-900">{{ $a->event_name }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">
                            <span class="font-mono text-xs">{{ $a->auditable_type }}</span>
                            <div class="mt-1 font-mono text-xs text-slate-500">{{ $a->auditable_id }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm font-mono text-slate-700">{{ $a->user_id ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-slate-600">{{ __('No audit logs for this event.') }}</td></tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>
    </div>
@endsection

