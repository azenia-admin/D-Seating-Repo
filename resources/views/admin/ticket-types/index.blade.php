@extends('layouts.admin')

@section('title', __('Ticket Types'))
@section('page_title', __('Ticket Types'))
@section('page_subtitle', __('Create and manage ticket types for events.'))

@section('content')
    @php
        $filterControl =
            'h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
        $btnPrimary =
            'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md bg-slate-900 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-800';
        $btnSecondary =
            'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50';
        $btnEdit =
            'inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50';
        $btnDelete =
            'inline-flex h-9 items-center gap-1.5 rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-red-700 transition-colors hover:bg-red-50';
    @endphp

    <div class="mx-auto max-w-7xl space-y-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('admin.ticket-types.create') }}" class="{{ $btnPrimary }}">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z" />
                </svg>
                {{ __('New ticket type') }}
            </a>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <form method="GET" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-6">
                    <div>
                        <label class="sr-only" for="q">{{ __('Search') }}</label>
                        <input
                            id="q"
                            name="q"
                            type="text"
                            value="{{ $search }}"
                            placeholder="{{ __('Search by name...') }}"
                            class="{{ $filterControl }}"
                        />
                    </div>

                    <div>
                        <label class="sr-only" for="ticket_scope">{{ __('Scope') }}</label>
                        <select id="ticket_scope" name="ticket_scope" class="{{ $filterControl }}">
                            <option value="">{{ __('All scopes') }}</option>
                            <option value="generic" @selected(($ticketScope ?? '') === 'generic')>{{ __('Platform generic') }}</option>
                            <option value="event" @selected(($ticketScope ?? '') === 'event')>{{ __('Event-specific') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="visibility">{{ __('Visibility') }}</label>
                        <select id="visibility" name="visibility" class="{{ $filterControl }}">
                            <option value="">{{ __('All visibility') }}</option>
                            <option value="public" @selected($visibility === 'public')>{{ __('Public') }}</option>
                            <option value="hidden" @selected($visibility === 'hidden')>{{ __('Hidden') }}</option>
                            <option value="invite_only" @selected($visibility === 'invite_only')>{{ __('Invite only') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="is_active">{{ __('Status') }}</label>
                        <select id="is_active" name="is_active" class="{{ $filterControl }}">
                            <option value="">{{ __('All status') }}</option>
                            <option value="1" @selected($isActive === '1')>{{ __('Active') }}</option>
                            <option value="0" @selected($isActive === '0')>{{ __('Inactive') }}</option>
                        </select>
                    </div>

                    <div class="xl:col-span-2">
                        <label class="sr-only" for="event_id">{{ __('Event') }}</label>
                        <select id="event_id" name="event_id" class="{{ $filterControl }}">
                            <option value="">{{ __('All events') }}</option>
                            @foreach (($eventsForFilter ?? collect()) as $ev)
                                <option value="{{ $ev->id }}" @selected((string) ($eventId ?? '') === (string) $ev->id)>
                                    {{ $ev->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 md:col-span-2 xl:col-span-6">
                        <button type="submit" class="{{ $btnPrimary }}">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path
                                    fill-rule="evenodd"
                                    d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l3.817 3.817a1 1 0 01-1.414 1.414l-3.817-3.817A6 6 0 012 8z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            {{ __('Filter') }}
                        </button>
                        <a href="{{ route('admin.ticket-types.index') }}" class="{{ $btnSecondary }}">
                            {{ __('Reset') }}
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Name') }}</th>
                            <th scope="col" class="hidden px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 lg:table-cell">
                                {{ __('Applies to') }}
                            </th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Price') }}</th>
                            <th scope="col" class="hidden px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 sm:table-cell">
                                {{ __('Visibility') }}
                            </th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Status') }}</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($ticketTypes as $ticketType)
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4 align-top">
                                    <div class="font-medium text-slate-900">{{ $ticketType->name }}</div>
                                    @if ($ticketType->description)
                                        <div class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit(trim(strip_tags($ticketType->description)), 200) }}</div>
                                    @endif
                                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500 lg:hidden">
                                        @if ($ticketType->event_id === null)
                                            <span class="font-medium text-slate-700">{{ __('Platform generic') }}</span>
                                        @else
                                            <span class="font-medium text-slate-700">{{ $ticketType->event?->name ?? __('Event') }}</span>
                                        @endif
                                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-medium capitalize text-slate-700 sm:hidden">
                                            {{ $ticketType->visibility }}
                                        </span>
                                    </div>
                                </td>
                                <td class="hidden px-6 py-4 align-top text-sm lg:table-cell">
                                    @if ($ticketType->event_id === null)
                                        <span class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-900">
                                            {{ __('Platform generic') }}
                                        </span>
                                    @else
                                        <div class="font-medium text-slate-900">{{ $ticketType->event?->name ?? '—' }}</div>
                                        <a
                                            href="{{ route('admin.events.show', $ticketType->event_id) }}"
                                            class="mt-1 inline-block text-xs font-medium text-sky-800 hover:underline"
                                        >{{ __('Admin event') }}</a>
                                    @endif
                                </td>
                                <td class="px-6 py-4 align-top text-sm">
                                    <span class="font-medium tabular-nums text-slate-900">
                                        {{ '$'.number_format(((int) $ticketType->price_cents) / 100, 2) }}
                                    </span>
                                </td>
                                <td class="hidden px-6 py-4 align-top text-sm sm:table-cell">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">
                                        {{ $ticketType->visibility }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 align-top text-sm">
                                    @if ($ticketType->is_active)
                                        <span class="inline-flex items-center rounded-md border border-slate-800 bg-slate-900 px-2 py-0.5 text-xs font-medium text-white">
                                            {{ __('Active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-600">
                                            {{ __('Inactive') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right align-top">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('admin.ticket-types.edit', $ticketType) }}" class="{{ $btnEdit }}">
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path d="M13.586 3.586a2 2 0 112.828 2.828l-8.5 8.5a1 1 0 01-.39.242l-3 1a1 1 0 01-1.265-1.265l1-3a1 1 0 01.242-.39l8.5-8.5z" />
                                                <path d="M12.121 5.05l2.829 2.829" />
                                            </svg>
                                            <span class="hidden sm:inline">{{ __('Edit') }}</span>
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.ticket-types.destroy', $ticketType) }}"
                                            onsubmit="return confirm('{{ __('Delete this ticket type? This action cannot be undone.') }}')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="{{ $btnDelete }}">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v10a2 2 0 002 2h8a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 5a1 1 0 012 0v8a1 1 0 11-2 0V7zm5 0a1 1 0 10-2 0v8a1 1 0 102 0V7z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                                <span class="hidden sm:inline">{{ __('Delete') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-14 text-center text-sm leading-relaxed text-slate-600">
                                    {{ __('No ticket types found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50/80 px-6 py-4">
                {{ $ticketTypes->links() }}
            </div>
        </div>
    </div>
@endsection
