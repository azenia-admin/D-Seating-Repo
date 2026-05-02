@extends('layouts.organizer')

@section('title', 'Organizer Events')
@section('page_title', 'Events')
@section('page_subtitle', 'Create and manage your events.')

@section('page_actions')
    <a href="{{ route('organizer.events.create') }}" class="btn-primary">Create Event</a>
@endsection

@section('content')
    <div class="page-container-tight">
        @php
            $activeView = (string) ($view ?? request()->query('view', 'upcoming'));
            if (!in_array($activeView, ['upcoming','past','all'], true)) { $activeView = 'upcoming'; }
            $viewTabs = [
                'upcoming' => 'Upcoming',
                'past' => 'Past',
                'all' => 'All',
            ];
            $listTotal = (int) $events->total();
        @endphp

        <div class="att-orders-heading">{{ $listTotal }} {{ $listTotal === 1 ? 'Event' : 'Events' }}</div>
        <div class="att-ordersTabs" role="tablist" aria-label="Event list filters">
            @foreach ($viewTabs as $key => $label)
                @php
                    $isActiveTab = $activeView === $key;
                @endphp
                <a
                    href="{{ route('organizer.events.index', ['view' => $key]) }}"
                    class="att-ordersTab {{ $isActiveTab ? 'att-ordersTab--active' : '' }}"
                    role="tab"
                    aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                >
                    <span class="att-ordersTab-label">{{ $label }}</span>
                    <span class="att-ordersTab-count">{{ (int) (($viewCounts[$key] ?? 0)) }}</span>
                </a>
            @endforeach
        </div>

        <x-admin.table-shell title="Events" description="Manage your events.">
            <thead class="table-head">
                <tr>
                    <th class="table-th">Event</th>
                    <th class="table-th">Status</th>
                    <th class="table-th">Dates</th>
                    <th class="px-6 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                @forelse ($events as $event)
                    <tr class="table-row">
                        <td class="table-td-ink">
                            @php
                                $thumb = is_string($event->thumbnail_image) ? trim($event->thumbnail_image) : '';
                                $thumbUrl = null;
                                if ($thumb !== '') {
                                    $t = ltrim($thumb, '/');
                                    if (str_starts_with($t, 'storage/')) {
                                        $t = substr($t, strlen('storage/'));
                                    }
                                    $thumbUrl = str_starts_with($thumb, 'http') ? $thumb : asset('storage/' . $t);
                                }
                            @endphp
                            <div class="flex items-center gap-3">
                                <div class="h-11 w-11 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    @if ($thumbUrl)
                                        <img src="{{ $thumbUrl }}" alt="" class="h-full w-full object-cover" loading="lazy" onerror="this.onerror=null;this.style.display='none';">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="font-semibold">{{ $event->name }}</div>
                                    <div class="mt-1 text-xs text-slate-600">Slug: {{ $event->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="table-td">
                            @php
                                $eventStatus = (string) $event->status;
                                $eventStatusBadgeKeys = ['draft', 'published', 'ended', 'cancelled'];
                                $statusBadgeMod = in_array($eventStatus, $eventStatusBadgeKeys, true)
                                    ? $eventStatus
                                    : 'default';
                            @endphp
                            <span class="reg-statusBadge reg-statusBadge--{{ $statusBadgeMod }}">{{ \Illuminate\Support\Str::headline($eventStatus) }}</span>
                        </td>
                        <td class="table-td">
                            {{ optional($event->starts_at)->format('M j, Y') ?? '—' }}
                            —
                            {{ optional($event->ends_at)->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="table-td">
                            <div class="table-actions">
                                <a href="{{ route('events.dashboard', $event) }}" class="btn-primary">Manage</a>
                                @if ((string) $event->status === 'published')
                                    <a href="{{ route('organizer.events.attendees.checkin.scanner', ['event' => $event->id]) }}" class="btn-secondary">Scan QR</a>
                                @endif
                                <button
                                    type="button"
                                    class="btn-secondary"
                                    data-organizer-delete
                                    data-delete-url="{{ route('organizer.events.destroy', $event) }}"
                                    data-delete-title="Delete event?"
                                    data-delete-message="Permanently delete “{{ $event->name }}”? This cannot be undone."
                                    data-delete-confirm-label="Delete event"
                                >
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="table-td" colspan="4">
                            <div class="py-8 text-center">
                                <div class="text-sm font-medium text-slate-900">No events found.</div>
                                <div class="mt-1 text-sm text-slate-600">Create your first event to get started.</div>
                                <div class="mt-4">
                                    <a href="{{ route('organizer.events.create') }}" class="btn-primary">Create Event Now</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>

            <x-slot:footer>
                <div class="flex items-center justify-end">
                    {{ $events->links() }}
                </div>
            </x-slot:footer>
        </x-admin.table-shell>
    </div>
@endsection

