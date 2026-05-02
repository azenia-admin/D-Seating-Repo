@extends('layouts.admin')

@section('title', __('Users'))

@section('page_title', __('Users'))
@section('page_subtitle', __('All users in the platform'))

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ $q ?? '' }}"
                    placeholder="{{ __('Search name or email') }}"
                    class="w-72 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <button type="submit" class="btn-secondary">{{ __('Search') }}</button>
                @if (!empty($q))
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('Clear') }}</a>
                @endif
            </form>
        </div>

        <x-admin.table-shell title="{{ __('Users') }}" description="{{ __('Click a user to view their events') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Name') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Email') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Events') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Last event') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Plan') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Payment') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($users as $u)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.users.show', $u->id) }}">
                                {{ $u->name ?: '—' }}
                            </a>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $u->email }}</td>
                        <td class="px-6 py-4 text-sm text-slate-900">{{ (int) ($u->events_count ?? 0) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            @if (!empty($u->last_event_at))
                                {{ \Illuminate\Support\Carbon::parse($u->last_event_at)->format('M j, Y g:i A') }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ __('Free') }}</td>
                        <td class="px-6 py-4 text-sm text-slate-700">—</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-600">{{ __('No users found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>

        <div class="flex items-center justify-end">
            {{ $users->links() }}
        </div>
    </div>
@endsection

