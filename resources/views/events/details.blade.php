@extends('layouts.organizer')

@section('title', $event->name.' • Details')
@section('page_title', 'Event Details')
@section('page_subtitle', 'Edit core event settings.')

@section('page_actions')
@endsection

@section('content')
    @php
        $detailsEventFormatLabels = [
            'in_person' => 'In person',
            'virtual' => 'Virtual',
            'hybrid' => 'Hybrid',
        ];
        $detailsEventFormatDisplay = $event->event_format
            ? ($detailsEventFormatLabels[$event->event_format] ?? $event->event_format)
            : '—';
    @endphp
    <form method="POST" action="{{ route('events.details.update', $event) }}" class="form-wrap event-details-page">
        @csrf

        <div class="form-card">
            <section>
                <div class="section-head">
                    <h2 class="section-title">Basic info</h2>
                    <p class="section-desc">Name, dates, and location used across the event site.</p>
                </div>
                <div class="section-divider">
                    <div class="form-grid">
                        <div>
                            <label class="form-label">Event name</label>
                            <input name="name" value="{{ old('name', $event->name) }}" class="input" />
                        </div>
                        <div>
                            <label class="form-label">Public URL</label>
                            <input
                                type="text"
                                class="input"
                                readonly
                                value="{{ $event->publicUrl() }}"
                                style="background:#f9fafb;color:#374151;cursor:default;border-color:#e5e7eb"
                            />
                            <p class="help-text" style="margin-top:.35rem">Use Preview from the dashboard if the event is not published yet.</p>
                        </div>
                        <div>
                            <label class="form-label" for="details_event_format_readonly">Event format</label>
                            <input
                                id="details_event_format_readonly"
                                type="text"
                                class="input"
                                readonly
                                tabindex="0"
                                value="{{ $detailsEventFormatDisplay }}"
                                style="background:#f9fafb;color:#374151;cursor:default;border-color:#e5e7eb"
                                autocomplete="off"
                            />
                            <p class="help-text" style="margin-top:.35rem">Set when the event was created; it cannot be changed here.</p>
                        </div>

                        <div>
                            <label class="form-label">Starts at</label>
                            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', optional($event->starts_at)->format('Y-m-d\\TH:i')) }}" class="input" />
                        </div>
                        <div>
                            <label class="form-label">Ends at</label>
                            <input type="datetime-local" name="ends_at" value="{{ old('ends_at', optional($event->ends_at)->format('Y-m-d\\TH:i')) }}" class="input" />
                        </div>

                        <div>
                            <label class="form-label">Timezone</label>
                            <input name="timezone" value="{{ old('timezone', $event->timezone) }}" class="input" placeholder="UTC" />
                        </div>
                        <div>
                            <label class="form-label">Location name</label>
                            <input name="location_name" value="{{ old('location_name', $event->location_name) }}" class="input" placeholder="Venue name (optional)" />
                        </div>

                        <div class="col-span-full">
                            <label class="form-label">Location address</label>
                            <textarea name="location_address" rows="3" class="textarea">{{ old('location_address', $event->location_address) }}</textarea>
                        </div>
                    </div>
                </div>
            </section>

            <section>
                <div class="section-head">
                    <h2 class="section-title">Settings</h2>
                    <p class="section-desc">Privacy affects who can view the public event page.</p>
                </div>
                <div class="section-divider">
                    @php
                        $isPrivate = filter_var(
                            old('is_private', $event->is_private ? '1' : '0'),
                            FILTER_VALIDATE_BOOLEAN
                        );
                    @endphp
                    {{-- Maps to events.is_private (boolean). Hidden + checkbox so "off" is always posted. --}}
                    <div class="ed-switch-card">
                        <div class="ed-switch-card-left">
                            <div class="ed-switch-title">Private event</div>
                            <div class="ed-switch-desc" id="details-private-help">When on, the public event page and seat map return 403 for guests. Preview from your dashboard still works.</div>
                        </div>
                        <label class="ed-switch">
                            <input type="hidden" name="is_private" value="0" />
                            <input
                                type="checkbox"
                                name="is_private"
                                value="1"
                                @checked($isPrivate)
                                aria-describedby="details-private-help"
                            />
                            <span class="ed-switch-ui" aria-hidden="true"></span>
                        </label>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <a href="{{ route('events.dashboard', $event) }}" class="btn-ghost">Cancel</a>
                <button type="submit" class="btn-solid">Save changes</button>
            </div>
        </div>
    </form>
@endsection

