@extends('layouts.organizer')

@section('title', 'Event Details')
@section('page_title', 'Event Details')
@section('page_subtitle', 'Update your event settings.')

@section('content')
    @php
        use App\Enums\OrganizerPermission;
        $readOnlyOrganizerEvent = ! ($organizerPerm?->allows(OrganizerPermission::EVENT_EDIT) ?? false);
        $startsAt = $event->starts_at ? $event->starts_at->copy() : null;
        $endsAt = $event->ends_at ? $event->ends_at->copy() : null;
        $preAccessAt = $event->pre_event_access_at ? $event->pre_event_access_at->copy() : null;

        $fmtDt = fn ($dt) => $dt ? $dt->format('Y-m-d\TH:i') : '';

        $modules = is_array($event->modules) ? $event->modules : [];
        $feature = fn (string $key) => in_array($key, $modules, true);

        $tzIdentifiers = DateTimeZone::listIdentifiers();
        $currentTz = old('timezone', $event->timezone ?? 'UTC');

        $eventFormatLabels = [
            'in_person' => 'In person',
            'virtual' => 'Virtual',
            'hybrid' => 'Hybrid',
        ];

        $thumbnailUrl = (is_string($event->thumbnail_image) && trim($event->thumbnail_image) !== '')
            ? asset('storage/'.ltrim($event->thumbnail_image, '/'))
            : null;

        $eventFormatValue = old('event_format', $event->event_format ?? 'in_person');
    @endphp

    <div class="ed-page ed-event-form-shell">
       

        <form
            method="POST"
            action="{{ route('organizer.events.update', $event) }}"
            class="ed-card"
            data-event-details-form
            enctype="multipart/form-data"
            novalidate
        >
            @csrf
            @method('PUT')

            @if ($readOnlyOrganizerEvent)
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950" role="status">
                    {{ __('You can review this event’s details. Saving changes requires the “Edit event details” permission.') }}
                </div>
            @endif

            <fieldset class="m-0 min-w-0 border-0 p-0" @disabled($readOnlyOrganizerEvent)>
            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Event details') }}</h2>
                <p class="ed-section-desc">{{ __('Name, listing thumbnail, public URL, and overall capacity.') }}</p>
            </div>

            <div class="ed-grid-2">
                <div>
                    <label class="ed-label" for="name">Event Name <span class="ed-required">*</span></label>
                    <input id="name" name="name" class="ed-input @error('name') !border-red-400 focus:!border-red-500 focus:!ring-red-100 @enderror" value="{{ old('name', $event->name) }}" />
                    <p class="ed-help-text ed-error" id="js-val-name" style="display:none" role="alert"></p>
                    @error('name')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="ed-label" for="organizer">Organizer</label>
                    <div class="ed-inline">
                        <input id="organizer" class="ed-input" value="{{ $organizer?->email ?? '' }}" readonly />
                    </div>
                </div>
            </div>

            <div class="ed-form-section-gap event-thumbnail-dropify">
                <label class="ed-label" for="edit-thumbnail-input">{{ __('Listing thumbnail') }} <span class="ed-muted">({{ __('optional — keep current if unchanged') }})</span></label>
                <p class="ed-help" style="margin-bottom:0.5rem">{{ __('Shown on the homepage and event cards. PNG, JPG, GIF, or WebP up to 5 MB.') }}</p>
                <input
                    type="file"
                    id="edit-thumbnail-input"
                    name="thumbnail_image"
                    class="dropify"
                    accept="image/jpeg,image/png,image/gif,image/webp"
                    @if ($thumbnailUrl) data-default-file="{{ $thumbnailUrl }}" @endif
                >
                @error('thumbnail_image')
                    <p class="ed-help-text ed-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="ed-grid-2 ed-form-section-gap">
                <div>
                    <label class="ed-label" for="organizer_name">Organizer Name <span class="ed-muted">(optional)</span></label>
                    <input id="organizer_name" name="organizer_name" class="ed-input" value="{{ old('organizer_name', $event->organizer_name ?? '') }}" />
                    @error('organizer_name')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="ed-label" for="organizer_support_email">Organizer Support Email <span class="ed-muted">(optional)</span></label>
                    <input id="organizer_support_email" name="organizer_support_email" type="email" class="ed-input" value="{{ old('organizer_support_email', $event->organizer_support_email ?? '') }}" />
                    @error('organizer_support_email')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="ed-grid-2 ed-form-section-gap">
                <div>
                    <label class="ed-label" for="event_slug">{{ __('Public URL slug') }} <span class="ed-muted">({{ __('optional') }})</span></label>
                    <input id="event_slug" name="slug" class="ed-input @error('slug') !border-red-400 focus:!border-red-500 focus:!ring-red-100 @enderror" value="{{ old('slug', $event->slug) }}" maxlength="50" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" autocomplete="off" />
                    <p class="ed-help" style="font-size:.8125rem;color:#6b7280;margin-top:.25rem">
                        {{ __('Lowercase letters, numbers, and hyphens only. Changing this updates the public link.') }}
                        <br>
                        <span style="font-weight:600;color:#374151">{{ __('Public URL:') }}</span>
                        <a href="{{ url('/events/'.$event->slug) }}" target="_blank" rel="noopener noreferrer" style="color:#6366f1;text-decoration:underline;word-break:break-all">
                            {{ url('/events/'.$event->slug) }}
                        </a>
                    </p>
                    @error('slug')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="ed-label" for="event_capacity">{{ __('Overall capacity') }} <span class="ed-muted">({{ __('optional') }})</span></label>
                    <input id="event_capacity" name="capacity" type="number" min="1" class="ed-input" value="{{ old('capacity', $event->capacity) }}" placeholder="{{ __('No venue cap') }}"
                        @if (! empty($seatMapPublished)) readonly @endif />
                    @error('capacity')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                    @if (! empty($seatMapPublished))
                        <p class="ed-help" style="font-size:.8125rem;color:#6b7280;margin-top:.25rem">
                            {{ __('Capacity is set from the number of seats when you publish the seat map. It cannot be edited here while the map is published.') }}
                        </p>
                    @elseif (! empty($showCapacityResetHint))
                        <div class="ed-help" style="font-size:.8125rem;color:#92400e;margin-top:.5rem">
                            {{ __('Changing capacity will invalidate your current seat layout. All drawn seats will be cleared.') }}
                        </div>
                        <label class="ed-help" style="display:flex;align-items:flex-start;gap:.5rem;margin-top:.5rem;font-size:.875rem;color:#374151">
                            <input type="checkbox" name="confirm_capacity_reset" value="1" @checked(old('confirm_capacity_reset')) />
                            <span>{{ __('I understand — clear my seat layout when I save a new capacity.') }}</span>
                        </label>
                    @else
                        <p class="ed-help" style="font-size:.8125rem;color:#6b7280;margin-top:.25rem">
                            {{ __('Before the seat map is published, you can set capacity manually. After you publish the map, capacity is updated automatically to match the seats on the map.') }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Date & time') }}</h2>
                <p class="ed-section-desc">{{ __('When the event runs, the timezone, and how it is delivered (in person, virtual, or hybrid).') }}</p>
            </div>

            <div class="ed-grid-2">
                <div>
                    @include('events.partials.event-datetime-split', [
                        'name' => 'starts_at',
                        'label' => 'Event Starts',
                        'value' => old('starts_at', $fmtDt($startsAt)),
                        'variant' => 'organizer',
                        'required' => true,
                    ])
                    <p class="ed-help-text ed-error" id="js-val-starts_at" style="display:none" role="alert"></p>
                    @error('starts_at')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    @include('events.partials.event-datetime-split', [
                        'name' => 'ends_at',
                        'label' => 'Event Ends',
                        'value' => old('ends_at', $fmtDt($endsAt)),
                        'variant' => 'organizer',
                        'required' => true,
                    ])
                    <p class="ed-help-text ed-error" id="js-val-ends_at" style="display:none" role="alert"></p>
                    @error('ends_at')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="ed-grid-2 ed-form-section-gap">
                <div>
                    <label class="ed-label" for="edit_timezone">Timezone <span class="ed-required">*</span></label>
                    <select id="edit_timezone" name="timezone" class="ed-select @error('timezone') !border-red-400 focus:!ring-red-100 @enderror">
                        @foreach ($tzIdentifiers as $tz)
                            <option value="{{ $tz }}" @selected($currentTz === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="ed-label" for="edit_event_format">{{ __('Event format') }} <span class="ed-required">*</span></label>
                    <select id="edit_event_format" name="event_format" class="ed-select @error('event_format') !border-red-400 focus:!ring-red-100 @enderror">
                        @foreach ($eventFormatLabels as $k => $lbl)
                            <option value="{{ $k }}" @selected($eventFormatValue === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    @error('event_format')
                        <p class="ed-help-text ed-error">{{ $message }}</p>
                    @enderror
                    <p class="ed-help-text ed-error" id="js-val-event_format" style="display:none" role="alert"></p>
                </div>
            </div>

            <div class="ed-form-section-gap">
                <label class="ed-label" for="event_type">Event Type <span class="ed-muted">(optional)</span></label>
                <select id="event_type" name="event_type" class="ed-select max-w-xl">
                    <option value="">Select…</option>
                    @foreach (['conference' => 'Conference', 'workshop' => 'Workshop', 'festival' => 'Festival', 'other' => 'Other'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(old('event_type', $event->event_type) === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('About') }}</h2>
                <p class="ed-section-desc">{{ __('Description shown on your public event page.') }}</p>
            </div>

            <div class="ed-form-section-gap">
                <label class="ed-label" for="event-description-edit">Description <span class="ed-muted">(optional)</span></label>
                <p class="ed-help" style="font-size:.8125rem;color:#6b7280;margin:.15rem 0 .5rem">Shown on your public event page (same field as in Event Design).</p>
                <textarea
                    id="event-description-edit"
                    name="description"
                    class="ed-input richtext-editor"
                    rows="8"
                    style="resize:vertical;min-height:10rem"
                >{{ old('description', $event->description ?? '') }}</textarea>
                @error('description')
                    <p class="ed-help-text ed-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Location') }}</h2>
                <p class="ed-section-desc">{{ __('Where attendees meet, or how they join online.') }}</p>
            </div>

            <div class="ed-grid-2">
                <div>
                    <label class="ed-label" for="location_type">Location Type</label>
                    <select id="location_type" name="location_type" class="ed-select">
                        <option value="venue" @selected(old('location_type', $event->location_type) === 'venue')>Venue</option>
                        <option value="online" @selected(old('location_type', $event->location_type) === 'online')>Online</option>
                        <option value="tbd" @selected(old('location_type', $event->location_type) === 'tbd')>To be decided</option>
                        <option value="other" @selected(old('location_type', $event->location_type) === 'other')>Other</option>
                    </select>
                </div>
                <div>
                    <label class="ed-label" for="edit_location_name">Location Name</label>
                    <input id="edit_location_name" name="location_name" class="ed-input"
                        value="{{ old('location_name', $event->location_name ?? '') }}"
                        placeholder="Venue name (optional)" />
                </div>
            </div>

            {{-- Location address --}}
            @php $savedEditAddress = old('location_address', $event->location_address ?? ''); @endphp
            <div class="ed-form-section-gap">
                <label class="ed-label">Location Address</label>

                {{-- Google Places autocomplete --}}
                <div id="ed-places-wrap" style="{{ $savedEditAddress ? 'display:none' : '' }}">
                    <input
                        id="ed-places-input"
                        type="text"
                        class="ed-input"
                        placeholder="Search for a venue or address…"
                        autocomplete="off"
                    />
                    <p class="ed-help" style="margin-top:.35rem;font-size:.8125rem;color:#6b7280">
                        Can't find it?
                        <button type="button" id="ed-switch-to-manual" class="ed-link-btn">Enter address manually</button>
                    </p>
                </div>

                {{-- Manual text fallback --}}
                <div id="ed-manual-wrap" style="{{ $savedEditAddress ? '' : 'display:none' }}">
                    <textarea
                        name="location_address"
                        id="ed-location-address"
                        rows="3"
                        class="ed-input"
                        style="resize:vertical"
                        placeholder="Type a full address…"
                        {{ $savedEditAddress ? '' : 'disabled' }}
                    >{{ $savedEditAddress }}</textarea>
                    <p class="ed-help" style="margin-top:.35rem;font-size:.8125rem;color:#6b7280">
                        <button type="button" id="ed-switch-to-places" class="ed-link-btn">Search on Google Maps instead</button>
                    </p>
                </div>

                <input type="hidden" name="location_address" id="ed-location-address-hidden"
                    value="{{ $savedEditAddress }}" {{ $savedEditAddress ? 'disabled' : '' }} />

                @error('location_address')
                    <p class="ed-help-text ed-error">{{ $message }}</p>
                @enderror

                <input type="hidden" name="location_lat" id="ed-location-lat" value="{{ old('location_lat', $event->location_lat) }}" />
                <input type="hidden" name="location_lng" id="ed-location-lng" value="{{ old('location_lng', $event->location_lng) }}" />
                <input type="hidden" name="location_place_id" id="ed-location-place-id" value="{{ old('location_place_id', $event->location_place_id) }}" />
                <input type="hidden" name="location_formatted_address" id="ed-location-formatted" value="{{ old('location_formatted_address', $event->location_formatted_address) }}" />
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Event modules') }}</h2>
                <p class="ed-section-desc">{{ __('Same options as when you created the event. Choose what appears in your organizer dashboard.') }}</p>
            </div>

            <div class="ed-form-section-gap">
                <div class="ed-feature-grid ed-feature-grid-modules">
                    <label class="ed-feature {{ $feature('registration') ? 'ed-feature-active' : '' }}" data-feature-card>
                        <input class="ed-feature-input" type="checkbox" name="modules[]" value="registration" @checked($feature('registration')) />
                        <span class="ed-feature-icon" aria-hidden="true"></span>
                        <span class="ed-feature-label">Registration</span>
                    </label>
                    <label class="ed-feature {{ $feature('fundraising') ? 'ed-feature-active' : '' }}" data-feature-card>
                        <input class="ed-feature-input" type="checkbox" name="modules[]" value="fundraising" @checked($feature('fundraising')) />
                        <span class="ed-feature-icon" aria-hidden="true"></span>
                        <span class="ed-feature-label">Fundraising</span>
                    </label>
                    <label class="ed-feature {{ $feature('expo') ? 'ed-feature-active' : '' }}" data-feature-card>
                        <input class="ed-feature-input" type="checkbox" name="modules[]" value="expo" @checked($feature('expo')) />
                        <span class="ed-feature-icon" aria-hidden="true"></span>
                        <span class="ed-feature-label">Expo</span>
                    </label>
                    <label class="ed-feature {{ $feature('sessions') ? 'ed-feature-active' : '' }}" data-feature-card>
                        <input class="ed-feature-input" type="checkbox" name="modules[]" value="sessions" @checked($feature('sessions')) />
                        <span class="ed-feature-icon" aria-hidden="true"></span>
                        <span class="ed-feature-label">Sessions</span>
                    </label>
                    <label class="ed-feature {{ $feature('networking') ? 'ed-feature-active' : '' }}" data-feature-card>
                        <input class="ed-feature-input" type="checkbox" name="modules[]" value="networking" @checked($feature('networking')) />
                        <span class="ed-feature-icon" aria-hidden="true"></span>
                        <span class="ed-feature-label">Networking</span>
                    </label>
                    <label class="ed-feature {{ $feature('main_stage') ? 'ed-feature-active' : '' }}" data-feature-card>
                        <input class="ed-feature-input" type="checkbox" name="modules[]" value="main_stage" @checked($feature('main_stage')) />
                        <span class="ed-feature-icon" aria-hidden="true"></span>
                        <span class="ed-feature-label">Main Stage Sessions</span>
                    </label>
                </div>
                @error('modules')
                    <p class="ed-help-text ed-error" style="margin-top:0.5rem">{{ $message }}</p>
                @enderror
                @error('modules.*')
                    <p class="ed-help-text ed-error" style="margin-top:0.5rem">{{ $message }}</p>
                @enderror
            </div>

            <div class="ed-form-section-gap ed-switch-row">
                <div>
                    <div class="ed-switch-title">Allow attendees to access event app after event ends</div>
                </div>
                <label class="ed-switch">
                    <input type="checkbox" name="allow_post_event_access" value="1" @checked((bool) old('allow_post_event_access', $event->allow_post_event_access)) />
                    <span class="ed-switch-ui" aria-hidden="true"></span>
                </label>
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Media') }}</h2>
                <p class="ed-section-desc">{{ __('Banner-style logo for the event experience (separate from the square listing thumbnail above).') }}</p>
            </div>

            <div class="ed-form-section-gap">
                <div class="ed-logo-head">
                    <div>
                        <div class="ed-label">Event Logo</div>
                        <div class="ed-help">Upload a wide banner image. This will appear across the event experience.</div>
                    </div>
                </div>
                @php
                    $eventLogoUrl = null;
                    if (is_string($event->event_logo) && trim($event->event_logo) !== '') {
                        $eventLogoUrl = asset('storage/'.ltrim($event->event_logo, '/'));
                    }
                @endphp
                <div class="ed-logo">
                    <img
                        src="{{ old('logo_preview', $eventLogoUrl ?: 'https://via.placeholder.com/1200x320?text=Event+Logo') }}"
                        alt="Event logo preview"
                        class="ed-logo-img"
                        data-image-preview
                    />
                    <label class="ed-logo-btn">
                        Change Image
                        <input type="file" name="event_logo" class="sr-only" accept="image/*" data-image-input />
                    </label>
                    @error('event_logo')
                        <p class="ed-help-text ed-error" style="margin-top:.5rem">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Optional timing') }}</h2>
                <p class="ed-section-desc">{{ __('Pre-event hub access and detailed schedule slots.') }}</p>
            </div>

            <div class="ed-form-section-gap">
                <label class="ed-label" for="edit_pre_event_access_at">Pre-Event Access Starts:</label>
                <input id="edit_pre_event_access_at" name="pre_event_access_at" class="ed-input" type="text"
                    value="{{ old('pre_event_access_at', $fmtDt($preAccessAt)) }}"
                    placeholder="Select date &amp; time (optional)" autocomplete="off" />
            </div>

            <div class="ed-form-section-gap">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem">
                    <div>
                        <div class="ed-label" style="margin-bottom:0">Schedule Slots <span style="font-size:.8em;font-weight:400;color:#9ca3af">(optional)</span></div>
                        <div class="ed-help" style="font-size:.8125rem;color:#6b7280;margin-top:.15rem">Multiple time blocks on the same or different days.</div>
                    </div>
                    <button type="button" id="ed-add-slot-btn" class="ed-btn ed-btn-secondary" style="white-space:nowrap">+ Add slot</button>
                </div>
                <div id="ed-schedule-slots">
                    @foreach($event->schedules as $si => $slot)
                    <div class="schedule-slot-row" data-slot-idx="{{ $si }}">
                        <div class="schedule-slot-grid">
                            <div class="schedule-slot-field schedule-slot-label">
                                <label class="ed-label">Label <span style="font-weight:400;color:#9ca3af">(optional)</span></label>
                                <input type="text" name="schedules[{{ $si }}][label]" class="ed-input" placeholder="e.g. Day 1 Morning" value="{{ old('schedules.'.$si.'.label', $slot->label ?? '') }}">
                            </div>
                            <div class="schedule-slot-field">
                                <label class="ed-label">Starts at</label>
                                <input type="text" name="schedules[{{ $si }}][starts_at]" id="ed-slot-start-{{ $si }}" class="ed-input slot-start" placeholder="Select…" value="{{ old('schedules.'.$si.'.starts_at', $slot->starts_at?->format('Y-m-d\TH:i') ?? '') }}" autocomplete="off">
                            </div>
                            <div class="schedule-slot-field">
                                <label class="ed-label">Ends at</label>
                                <input type="text" name="schedules[{{ $si }}][ends_at]" id="ed-slot-end-{{ $si }}" class="ed-input slot-end" placeholder="Select…" value="{{ old('schedules.'.$si.'.ends_at', $slot->ends_at?->format('Y-m-d\TH:i') ?? '') }}" autocomplete="off">
                                <p class="slot-err" style="display:none;color:#dc2626;font-size:.8125rem;margin-top:.2rem">End must be after start.</p>
                            </div>
                            <div class="schedule-slot-remove">
                                <button type="button" class="remove-slot-btn" title="Remove slot">&#x2715;</button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="ed-form-section-head">
                <h2 class="ed-section-title">{{ __('Visibility') }}</h2>
                <p class="ed-section-desc">{{ __('Control whether the event is listed publicly.') }}</p>
            </div>

            <div class="ed-form-section-gap ed-switch-card">
                <div class="ed-switch-card-left">
                    <div class="ed-switch-title">This is a Private Event</div>
                    <div class="ed-switch-desc">Your event URL will be unlisted and unsearchable.</div>
                </div>
                <label class="ed-switch">
                    <input type="hidden" name="is_private" value="0" />
                    <input type="checkbox" name="is_private" value="1" @checked(filter_var(old('is_private', $event->is_private ? '1' : '0'), FILTER_VALIDATE_BOOLEAN)) />
                    <span class="ed-switch-ui" aria-hidden="true"></span>
                </label>
            </div>
            </fieldset>

            <div class="ed-actions">
                <a href="{{ route('organizer.events.index') }}" class="ed-btn ed-btn-secondary">Cancel</a>
                @unless ($readOnlyOrganizerEvent)
                    <button type="submit" class="ed-btn ed-btn-primary">Save</button>
                @endunless
            </div>
        </form>
    </div>

    {{-- Page-specific styles --}}
    <style>
        /* Red error copy: primary rules in app.css (.ed-event-form-shell .ed-help-text.ed-error) */
        .ed-help-text.ed-error { color: rgb(220 38 38) !important; font-size: .8125rem; margin-top: .25rem; }
        .ed-input.ed-input-invalid, .ed-select.ed-input-invalid { border-color: #f87171 !important; box-shadow: 0 0 0 1px #fecaca; }
        .event-datetime-split.is-invalid .ed-input { border-color: #f87171 !important; }
        .ed-link-btn { background: none; border: none; padding: 0; color: #6366f1; cursor: pointer; font-size: inherit; text-decoration: underline; }
        .ed-link-btn:hover { color: #4f46e5; }
        .pac-container { z-index: 99999 !important; }
    </style>

    @include('partials.ckeditor-4-standard')

    @once('organizer-event-edit-dropify')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/css/dropify.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/js/dropify.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    @endonce

    {{-- Flatpickr: loaded once via events.partials.event-datetime-split (event start/end fields above). --}}
    @if(config('services.google.maps_api_key'))
    <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_api_key') }}&libraries=places&callback=initGooglePlacesEdit" async defer></script>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        (function initEditThumbnailDropify() {
            var $ = window.jQuery;
            var $input = $('#edit-thumbnail-input');
            if (!$ || !$input.length || typeof $.fn.dropify !== 'function') {
                return;
            }
            $input.dropify({
                height: 220,
                maxFileSize: '5M',
                messages: {
                    default: @json(__('Drag and drop a thumbnail here or click')),
                    replace: @json(__('Drag and drop or click to replace')),
                    remove: @json(__('Remove')),
                    error: @json(__('Something went wrong.')),
                },
            });
        })();

        var dtOpts = {
            enableTime: true,
            dateFormat: 'Y-m-dTH:i',
            altInput: true,
            altFormat: 'm/d/Y H:i',
            time_24hr: true,
            allowInput: false,
        };

        flatpickr('#edit_pre_event_access_at', Object.assign({}, dtOpts));

        function showClientFieldError(errId, message) {
            var el = document.getElementById(errId);
            if (!el) return;
            el.textContent = message || '';
            el.style.display = message ? 'block' : 'none';
        }

        function clearClientFieldError(errId) {
            showClientFieldError(errId, '');
        }

        function setInputInvalid(el, invalid) {
            if (!el) return;
            if (invalid) el.classList.add('ed-input-invalid');
            else el.classList.remove('ed-input-invalid');
        }

        function setDatetimeWrapInvalid(fieldName, invalid) {
            var hidden = document.getElementById(fieldName);
            var wrap = hidden ? hidden.closest('.event-datetime-split') : null;
            if (!wrap) return;
            if (invalid) wrap.classList.add('is-invalid');
            else wrap.classList.remove('is-invalid');
        }

        function refreshOrganizerDatetimeMessages() {
            var startEl = document.getElementById('starts_at');
            var endEl = document.getElementById('ends_at');
            var startVal = startEl ? startEl.value.trim() : '';
            var endVal = endEl ? endEl.value.trim() : '';
            if (startVal) {
                clearClientFieldError('js-val-starts_at');
                setDatetimeWrapInvalid('starts_at', false);
            }
            if (!endVal) {
                return;
            }
            if (startVal && endVal <= startVal) {
                showClientFieldError('js-val-ends_at', 'End date and time must be after the start.');
                setDatetimeWrapInvalid('ends_at', true);
            } else {
                var endMsg = document.getElementById('js-val-ends_at');
                if (endMsg && endMsg.textContent === 'End date and time must be after the start.') {
                    clearClientFieldError('js-val-ends_at');
                }
                setDatetimeWrapInvalid('ends_at', false);
            }
        }
        window.validateOrganizerEventDates = refreshOrganizerDatetimeMessages;

        function runOrganizerEventClientValidation() {
            var ok = true;
            var nameInp = document.getElementById('name');
            if (nameInp && !String(nameInp.value || '').trim()) {
                showClientFieldError('js-val-name', 'Please enter an event name.');
                setInputInvalid(nameInp, true);
                ok = false;
            } else if (nameInp) {
                clearClientFieldError('js-val-name');
                setInputInvalid(nameInp, false);
            }

            var startEl = document.getElementById('starts_at');
            var endEl = document.getElementById('ends_at');
            var startVal = startEl ? startEl.value.trim() : '';
            var endVal = endEl ? endEl.value.trim() : '';

            if (!startVal) {
                showClientFieldError('js-val-starts_at', 'Please set when the event starts.');
                setDatetimeWrapInvalid('starts_at', true);
                ok = false;
            } else {
                clearClientFieldError('js-val-starts_at');
                setDatetimeWrapInvalid('starts_at', false);
            }

            if (!endVal) {
                showClientFieldError('js-val-ends_at', 'Please set when the event ends.');
                setDatetimeWrapInvalid('ends_at', true);
                ok = false;
            } else if (startVal && endVal && endVal <= startVal) {
                showClientFieldError('js-val-ends_at', 'End date and time must be after the start.');
                setDatetimeWrapInvalid('ends_at', true);
                ok = false;
            } else {
                if (endVal) {
                    clearClientFieldError('js-val-ends_at');
                    setDatetimeWrapInvalid('ends_at', false);
                }
            }

            var tzSel = document.getElementById('edit_timezone');
            if (tzSel && !String(tzSel.value || '').trim()) {
                ok = false;
            }

            var fmtSel = document.getElementById('edit_event_format');
            if (fmtSel && !String(fmtSel.value || '').trim()) {
                showClientFieldError('js-val-event_format', 'Please choose an event format.');
                setInputInvalid(fmtSel, true);
                ok = false;
            } else if (fmtSel) {
                clearClientFieldError('js-val-event_format');
                setInputInvalid(fmtSel, false);
            }

            if (!ok) {
                var firstErr = form.querySelector('.ed-input-invalid, .event-datetime-split.is-invalid');
                if (firstErr) {
                    try { firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e2) {}
                }
            }

            return ok;
        }

        var form = document.querySelector('[data-event-details-form]');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (typeof window.syncEventDatetimeHiddenFields === 'function') {
                    window.syncEventDatetimeHiddenFields();
                }
                clearClientFieldError('js-val-name');
                clearClientFieldError('js-val-starts_at');
                clearClientFieldError('js-val-ends_at');
                clearClientFieldError('js-val-event_format');
                var nameClear = document.getElementById('name');
                var fmtClear = document.getElementById('edit_event_format');
                if (nameClear) setInputInvalid(nameClear, false);
                if (fmtClear) setInputInvalid(fmtClear, false);
                setDatetimeWrapInvalid('starts_at', false);
                setDatetimeWrapInvalid('ends_at', false);

                if (!runOrganizerEventClientValidation()) {
                    e.preventDefault();
                }
            });

            var nameInp = document.getElementById('name');
            if (nameInp) {
                nameInp.addEventListener('input', function () {
                    if (String(nameInp.value || '').trim()) {
                        clearClientFieldError('js-val-name');
                        setInputInvalid(nameInp, false);
                    }
                });
            }

            var fmtSel = document.getElementById('edit_event_format');
            if (fmtSel) {
                fmtSel.addEventListener('change', function () {
                    if (String(fmtSel.value || '').trim()) {
                        clearClientFieldError('js-val-event_format');
                        setInputInvalid(fmtSel, false);
                    }
                });
            }

            form.addEventListener('event-datetime-synced', function (ev) {
                var d = ev.detail || {};
                var field = d.field;
                var hidden = document.getElementById(field);
                if (!hidden) return;
                if (hidden.value && hidden.value.trim()) {
                    clearClientFieldError('js-val-' + field);
                    setDatetimeWrapInvalid(field, false);
                }
                refreshOrganizerDatetimeMessages();
            });
        }

        // Location address: Places vs manual toggle
        var edPlacesWrap = document.getElementById('ed-places-wrap');
        var edManualWrap = document.getElementById('ed-manual-wrap');
        var edHidden     = document.getElementById('ed-location-address-hidden');
        var edTA         = document.getElementById('ed-location-address');

        function edActivateManual() {
            edPlacesWrap.style.display = 'none';
            edManualWrap.style.display = '';
            edTA.disabled     = false;
            edHidden.disabled = true;
            edTA.focus();
        }
        function edActivatePlaces() {
            edManualWrap.style.display = 'none';
            edPlacesWrap.style.display = '';
            edTA.disabled     = true;
            edHidden.disabled = false;
            edHidden.value = '';
            edTA.value     = '';
            document.getElementById('ed-places-input').value = '';
            document.getElementById('ed-places-input').focus();
        }

        var btnManual = document.getElementById('ed-switch-to-manual');
        var btnPlaces = document.getElementById('ed-switch-to-places');
        if (btnManual) btnManual.addEventListener('click', edActivateManual);
        if (btnPlaces) btnPlaces.addEventListener('click', edActivatePlaces);
        if (edTA) edTA.addEventListener('input', function () { edHidden.value = edTA.value; });
    });

    // ── Schedule slots (edit page) ────────────────────────────────────────
    var edSlotContainer = document.getElementById('ed-schedule-slots');
    var edAddSlotBtn    = document.getElementById('ed-add-slot-btn');
    var edSlotIndex     = {{ $event->schedules->count() }};

    function edGetEventBounds() {
        var startVal = (document.getElementById('starts_at') || {}).value || '';
        var endVal   = (document.getElementById('ends_at') || {}).value || '';
        return {
            minDate: startVal ? startVal : null,
            maxDate: endVal ? endVal : null,
        };
    }

    function edApplyBoundsToSlotPickers() {
        var bounds = edGetEventBounds();
        if (!edSlotContainer) return;
        edSlotContainer.querySelectorAll('.slot-start, .slot-end').forEach(function (el) {
            if (el && el._flatpickr) {
                el._flatpickr.set('minDate', bounds.minDate);
                el._flatpickr.set('maxDate', bounds.maxDate);
            }
        });
    }

    var edSlotDtOpts = {
        enableTime: true,
        dateFormat: 'Y-m-dTH:i',
        altInput: true,
        altFormat: 'm/d/Y H:i',
        time_24hr: true,
        allowInput: false,
    };

    // Init flatpickr on pre-rendered slots (loaded from DB).
    edSlotContainer.querySelectorAll('[id^="ed-slot-start-"]').forEach(function (el) {
        var idx = el.id.replace('ed-slot-start-', '');
        var row = el.closest('.schedule-slot-row');
        var bounds = edGetEventBounds();
        flatpickr(el, Object.assign({}, edSlotDtOpts, bounds, { onChange: function() { edValidateSlot(row); } }));
        var endEl = document.getElementById('ed-slot-end-' + idx);
        if (endEl) flatpickr(endEl, Object.assign({}, edSlotDtOpts, bounds, { onChange: function() { edValidateSlot(row); } }));
        var removeBtn = row.querySelector('.remove-slot-btn');
        if (removeBtn) removeBtn.addEventListener('click', function () { row.remove(); });
    });

    function edAddSlot(data) {
        data = data || {};
        var idx = edSlotIndex++;
        var row = document.createElement('div');
        row.className = 'schedule-slot-row';
        row.setAttribute('data-slot-idx', idx);
        row.innerHTML =
            '<div class="schedule-slot-grid">' +
                '<div class="schedule-slot-field schedule-slot-label">' +
                    '<label class="ed-label">Label <span style="font-weight:400;color:#9ca3af">(optional)</span></label>' +
                    '<input type="text" name="schedules[' + idx + '][label]" class="ed-input" placeholder="e.g. Day 1 Morning" value="' + (data.label || '') + '">' +
                '</div>' +
                '<div class="schedule-slot-field">' +
                    '<label class="ed-label">Starts at</label>' +
                    '<input type="text" name="schedules[' + idx + '][starts_at]" id="ed-slot-start-' + idx + '" class="ed-input slot-start" placeholder="Select…" value="' + (data.starts_at || '') + '" autocomplete="off">' +
                '</div>' +
                '<div class="schedule-slot-field">' +
                    '<label class="ed-label">Ends at</label>' +
                    '<input type="text" name="schedules[' + idx + '][ends_at]" id="ed-slot-end-' + idx + '" class="ed-input slot-end" placeholder="Select…" value="' + (data.ends_at || '') + '" autocomplete="off">' +
                    '<p class="slot-err" style="display:none;color:#dc2626;font-size:.8125rem;margin-top:.2rem">End must be after start.</p>' +
                '</div>' +
                '<div class="schedule-slot-remove">' +
                    '<button type="button" class="remove-slot-btn" title="Remove slot">&#x2715;</button>' +
                '</div>' +
            '</div>';

        edSlotContainer.appendChild(row);

        var bounds = edGetEventBounds();
        flatpickr('#ed-slot-start-' + idx, Object.assign({}, edSlotDtOpts, bounds, {
            onChange: function() { edValidateSlot(row); }
        }));
        flatpickr('#ed-slot-end-' + idx, Object.assign({}, edSlotDtOpts, bounds, {
            onChange: function() { edValidateSlot(row); }
        }));

        row.querySelector('.remove-slot-btn').addEventListener('click', function () { row.remove(); });
    }

    function edValidateSlot(row) {
        var s = row.querySelector('.slot-start').value;
        var e = row.querySelector('.slot-end').value;
        var err = row.querySelector('.slot-err');
        if (s && e && e <= s) { err.style.display = 'block'; return false; }
        err.style.display = 'none';
        return true;
    }

    edAddSlotBtn.addEventListener('click', function () { edAddSlot(); });

    // Keep slot pickers constrained when the main event dates change.
    var mainStart = document.getElementById('starts_at');
    var mainEnd   = document.getElementById('ends_at');
    if (mainStart) mainStart.addEventListener('change', edApplyBoundsToSlotPickers);
    if (mainEnd) mainEnd.addEventListener('change', edApplyBoundsToSlotPickers);

    function initGooglePlacesEdit() {
        var input = document.getElementById('ed-places-input');
        if (!input) return;
        var ac = new google.maps.places.Autocomplete(input, { types: ['geocode', 'establishment'] });
        ac.addListener('place_changed', function () {
            var place = ac.getPlace();
            var addr  = place.formatted_address || place.name || input.value;
            document.getElementById('ed-location-address-hidden').value = addr;
            var nameInput = document.getElementById('edit_location_name');
            if (nameInput && !nameInput.value && place.name) { nameInput.value = place.name; }
            var latEl = document.getElementById('ed-location-lat');
            var lngEl = document.getElementById('ed-location-lng');
            var pidEl = document.getElementById('ed-location-place-id');
            var fmtEl = document.getElementById('ed-location-formatted');
            if (place.geometry && place.geometry.location) {
                if (latEl) latEl.value = String(place.geometry.location.lat());
                if (lngEl) lngEl.value = String(place.geometry.location.lng());
            }
            if (pidEl && place.place_id) pidEl.value = place.place_id;
            if (fmtEl && place.formatted_address) fmtEl.value = place.formatted_address;
        });
    }
    </script>
@endsection

