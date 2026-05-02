@extends('layouts.organizer')

@section('title', 'Speakers — ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', 'Speakers')

@php
    use App\Enums\OrganizerPermission;
    $canManageSpeakers = $organizerPerm?->allows(OrganizerPermission::SPEAKERS_MANAGE) ?? false;
@endphp

@section('page_actions')
    @if ($canManageSpeakers)
        <a href="{{ route('events.speakers.create', $event) }}" class="btn-solid-primary">
            + Add Speaker
        </a>
    @endif
@endsection

@section('content')
    <div class="page-container-tight">
    <div class="page-stack">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('events.dashboard', $event) }}" class="hover:text-slate-800">Dashboard</a>
            <span>/</span>
            <span class="text-slate-800">Speakers</span>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-700">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Name</th>
                            <th class="hidden px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600 md:table-cell">Company</th>
                            <th class="px-6 py-3.5 text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($speakers as $sp)
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4 align-middle">
                                    <div class="font-medium text-slate-900">{{ $sp->full_name }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ $sp->title ?: '—' }}
                                        @if ($sp->email)
                                            <span class="text-slate-300">·</span> {{ $sp->email }}
                                        @endif
                                    </div>
                                    @if ($sp->is_featured)
                                        <div class="mt-2 inline-flex rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Featured</div>
                                    @endif
                                </td>
                                <td class="hidden px-6 py-4 align-middle md:table-cell">
                                    {{ $sp->company ?: '—' }}
                                </td>
                                <td class="px-6 py-4 align-middle">
                                    @php
                                        $badge = match ($sp->status) {
                                            'confirmed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                            'declined' => 'border-red-200 bg-red-50 text-red-700',
                                            'cancelled' => 'border-slate-200 bg-slate-50 text-slate-600',
                                            default => 'border-slate-200 bg-white text-slate-500',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ ucfirst($sp->status) }}</span>
                                </td>
                                <td class="px-6 py-4 text-right align-middle">
                                    @if ($canManageSpeakers)
                                    <div class="table-actions">
                                        <a href="{{ route('events.speakers.edit', [$event, $sp]) }}" class="btn-secondary">
                                            Edit
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('events.speakers.destroy', ['event' => $event->id, 'speaker' => $sp->id]) }}"
                                            class="inline"
                                            onsubmit="return confirm('Delete “{{ addslashes($sp->full_name) }}”? This cannot be undone.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-secondary">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center">
                                    <div class="text-sm font-medium text-slate-900">No speakers yet</div>
                                    <div class="mt-1 text-sm text-slate-500">Add your first speaker for this event.</div>
                                    <div class="mt-4">
                                        @if ($canManageSpeakers)
                                            <a href="{{ route('events.speakers.create', $event) }}" class="btn-solid-primary">+ Add Speaker</a>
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

