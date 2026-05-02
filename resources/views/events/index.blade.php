@extends('layouts.organizer')

@section('title', 'My Events')
@section('page_title', 'Events')
@section('page_subtitle', 'Manage your active and past events.')

@section('page_actions')
    <a href="{{ route('events.wizard.step1') }}" class="btn-primary">Create Event</a>
@endsection

@section('content')
    @php
        $badgeClass = function ($status) {
            $s = (string) $status;
            if ($s === 'published') {
                return 'bg-green-100 text-green-700';
            }
            if (in_array($s, ['ended', 'cancelled', 'closed'], true)) {
                return 'bg-red-100 text-red-700';
            }
            return 'bg-gray-100 text-gray-600';
        };
        $statusLabel = function ($status) {
            $s = (string) $status;
            if (in_array($s, ['ended', 'cancelled'], true)) {
                return 'closed';
            }
            return $s;
        };
    @endphp

    <div class="events-page">
        {{-- Active events --}}
        <section class="events-section">
            <div class="events-section-head">
                <h2 class="events-section-title">Active / Upcoming</h2>
                <p class="events-section-meta">{{ $upcoming->total() }} total</p>
            </div>

            <div class="events-grid">
                @foreach ($upcoming as $event)
                    <div class="event-card">
                        <div class="event-card-top-row">
                            <div class="event-top-left">
                                <div class="event-media"></div>
                                <div class="min-w-0">
                                    <div class="event-title-row">
                                        <h3 class="event-title">{{ $event->name }}</h3>
                                        <span class="badge {{ $badgeClass($event->status) }}">
                                            {{ $statusLabel($event->status) }}
                                        </span>
                                    </div>
                                    <p class="event-slug">Slug: {{ $event->slug }}</p>
                                </div>
                            </div>

                            <div class="event-card-date">
                                <p class="event-date-strong">{{ optional($event->starts_at)->format('M j, Y g:i A') }}</p>
                                <p class="event-date-muted">{{ optional($event->ends_at)->format('M j, Y g:i A') }}</p>
                                <p class="event-timezone">{{ $event->timezone }}</p>
                            </div>
                        </div>

                        <div class="event-metrics">
                            <div class="event-metric">
                                <p class="event-metric-kicker">Tickets</p>
                                <p class="event-metric-value">0</p>
                            </div>
                            <div class="event-metric">
                                <p class="event-metric-kicker">Attendees</p>
                                <p class="event-metric-value">0</p>
                            </div>
                        </div>

                        <div class="event-actions">
                            <a href="{{ $event->previewUrl() }}" class="btn-secondary">Preview</a>
                            <a href="{{ route('events.dashboard', $event) }}" class="btn-primary">Manage Event</a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pagination-wrap">
                {{ $upcoming->links() }}
            </div>
        </section>

        {{-- Past events --}}
        <section class="events-section">
            <div class="events-section-head">
                <h2 class="events-section-title">Past</h2>
                <p class="events-section-meta">{{ $past->total() }} total</p>
            </div>

            <div class="events-grid">
                @foreach ($past as $event)
                    <div class="event-card event-card-muted">
                        <div class="event-card-top-row">
                            <div class="event-top-left">
                                <div class="event-media"></div>
                                <div class="min-w-0">
                                    <div class="event-title-row">
                                        <h3 class="event-title">{{ $event->name }}</h3>
                                        <span class="badge {{ $badgeClass($event->status) }}">
                                            {{ $statusLabel($event->status) }}
                                        </span>
                                    </div>
                                    <p class="event-slug">Slug: {{ $event->slug }}</p>
                                </div>
                            </div>

                            <div class="event-card-date">
                                <p class="event-date-strong">Ended</p>
                                <p class="event-date-muted">{{ optional($event->ends_at)->format('M j, Y g:i A') }}</p>
                            </div>
                        </div>

                        <div class="event-actions">
                            <a href="{{ $event->previewUrl() }}" class="btn-secondary">Preview</a>
                            <a href="{{ route('events.dashboard', $event) }}" class="btn-primary">Manage Event</a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pagination-wrap">
                {{ $past->links() }}
            </div>
        </section>
    </div>
@endsection

