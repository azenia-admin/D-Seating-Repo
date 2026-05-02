@extends('layouts.organizer')

@section('title', 'Create Event • Step 3')
@section('page_title', 'Create Event')
@section('page_subtitle')
    @php
        $_modules = $modules ?? [];
        $_fundraisingEnabled = in_array('fundraising', $_modules, true);
    @endphp
    @if ($_fundraisingEnabled)
        {{ __('Step 3 of 3 — event details & URL slug generation.') }}
    @else
        {{ __('Step 2 of 2 — event details & URL slug generation.') }}
    @endif
@endsection

@section('content')
    @php
        $modules = $modules ?? [];
        $fundraisingEnabled = in_array('fundraising', $modules, true);
        $wizardTotalSteps = $fundraisingEnabled ? 3 : 2;
        $wizardDisplayStep = $fundraisingEnabled ? 3 : 2;
        $wizardModuleLabels = [
            'registration' => 'Registration',
            'fundraising' => 'Fundraising',
            'expo' => 'Expo',
            'sessions' => 'Sessions',
            'networking' => 'Networking',
            'main_stage' => 'Main Stage Sessions',
        ];
        $wizardFundraisingToolLabels = [
            'donation_page' => 'Donation Page',
            'auction' => 'Auction',
            'fund_a_need' => 'Fund a Need',
            'raffle' => 'Raffle',
            'text_to_give' => 'Text to Give',
        ];
    @endphp
    @include('events.wizard._steps', ['displayStep' => $wizardDisplayStep, 'totalSteps' => $wizardTotalSteps])

    <form method="POST" action="{{ route('events.wizard.step3.store') }}" class="form-wrap wizard-step3 events-step-3" data-wizard-step3 enctype="multipart/form-data" novalidate>
        @csrf
        <div class="form-card">
            <section>
                <div class="section-head">
                    <h2 class="section-title">Event details</h2>
                    <p class="section-desc">A unique slug will be generated automatically from the event name.</p>
                </div>
                <div class="section-divider">
                    <div class="form-grid">
                        <div class="col-span-full">
                            <label class="form-label" for="wizard_event_name">Event name <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input id="wizard_event_name" name="name" value="{{ old('name', $values['name'] ?? '') }}" class="input @error('name') !border-red-400 focus:!border-red-500 focus:!ring-red-100 @enderror" data-wizard-event-name data-js-wizard-validate="name" />
                            <p class="help-text help-text-error" id="js-val-wizard-name" style="display:none" role="alert"></p>
                            @error('name')
                                <p class="help-text">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-full wizard-thumbnail-dropify event-thumbnail-dropify">
                            <label class="form-label">Thumbnail image <span class="text-red-600">*</span></label>
                            <p class="help-text">This image is shown on the homepage and events listing cards.</p>
                            <input
                                type="file"
                                id="wizard-thumbnail-input"
                                name="thumbnail_image"
                                class="dropify"
                                accept="image/jpeg,image/png,image/gif,image/webp"
                                data-js-wizard-validate="thumbnail"
                            >
                            <p class="help-text help-text-error" id="js-val-wizard-thumbnail" style="display:none" role="alert"></p>
                            @error('thumbnail_image')
                                <p class="help-text help-text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-full">
                            <label class="form-label">Event URL</label>
                            @php
                                $publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
                                $publicBaseDomain = is_string($publicBaseDomain) ? trim($publicBaseDomain) : '';
                                $appUrl = (string) config('app.url');
                                $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'https';
                                $urlBase = $publicBaseDomain !== ''
                                    ? ($scheme . '://' . '{slug}.' . $publicBaseDomain)
                                    : (url('/events') . '/{slug}');
                                $initialSlug = (string) old('slug', $values['slug'] ?? '');
                                $initialUrl = str_replace('{slug}', $initialSlug !== '' ? $initialSlug : '', $urlBase);
                            @endphp
                            <input class="input" value="{{ $initialUrl }}" readonly data-wizard-event-url data-wizard-url-base="{{ $urlBase }}" />
                            <input type="hidden" name="slug" value="{{ old('slug', '') }}" data-wizard-slug />
                            @error('slug')
                                <p class="help-text">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-full">
                            <label class="form-label" for="event-description">Description</label>
                            <textarea
                                name="description"
                                id="event-description"
                                class="textarea richtext-editor"
                                rows="6"
                                placeholder="Write a short description…"
                            >{{ old('description', $values['description'] ?? '') }}</textarea>
                            @error('description')
                                <p class="help-text">{{ $message }}</p>
                            @enderror
                        </div>

                        @php
                            $wizardStartsAt = old('starts_at', $values['starts_at'] ?? '');
                            $wizardEndsAt = old('ends_at', $values['ends_at'] ?? '');
                        @endphp
                        <div>
                            <label class="form-label" for="starts_at">Event Starts <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                id="starts_at"
                                name="starts_at"
                                class="input js-wizard-event-main-datetime"
                                value="{{ $wizardStartsAt }}"
                                placeholder="Select…"
                                autocomplete="off"
                                data-js-wizard-validate="starts_at"
                            >
                            <p class="help-text help-text-error" id="js-val-wizard-starts_at" style="display:none" role="alert"></p>
                            @error('starts_at')
                                <p class="help-text help-text-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="form-label" for="ends_at">Event Ends <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                id="ends_at"
                                name="ends_at"
                                class="input js-wizard-event-main-datetime"
                                value="{{ $wizardEndsAt }}"
                                placeholder="Select…"
                                autocomplete="off"
                                data-js-wizard-validate="ends_at"
                            >
                            <p class="help-text help-text-error" id="js-val-wizard-ends_at" style="display:none" role="alert"></p>
                            @error('ends_at')
                                <p class="help-text help-text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-full grid grid-cols-12 gap-5">
                            <div class="col-span-12 md:col-span-6">
                                <label class="form-label" for="timezone_select">Timezone <span class="text-red-600" aria-hidden="true">*</span></label>
                                @php
                                    $tzIdentifiers = DateTimeZone::listIdentifiers();
                                    $currentTz = old('timezone', $values['timezone'] ?? 'UTC');
                                @endphp
                                <select name="timezone" id="timezone_select" class="select" data-js-wizard-validate="timezone">
                                    @foreach ($tzIdentifiers as $tz)
                                        <option value="{{ $tz }}" @selected($currentTz === $tz)>{{ $tz }}</option>
                                    @endforeach
                                </select>
                                <p class="help-text help-text-error" id="js-val-wizard-timezone" style="display:none" role="alert"></p>
                                @error('timezone')
                                    <p class="help-text">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="form-label" for="wizard_event_format">Event format <span class="text-red-600" aria-hidden="true">*</span></label>
                                <select id="wizard_event_format" name="event_format" class="select" data-js-wizard-validate="event_format">
                                    @foreach (['in_person' => 'In person', 'virtual' => 'Virtual', 'hybrid' => 'Hybrid'] as $k => $lbl)
                                        <option value="{{ $k }}" @selected(old('event_format', $values['event_format'] ?? null) === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                @error('event_format')
                                    <p class="help-text">{{ $message }}</p>
                                @enderror
                                <p class="help-text help-text-error" id="js-val-wizard-event_format" style="display:none" role="alert"></p>
                            </div>
                        </div>

                        <div>
                            <label class="form-label" for="wizard_seats">Number of seats <span class="text-slate-500 font-normal">(optional)</span></label>
                            <input type="number" id="wizard_seats" name="seats" min="1" value="{{ old('seats', $values['seats'] ?? '') }}" class="input" placeholder="{{ __('Leave blank — set from seat map when you publish') }}" data-js-wizard-validate="seats" />
                            <p class="help-text">{{ __('For seated events, overall capacity is updated automatically when you publish the seat map. You can enter a starting hint here if you like.') }}</p>
                            <p class="help-text help-text-error" id="js-val-wizard-seats" style="display:none" role="alert"></p>
                            @error('seats')
                                <p class="help-text">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">Location name</label>
                            <input name="location_name" value="{{ old('location_name', $values['location_name'] ?? '') }}" class="input" placeholder="Venue name (optional)" />
                            @error('location_name')
                                <p class="help-text">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="form-label">Private event</label>
                            <div class="ed-switch-card">
                                <div class="ed-switch-card-left">
                                    <div class="ed-switch-title">Restrict public access</div>
                                    <div class="ed-switch-desc">Private events are not accessible publicly.</div>
                                </div>
                                <label class="ed-switch">
                                    <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $values['is_private'] ?? false)) />
                                    <span class="ed-switch-ui" aria-hidden="true"></span>
                                </label>
                            </div>
                        </div>

                        <div class="col-span-full" id="location-address-wrap">
                            <label class="form-label">Location address</label>

                            @php $savedAddress = old('location_address', $values['location_address'] ?? ''); @endphp

                            {{-- Google Places autocomplete input (visible by default) --}}
                            <div id="places-wrap" style="{{ $savedAddress ? 'display:none' : '' }}">
                                <input
                                    id="places-input"
                                    type="text"
                                    class="input"
                                    placeholder="Search for a venue or address…"
                                    autocomplete="off"
                                />
                                <p class="help-text" style="margin-top:.35rem">
                                    Can't find it?
                                    <button type="button" id="switch-to-manual" class="link-btn">Enter address manually</button>
                                </p>
                            </div>

                            {{-- Manual / custom text fallback --}}
                            <div id="manual-wrap" style="{{ $savedAddress ? '' : 'display:none' }}">
                                <textarea
                                    name="location_address"
                                    id="location_address"
                                    rows="3"
                                    class="textarea"
                                    placeholder="Type a full address…"
                                    {{ $savedAddress ? '' : 'disabled' }}
                                >{{ $savedAddress }}</textarea>
                                <p class="help-text" style="margin-top:.35rem">
                                    <button type="button" id="switch-to-places" class="link-btn">Search on Google Maps instead</button>
                                </p>
                            </div>

                            {{-- Hidden input carries the value when Places is active --}}
                            <input type="hidden" name="location_address" id="location_address_hidden" value="{{ $savedAddress }}" {{ $savedAddress ? 'disabled' : '' }} />

                            @error('location_address')
                                <p class="help-text">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </section>

            <section>
                <div class="section-head">
                    <h2 class="section-title">Schedule slots <span style="font-size:.8em;font-weight:400;color:#6b7280">(optional)</span></h2>
                    <p class="section-desc">Add multiple time slots if your event runs across several days or has multiple sessions on the same day. Leave empty to use the start &amp; end dates above as a single block.</p>
                </div>
                <div class="section-divider">
                    <div id="schedule-slots"></div>
                    <button type="button" id="add-slot-btn" class="btn-ghost" style="margin-top:.75rem">+ Add slot</button>
                </div>
            </section>

            <section>
                <div class="section-head">
                    <h2 class="section-title">Selected modules</h2>
                    <p class="section-desc">Saved from steps 1–2. Review what will be enabled for this event.</p>
                </div>
                <div class="section-divider">
                    <div class="wizard-summary-panel">
                        <div class="wizard-summary-group">
                            <p class="wizard-summary-label">Event modules</p>
                            <div class="pill-wrap wizard-summary-pills">
                                @forelse (($modules ?? []) as $m)
                                    <span class="pill pill-blue wizard-pill">{{ $wizardModuleLabels[$m] ?? \Illuminate\Support\Str::headline(str_replace('_', ' ', $m)) }}</span>
                                @empty
                                    <span class="text-sm-muted">No modules selected.</span>
                                @endforelse
                            </div>
                        </div>
                        @if (count($fundraisingTools ?? []) > 0)
                            <div class="wizard-summary-group wizard-summary-group--fundraising">
                                <p class="wizard-summary-label">Fundraising tools</p>
                                <div class="pill-wrap wizard-summary-pills">
                                    @foreach ($fundraisingTools as $t)
                                        <span class="pill pill-green wizard-pill">{{ $wizardFundraisingToolLabels[$t] ?? \Illuminate\Support\Str::headline(str_replace('_', ' ', $t)) }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <a href="{{ $fundraisingEnabled ? route('events.wizard.step2') : route('events.wizard.step1') }}" class="btn-ghost">Back</a>
                <button type="submit" class="btn-solid">Create event</button>
            </div>
        </div>
    </form>

    @once('wizard-step3-flatpickr')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    @endonce

    @once('wizard-step3-dropify')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/css/dropify.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/js/dropify.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    @endonce
    @if(config('services.google.maps_api_key'))
    <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_api_key') }}&libraries=places&callback=initGooglePlacesWizard" async defer></script>
    @endif

    @include('partials.ckeditor-4-standard')

    <style>
        .wizard-step3 .input.wizard-input-invalid,
        .wizard-step3 .select.wizard-input-invalid { border-color: #f87171 !important; box-shadow: 0 0 0 1px #fecaca; }

        /* Dropify thumbnail preview should fit and stay centered in the full placeholder area */
        .wizard-step3 .event-thumbnail-dropify .dropify-wrapper .dropify-render {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            padding: 0;
            overflow: hidden;
        }
        .wizard-step3 .event-thumbnail-dropify .dropify-wrapper .dropify-render img {
            width: 100%;
            height: 100%;
            max-width: none;
            max-height: none;
            object-fit: contain;
            object-position: center;
            margin: 0 auto;
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Slug generation (PRD) + URL preview (subdomain-first when configured).
        (function initSlugPreview() {
            var nameInput = document.querySelector('[data-wizard-event-name]');
            var slugInput = document.querySelector('[data-wizard-slug]');
            var urlInput = document.querySelector('[data-wizard-event-url]');
            if (!nameInput || !slugInput || !urlInput) return;

            var urlBase = urlInput.getAttribute('data-wizard-url-base') || '';
            function slugify(str) {
                return String(str || '')
                    .toLowerCase()
                    .trim()
                    .replace(/['"]/g, '')
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .replace(/-+/g, '-')
                    .substring(0, 80);
            }
            function updatePreview(force) {
                var current = String(slugInput.value || '').trim();
                if (!force && current !== '') {
                    // Respect server-provided/old() slug.
                } else {
                    var next = slugify(nameInput.value || '');
                    slugInput.value = next;
                    current = next;
                }
                if (urlBase.indexOf('{slug}') !== -1) {
                    urlInput.value = urlBase.replace('{slug}', current || '');
                }
            }

            // First render: generate if empty.
            updatePreview(true);

            var t = null;
            nameInput.addEventListener('input', function () {
                window.clearTimeout(t);
                t = window.setTimeout(function () {
                    updatePreview(false);
                }, 120);
            });
        })();

        (function initWizardThumbnailDropify() {
            var $ = window.jQuery;
            var $input = $('#wizard-thumbnail-input');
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

        var startInput = document.getElementById('starts_at');
        var endInput = document.getElementById('ends_at');

        function wizardShowErr(id, message) {
            var el = document.getElementById(id);
            if (!el) return;
            el.textContent = message || '';
            el.style.display = message ? 'block' : 'none';
        }
        function wizardClearErr(id) {
            wizardShowErr(id, '');
        }
        function wizardSetInvalid(el, invalid) {
            if (!el) return;
            if (invalid) el.classList.add('wizard-input-invalid');
            else el.classList.remove('wizard-input-invalid');
        }

        var ORDER_END_MSG = @json(__('End date and time must be after the start.'));

        function validateDates() {
            var startVal = startInput ? String(startInput.value || '').trim() : '';
            var endVal = endInput ? String(endInput.value || '').trim() : '';
            if (startVal) {
                wizardClearErr('js-val-wizard-starts_at');
                wizardSetInvalid(startInput, false);
            }
            if (!endVal) {
                var endMsgEmpty = document.getElementById('js-val-wizard-ends_at');
                if (endMsgEmpty && endMsgEmpty.textContent === ORDER_END_MSG) {
                    wizardClearErr('js-val-wizard-ends_at');
                }
                wizardSetInvalid(endInput, false);
                return true;
            }
            if (startVal && endVal <= startVal) {
                wizardShowErr('js-val-wizard-ends_at', ORDER_END_MSG);
                wizardSetInvalid(endInput, true);
                return false;
            }
            var endMsg = document.getElementById('js-val-wizard-ends_at');
            if (endMsg && endMsg.textContent === ORDER_END_MSG) {
                wizardClearErr('js-val-wizard-ends_at');
            }
            wizardSetInvalid(endInput, false);
            return true;
        }
        window.validateWizardStep3Dates = validateDates;

        function runWizardStep3ClientValidation() {
            var ok = true;
            var nameInp = document.getElementById('wizard_event_name');
            if (nameInp && !String(nameInp.value || '').trim()) {
                wizardShowErr('js-val-wizard-name', @json(__('Please enter an event name.')));
                wizardSetInvalid(nameInp, true);
                ok = false;
            } else if (nameInp) {
                wizardClearErr('js-val-wizard-name');
                wizardSetInvalid(nameInp, false);
            }

            var thumb = document.getElementById('wizard-thumbnail-input');
            if (thumb && !(thumb.files && thumb.files.length)) {
                wizardShowErr('js-val-wizard-thumbnail', @json(__('Please upload a thumbnail image.')));
                wizardSetInvalid(thumb, true);
                ok = false;
            } else if (thumb) {
                wizardClearErr('js-val-wizard-thumbnail');
                wizardSetInvalid(thumb, false);
            }

            var startVal = startInput ? String(startInput.value || '').trim() : '';
            var endVal = endInput ? String(endInput.value || '').trim() : '';

            if (!startVal) {
                wizardShowErr('js-val-wizard-starts_at', @json(__('Please select when the event starts.')));
                wizardSetInvalid(startInput, true);
                ok = false;
            } else {
                wizardClearErr('js-val-wizard-starts_at');
                wizardSetInvalid(startInput, false);
            }

            if (!endVal) {
                wizardShowErr('js-val-wizard-ends_at', @json(__('Please select when the event ends.')));
                wizardSetInvalid(endInput, true);
                ok = false;
            } else if (startVal && endVal <= startVal) {
                wizardShowErr('js-val-wizard-ends_at', ORDER_END_MSG);
                wizardSetInvalid(endInput, true);
                ok = false;
            } else {
                wizardClearErr('js-val-wizard-ends_at');
                wizardSetInvalid(endInput, false);
            }

            var tzSel = document.getElementById('timezone_select');
            if (tzSel && !String(tzSel.value || '').trim()) {
                wizardShowErr('js-val-wizard-timezone', @json(__('Please select a timezone.')));
                wizardSetInvalid(tzSel, true);
                ok = false;
            } else if (tzSel) {
                wizardClearErr('js-val-wizard-timezone');
                wizardSetInvalid(tzSel, false);
            }

            var fmtSel = document.getElementById('wizard_event_format');
            if (fmtSel && !String(fmtSel.value || '').trim()) {
                wizardShowErr('js-val-wizard-event_format', @json(__('Please choose an event format.')));
                wizardSetInvalid(fmtSel, true);
                ok = false;
            } else if (fmtSel) {
                wizardClearErr('js-val-wizard-event_format');
                wizardSetInvalid(fmtSel, false);
            }

            var seatsInp = document.getElementById('wizard_seats');
            var seatsRaw = seatsInp ? String(seatsInp.value || '').trim() : '';
            var seatsNum = seatsRaw === '' ? NaN : parseInt(seatsRaw, 10);
            if (seatsInp) {
                if (seatsRaw !== '' && (isNaN(seatsNum) || seatsNum < 1)) {
                    wizardShowErr('js-val-wizard-seats', @json(__('Enter a seat count of at least 1, or leave blank.')));
                    wizardSetInvalid(seatsInp, true);
                    ok = false;
                } else {
                    wizardClearErr('js-val-wizard-seats');
                    wizardSetInvalid(seatsInp, false);
                }
            }

            return ok;
        }

        (function initMainDateTimes() {
            if (!startInput || !endInput || typeof flatpickr === 'undefined') return;

            var dtOpts = {
                enableTime: true,
                dateFormat: 'Y-m-d\\TH:i',
                altInput: true,
                altFormat: 'm/d/Y H:i',
                time_24hr: true,
                allowInput: false,
            };

            var startFp = flatpickr(startInput, Object.assign({}, dtOpts, {
                minDate: new Date(),
                onChange: function () {
                    applyEndMinDate();
                    validateDates();
                },
            }));
            var endFp = flatpickr(endInput, Object.assign({}, dtOpts, {
                minDate: new Date(),
                onChange: function () {
                    validateDates();
                },
            }));

            function clearEnd() {
                try { endFp.clear(); } catch (e) {}
                if (endInput) endInput.value = '';
            }

            function applyEndMinDate() {
                var startSelected = startFp && startFp.selectedDates && startFp.selectedDates.length
                    ? startFp.selectedDates[0]
                    : null;
                endFp.set('minDate', startSelected || new Date());

                if (startInput && endInput && startInput.value && endInput.value && endInput.value <= startInput.value) {
                    clearEnd();
                }
            }

            applyEndMinDate();
            validateDates();
        })();

        var form = document.querySelector('[data-wizard-step3]');
        if (form) {
            form.addEventListener('submit', function (e) {
                [
                    'js-val-wizard-name',
                    'js-val-wizard-thumbnail',
                    'js-val-wizard-starts_at',
                    'js-val-wizard-ends_at',
                    'js-val-wizard-timezone',
                    'js-val-wizard-event_format',
                    'js-val-wizard-seats',
                ].forEach(function (id) { wizardClearErr(id); });
                var clearIds = ['wizard_event_name', 'wizard-thumbnail-input', 'starts_at', 'ends_at', 'timezone_select', 'wizard_event_format', 'wizard_seats'];
                clearIds.forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) wizardSetInvalid(el, false);
                });

                if (!runWizardStep3ClientValidation()) {
                    e.preventDefault();
                    var firstInv = form.querySelector('.wizard-input-invalid');
                    if (firstInv) {
                        try { firstInv.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (err) {}
                    }
                }
            });

            var nameInp = document.getElementById('wizard_event_name');
            if (nameInp) {
                nameInp.addEventListener('input', function () {
                    if (String(nameInp.value || '').trim()) {
                        wizardClearErr('js-val-wizard-name');
                        wizardSetInvalid(nameInp, false);
                    }
                });
            }

            var thumbInp = document.getElementById('wizard-thumbnail-input');
            if (thumbInp) {
                thumbInp.addEventListener('change', function () {
                    if (thumbInp.files && thumbInp.files.length) {
                        wizardClearErr('js-val-wizard-thumbnail');
                        wizardSetInvalid(thumbInp, false);
                    }
                });
            }

            var tzSel = document.getElementById('timezone_select');
            if (tzSel) {
                tzSel.addEventListener('change', function () {
                    if (String(tzSel.value || '').trim()) {
                        wizardClearErr('js-val-wizard-timezone');
                        wizardSetInvalid(tzSel, false);
                    }
                });
            }

            var fmtSel = document.getElementById('wizard_event_format');
            if (fmtSel) {
                fmtSel.addEventListener('change', function () {
                    if (String(fmtSel.value || '').trim()) {
                        wizardClearErr('js-val-wizard-event_format');
                        wizardSetInvalid(fmtSel, false);
                    }
                });
            }

            var seatsInp = document.getElementById('wizard_seats');
            if (seatsInp) {
                seatsInp.addEventListener('input', function () {
                    var raw = String(seatsInp.value || '').trim();
                    if (raw === '') {
                        wizardClearErr('js-val-wizard-seats');
                        wizardSetInvalid(seatsInp, false);
                        return;
                    }
                    var n = parseInt(raw, 10);
                    if (!isNaN(n) && n >= 1) {
                        wizardClearErr('js-val-wizard-seats');
                        wizardSetInvalid(seatsInp, false);
                    }
                });
            }
        }

        // Location address: Places vs manual toggle
        var placesWrap = document.getElementById('places-wrap');
        var manualWrap = document.getElementById('manual-wrap');
        var hiddenAddr = document.getElementById('location_address_hidden');
        var manualTA   = document.getElementById('location_address');

        function activateManual() {
            placesWrap.style.display = 'none';
            manualWrap.style.display = '';
            manualTA.disabled   = false;
            hiddenAddr.disabled = true;
            manualTA.focus();
        }
        function activatePlaces() {
            manualWrap.style.display = 'none';
            placesWrap.style.display = '';
            manualTA.disabled   = true;
            hiddenAddr.disabled = false;
            hiddenAddr.value = '';
            manualTA.value   = '';
            document.getElementById('places-input').value = '';
            document.getElementById('places-input').focus();
        }

        var btnManual = document.getElementById('switch-to-manual');
        var btnPlaces = document.getElementById('switch-to-places');
        if (btnManual) btnManual.addEventListener('click', activateManual);
        if (btnPlaces) btnPlaces.addEventListener('click', activatePlaces);
        if (manualTA)  manualTA.addEventListener('input', function () { hiddenAddr.value = manualTA.value; });
    });

    // ── Schedule slots ────────────────────────────────────────────────────
    var slotContainer = document.getElementById('schedule-slots');
    var addSlotBtn    = document.getElementById('add-slot-btn');
    var slotIndex     = 0;

    var slotDtOpts = {
        enableTime: true,
        dateFormat: 'Y-m-dTH:i',
        altInput: true,
        altFormat: 'm/d/Y H:i',
        time_24hr: true,
        allowInput: false,
    };

    function addSlot(data) {
        data = data || {};
        var idx = slotIndex++;
        var row = document.createElement('div');
        row.className = 'schedule-slot-row';
        row.setAttribute('data-slot-idx', idx);
        row.innerHTML =
            '<div class="schedule-slot-grid">' +
                '<div class="schedule-slot-field schedule-slot-label">' +
                    '<label class="form-label">Label <span style="font-weight:400;color:#9ca3af">(optional)</span></label>' +
                    '<input type="text" name="schedules[' + idx + '][label]" class="input" placeholder="e.g. Day 1 Morning" value="' + (data.label || '') + '">' +
                '</div>' +
                '<div class="schedule-slot-field">' +
                    '<label class="form-label">Starts at</label>' +
                    '<input type="text" name="schedules[' + idx + '][starts_at]" id="slot-start-' + idx + '" class="input slot-start" placeholder="Select…" value="' + (data.starts_at || '') + '" autocomplete="off">' +
                '</div>' +
                '<div class="schedule-slot-field">' +
                    '<label class="form-label">Ends at</label>' +
                    '<input type="text" name="schedules[' + idx + '][ends_at]" id="slot-end-' + idx + '" class="input slot-end" placeholder="Select…" value="' + (data.ends_at || '') + '" autocomplete="off">' +
                    '<p class="help-text slot-err" style="display:none">End must be after start.</p>' +
                '</div>' +
                '<div class="schedule-slot-remove">' +
                    '<button type="button" class="remove-slot-btn" title="Remove slot">&#x2715;</button>' +
                '</div>' +
            '</div>';

        slotContainer.appendChild(row);

        flatpickr('#slot-start-' + idx, Object.assign({}, slotDtOpts, {
            onChange: function() { validateSlot(row); }
        }));
        flatpickr('#slot-end-' + idx, Object.assign({}, slotDtOpts, {
            onChange: function() { validateSlot(row); }
        }));

        row.querySelector('.remove-slot-btn').addEventListener('click', function () {
            row.remove();
        });
    }

    function validateSlot(row) {
        var s = row.querySelector('.slot-start').value;
        var e = row.querySelector('.slot-end').value;
        var err = row.querySelector('.slot-err');
        if (s && e && e <= s) { err.style.display = 'block'; return false; }
        err.style.display = 'none';
        return true;
    }

    addSlotBtn.addEventListener('click', function () { addSlot(); });

    // Re-populate from old() on validation failure
    @if(old('schedules'))
    @foreach(old('schedules') as $si => $slot)
    addSlot({ label: '{{ addslashes($slot['label'] ?? '') }}', starts_at: '{{ $slot['starts_at'] ?? '' }}', ends_at: '{{ $slot['ends_at'] ?? '' }}' });
    @endforeach
    @endif

    function initGooglePlacesWizard() {
        var input = document.getElementById('places-input');
        if (!input) return;
        var ac = new google.maps.places.Autocomplete(input, { types: ['geocode', 'establishment'] });
        ac.addListener('place_changed', function () {
            var place = ac.getPlace();
            var addr  = place.formatted_address || place.name || input.value;
            document.getElementById('location_address_hidden').value = addr;
            var nameInput = document.querySelector('input[name="location_name"]');
            if (nameInput && !nameInput.value && place.name) { nameInput.value = place.name; }
        });
    }
    </script>
@endsection

