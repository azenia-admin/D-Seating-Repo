@extends('layouts.admin')

@section('title', __('User'))

@section('page_title', __('User'))
@section('page_subtitle', __('Organizer profile and events'))

@section('content')
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-lg font-semibold text-slate-900">{{ $user->name ?: '—' }}</div>
                <div class="text-sm text-slate-600">{{ $user->email }}</div>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('Back to users') }}</a>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <form method="POST" action="{{ route('admin.users.impersonate', $user->id) }}">
                @csrf
                <button type="submit" class="btn-primary">{{ __('Impersonate (open organizer)') }}</button>
            </form>
        </div>

        <x-admin.table-shell title="{{ __('Events') }}" description="{{ __('Events owned by this user') }}">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Event') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Status') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Dates') }}</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Inspect') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($events as $e)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <div class="font-semibold">{{ $e->name }}</div>
                            <div class="mt-1 text-xs text-slate-600">Slug: {{ $e->slug }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline((string) $e->status) }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            {{ optional($e->starts_at)->format('M j, Y') ?? '—' }}
                            —
                            {{ optional($e->ends_at)->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <a class="btn-secondary" href="{{ route('admin.events.show', $e->id) }}">{{ __('Event overview') }}</a>
                                <a class="btn-secondary" href="{{ route('admin.ticket-types.index', ['event_id' => $e->id]) }}">{{ __('Ticket types') }}</a>
                                <a class="btn-secondary" href="{{ $e->previewUrl() }}" target="_blank" rel="noopener">{{ __('Public preview') }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-600">{{ __('No events found for this user.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.table-shell>
    </div>
@endsection

