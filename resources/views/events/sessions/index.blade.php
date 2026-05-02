@extends('layouts.organizer')

@section('title', 'Sessions — ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', 'Sessions')

@php
    use App\Enums\OrganizerPermission;
    $canManageSessions = $organizerPerm?->allows(OrganizerPermission::SESSIONS_MANAGE) ?? false;
@endphp

@section('page_actions')
    @if ($canManageSessions)
        <a href="{{ route('events.sessions.create', $event) }}" class="btn-solid-primary">
            + Add Session
        </a>
    @endif
@endsection

@section('content')
    @php
        $fmt = fn ($d) => $d ? $d->format('M j, Y g:i A') : '—';
    @endphp

    <div class="page-container-tight">
    <div class="page-stack">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('events.dashboard', $event) }}" class="hover:text-slate-800">Dashboard</a>
            <span>/</span>
            <span class="text-slate-800">Sessions</span>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Title</th>
                            <th class="hidden px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600 md:table-cell">When</th>
                            <th class="hidden px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600 lg:table-cell">Room</th>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($sessions as $s)
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4 align-middle">
                                    <div class="font-medium text-slate-900">{{ $s->title }}</div>
                                    @if ($s->description)
                                        <div class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(trim(strip_tags($s->description)), 160) }}</div>
                                    @endif
                                </td>
                                <td class="hidden px-6 py-4 align-middle text-slate-700 md:table-cell">
                                    <div class="tabular-nums">{{ $fmt($s->starts_at) }}</div>
                                    @if ($s->ends_at)
                                        <div class="mt-0.5 text-xs text-slate-500 tabular-nums">to {{ $fmt($s->ends_at) }}</div>
                                    @endif
                                </td>
                                <td class="hidden px-6 py-4 align-middle lg:table-cell">
                                    {{ $s->room ?: '—' }}
                                </td>
                                <td class="px-6 py-4 align-middle">
                                    @php
                                        $badge = match ($s->status) {
                                            'published' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                            'cancelled' => 'border-red-200 bg-red-50 text-red-700',
                                            default => 'border-slate-200 bg-white text-slate-500',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ ucfirst($s->status) }}</span>
                                </td>
                                <td class="px-6 py-4 text-right align-middle">
                                    <div class="table-actions">
                                        <a href="{{ route('events.sessions.edit', [$event, $s]) }}" class="btn-secondary">
                                            Edit
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('events.sessions.destroy', ['event' => $event->id, 'session' => $s->id]) }}"
                                            class="inline"
                                            onsubmit="return confirm('Delete “{{ addslashes($s->title) }}”? This cannot be undone.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-secondary">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center">
                                    <div class="text-sm font-medium text-slate-900">No sessions yet</div>
                                    <div class="mt-1 text-sm text-slate-500">Create your first agenda item for this event.</div>
                                    <div class="mt-4">
                                        @if ($canManageSessions)
                                            <a href="{{ route('events.sessions.create', $event) }}" class="btn-solid-primary">+ Add Session</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
@endsection

