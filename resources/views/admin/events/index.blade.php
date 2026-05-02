@extends('layouts.admin')

@section('title', __('Events'))

@section('page_title', __('Events'))
@section('page_subtitle', __('All events across the platform'))

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.events.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ $q ?? '' }}"
                    placeholder="{{ __('Search event, slug, organizer email') }}"
                    class="w-80 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <button type="submit" class="btn-secondary">{{ __('Search') }}</button>
                @if (!empty($q))
                    <a href="{{ route('admin.events.index') }}" class="btn-secondary">{{ __('Clear') }}</a>
                @endif
            </form>

            <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('View users') }}</a>
        </div>

        <x-admin.table-shell title="{{ __('Events') }}" description="{{ __('Click an event to inspect operational data') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Event') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Organizer') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Status') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Orders') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Gross') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Created') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($events as $e)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.events.show', $e->id) }}">
                                {{ $e->name ?: '—' }}
                            </a>
                            <div class="mt-1 text-xs text-slate-600">Slug: {{ $e->slug }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">
                            <div class="text-slate-900">
                                {{ trim(($e->organizer_first_name ?? '').' '.($e->organizer_last_name ?? '')) ?: '—' }}
                            </div>
                            <div class="mt-1 text-xs text-slate-600">{{ $e->organizer_email ?? '—' }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) ($e->status ?? '')) ?: '—' }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($e->orders_count ?? 0) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">${{ number_format(((int) ($e->gross_cents ?? 0)) / 100, 2) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            {{ optional($e->created_at)->format('M j, Y g:i A') ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-600">{{ __('No events found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @isset($footer)
                {{ $footer }}
            @endisset
            <x-slot:footer>
                <div class="flex items-center justify-end">
                    {{ $events->links() }}
                </div>
            </x-slot:footer>
        </x-admin.table-shell>
    </div>
@endsection

