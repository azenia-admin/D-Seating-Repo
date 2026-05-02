@extends('layouts.organizer')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Overview of your events and activity.')

@section('page_actions')
    <a href="{{ route('events.wizard.step1') }}" class="btn-primary">Create Event</a>
@endsection

@section('content')
    @php
        $badgeClass = function ($status) {
            $s = (string) $status;
            if ($s === 'published') {
                return 'badge-published';
            }
            if (in_array($s, ['ended', 'cancelled', 'closed'], true)) {
                return 'badge-closed';
            }
            return 'badge-draft';
        };
        $statusLabel = function ($status) {
            $s = (string) $status;
            if (in_array($s, ['ended', 'cancelled'], true)) {
                return 'closed';
            }
            return $s;
        };
    @endphp

    <div class="mx-auto max-w-7xl space-y-8">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <x-admin.card title="Total Events">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ number_format((int) $totalEvents) }}</p>
                <p class="mt-1 text-sm text-slate-600">All events</p>
            </x-admin.card>
            <x-admin.card title="Active Events">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ number_format((int) $activeEvents) }}</p>
                <p class="mt-1 text-sm text-slate-600">Draft + published</p>
            </x-admin.card>
            <x-admin.card title="Attendees">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ number_format((int) $totalAttendees) }}</p>
                <p class="mt-1 text-sm text-slate-600">Coming soon</p>
            </x-admin.card>
            <x-admin.card title="Tickets Sold">
                <p class="text-2xl font-semibold tracking-tight text-slate-900">{{ number_format((int) $ticketsSold) }}</p>
                <p class="mt-1 text-sm text-slate-600">Coming soon</p>
            </x-admin.card>
        </div>

        <x-admin.table-shell title="Recent events" description="Your latest events (up to 3).">
            <thead class="bg-slate-50">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Event</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Updated</th>
                    <th scope="col" class="px-6 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @if ($recentEvents->count() === 0)
                    <tr class="transition-colors hover:bg-slate-50/80">
                        <td class="px-6 py-4 text-sm text-slate-600" colspan="4">No events yet.</td>
                    </tr>
                @else
                    @foreach ($recentEvents as $event)
                        <tr class="transition-colors hover:bg-slate-50/80">
                            <td class="px-6 py-4 text-sm text-slate-900">
                                <div class="font-semibold">{{ $event->name }}</div>
                                <div class="mt-1 text-xs text-slate-600">Slug: {{ $event->slug }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $statusLabel($event->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ optional($event->updated_at)->diffForHumans() ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ $event->previewUrl() }}" class="btn-secondary">Preview</a>
                                    <a href="{{ route('events.dashboard', $event) }}" class="btn-primary">Manage</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>

            <x-slot:footer>
                <div class="flex items-center justify-end">
                    <a href="{{ route('events.index') }}" class="btn-secondary">View all events</a>
                </div>
            </x-slot:footer>
        </x-admin.table-shell>
    </div>
@endsection
