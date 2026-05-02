@extends('layouts.public')

@section('title', $event->name)

@section('content')
@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Facades\Auth;
    $eventPrimary = $event->primary_color ?: ($website?->primary_color ?: null);
    $cssPrimary = $eventPrimary ?: '#4F6EF7';
    $pageBg = $event->page_background_color ?: '#F9FAFB';
    $eventNameColor = $event->event_name_color ?: ($eventPrimary ?: '#111827');
    $tabsText = $event->tabs_text_color ?: '#0f766e';
    $tabsSelected = $event->selected_tab_text_color ?: ($eventPrimary ?: '#0f766e');
    $mediaShape = $event->media_shape ?: 'rectangular';
    // Shape-2 matches the organizer "Rounded" option (soft corners like the screenshot button).
    $eventRadius = $mediaShape === 'square' ? '0px' : '14px';

    // Keep public header/footer visible on the event details page.
    $hidePublicChrome = false;

    $designType = $event->design_type;

    $banner = $event->banner_image ?: null;
    $bannerUrl = null;
    if (is_string($banner) && trim($banner) !== '') {
        $banner = trim($banner);
        if (str_starts_with($banner, 'http')) {
            $bannerUrl = $banner;
        } else {
            $banner = ltrim($banner, '/');
            if (str_starts_with($banner, 'storage/')) {
                $banner = substr($banner, strlen('storage/'));
            }
            $bannerUrl = asset('storage/' . $banner);
        }
    }

    $coverUrl = null;
    if (is_string($event->cover_image) && trim($event->cover_image) !== '') {
        $ci = trim((string) $event->cover_image);
        if (str_starts_with($ci, 'http')) {
            $coverUrl = $ci;
        } else {
            $ci = ltrim($ci, '/');
            if (str_starts_with($ci, 'storage/')) {
                $ci = substr($ci, strlen('storage/'));
            }
            $coverUrl = asset('storage/' . $ci);
        }
    }

    $thumbnailUrl = null;
    if (is_string($event->thumbnail_image) && trim($event->thumbnail_image) !== '') {
        $ti = trim((string) $event->thumbnail_image);
        if (str_starts_with($ti, 'http')) {
            $thumbnailUrl = $ti;
        } else {
            $ti = ltrim($ti, '/');
            if (str_starts_with($ti, 'storage/')) {
                $ti = substr($ti, strlen('storage/'));
            }
            $thumbnailUrl = asset('storage/' . $ti);
        }
    }

    $carousel = $event->carousel_image ?: null;
    $carouselUrl = null;
    if (is_string($carousel) && trim($carousel) !== '') {
        $carousel = trim($carousel);
        if (str_starts_with($carousel, 'http')) {
            $carouselUrl = $carousel;
        } else {
            $carousel = ltrim($carousel, '/');
            if (str_starts_with($carousel, 'storage/')) {
                $carousel = substr($carousel, strlen('storage/'));
            }
            $carouselUrl = asset('storage/' . $carousel);
        }
    }
    $themeName = $website?->theme_name ?: ($website?->theme ?: 'classic');
    $themeName = strtolower(preg_replace('/[^a-z0-9_-]+/', '-', (string) $themeName));
    $themeName = trim($themeName, '-');
    if ($themeName === '') { $themeName = 'classic'; }

    $websiteSections = is_array($website?->sections_content) ? $website->sections_content : [];
    $websiteSectionHtml = static function (string $key) use ($websiteSections): string {
        $html = (string) ($websiteSections[$key] ?? '');

        return trim($html);
    };
@endphp
<div
    class="public-event-root theme-{{ $themeName }} bg-[#F9FAFB] min-h-[calc(100vh-var(--pub-nav-h)-1px)] py-10 sm:py-12"
    @if ($isPreview) data-public-is-preview="1" @endif
    style="
        background-image: linear-gradient(135deg, color-mix(in srgb, {{ $pageBg }} 88%, white) 0%, #ffffff 55%, color-mix(in srgb, {{ $pageBg }} 92%, white) 100%);
        --event-primary-color: {{ $cssPrimary }};
        --event-page-bg: {{ $pageBg }};
        --event-name-color: {{ $eventNameColor }};
        --event-tabs-text: {{ $tabsText }};
        --event-tabs-selected: {{ $tabsSelected }};
        --event-radius: {{ $eventRadius }};
    "
>
    <style>
        @if ($hidePublicChrome)
        /* Hide public header/footer for guests or organizers */
        .pub-nav, footer { display: none !important; }
        :root { --pub-nav-h: 0px; }
        @endif

        /* Apply the chosen "shape" to UI surfaces on the public event page */
        .public-event-root .rounded-3xl,
        .public-event-root .rounded-2xl,
        .public-event-root .rounded-xl,
        .public-event-root .rounded-lg,
        .public-event-root .rounded-md,
        .public-event-root .rounded,
        .public-event-root [data-radius]{
            border-radius: var(--event-radius) !important;
        }
        .public-event-root img{
            border-radius: var(--event-radius) !important;
        }
        /* Exclude tablist controls: rounding + bottom-border active state looks broken (curved “U” under label). */
        .public-event-root button:not([role="tab"]),
        .public-event-root a,
        .public-event-root input,
        .public-event-root textarea,
        .public-event-root select{
            border-radius: var(--event-radius) !important;
        }
    </style>
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        @if ($isPreview)
            <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                <p class="font-medium">Preview mode. This page is visible even if the event is not published.</p>
                @if (! empty($hasSeatMap))
                    <p class="mt-2 text-blue-800/90">
                        The public seat map uses your <strong>published</strong> layout. Publish changes in the seat designer so buyers see your latest seating edits.
                    </p>
                @endif
            </div>
        @endif

        <nav class="mb-6 text-sm">
            @if ($isPreview)
                <button type="button" data-preview-blocked class="font-medium hover:opacity-90 cursor-pointer border-0 bg-transparent p-0 font-[inherit]" style="color: var(--event-tabs-text);">All events</button>
            @else
                <a href="{{ route('public.events.index') }}" class="font-medium hover:opacity-90" style="color: var(--event-tabs-text);">All events</a>
            @endif
            <span class="mx-2 text-gray-300" aria-hidden="true">/</span>
            <span class="text-gray-600">{{ $event->name }}</span>
        </nav>

        <div class="public-event-page overflow-hidden rounded-3xl border border-gray-100/80 bg-white/85 shadow-[0_20px_60px_-35px_rgba(15,23,42,0.35)] backdrop-blur" data-radius>
            {{-- Hero --}}
            <div class="relative" id="event-media">
                @if ($designType === 'carousel' && $event->relationLoaded('carousels') && $event->carousels->isNotEmpty())
                    @php
                        $heroSlides = $event->carousels;
                        $heroCount = $heroSlides->count();
                        $heroSingleUrl = null;
                        if ($heroCount === 1) {
                            $img = $heroSlides->first()?->image;
                            if (is_string($img) && trim($img) !== '') {
                                $img = trim($img);
                                if (str_starts_with($img, 'http')) {
                                    $heroSingleUrl = $img;
                                } else {
                                    $img = ltrim($img, '/');
                                    if (str_starts_with($img, 'storage/')) {
                                        $img = substr($img, strlen('storage/'));
                                    }
                                    $heroSingleUrl = asset('storage/' . $img);
                                }
                            }
                        }
                    @endphp

                    @if ($heroCount === 1 && $heroSingleUrl)
                        {{-- 1 image uploaded: treat as Cover (no slider arrows) --}}
                        <div class="aspect-[16/7] w-full overflow-hidden bg-gray-100" data-radius>
                            <img src="{{ $heroSingleUrl }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                        </div>
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/35 via-black/10 to-transparent"></div>
                    @else
                        {{-- 2+ images uploaded: show carousel slider with arrows --}}
                        <div id="publicHeroCarousel" class="carousel slide">
                            <div class="carousel-inner aspect-[16/7] w-full overflow-hidden bg-gray-100" data-radius>
                                @foreach ($event->carousels as $idx => $slide)
                                    @php
                                        $img = $slide->image;
                                        $imgUrl = null;
                                        if (is_string($img) && trim($img) !== '') {
                                            $img = trim($img);
                                            if (str_starts_with($img, 'http')) {
                                                $imgUrl = $img;
                                            } else {
                                                $img = ltrim($img, '/');
                                                if (str_starts_with($img, 'storage/')) {
                                                    $img = substr($img, strlen('storage/'));
                                                }
                                                $imgUrl = asset('storage/' . $img);
                                            }
                                        }
                                    @endphp
                                    <div class="carousel-item pub-hero-slide relative h-full min-h-0 {{ $idx === 0 ? 'active' : '' }}">
                                        @if ($imgUrl)
                                            <img src="{{ $imgUrl }}" alt="{{ $slide->title ? strip_tags($slide->title) : '' }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy" />
                                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/10"></div>
                                            @if (($slide->title ?? null) || ($slide->description ?? null))
                                                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-[1] px-4 pb-24 pt-12 sm:px-6 sm:pb-28 md:pb-32">
                                                    <p class="text-[11px] font-semibold uppercase tracking-widest text-gray-300">Carousel</p>
                                                    @if ($slide->title)
                                                        <h3 class="mt-1 max-w-3xl text-2xl font-semibold tracking-tight sm:text-3xl" style="color: var(--event-primary-color);">
                                                            {{ $slide->title }}
                                                        </h3>
                                                    @endif
                                                    @if ($slide->description)
                                                        <div class="mt-3 flex max-w-3xl flex-wrap gap-2">
                                                            <span class="inline-flex rounded-full bg-white px-3 py-1.5 text-sm font-medium text-slate-800 shadow-sm">
                                                                {{ $slide->description }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <button class="carousel-control-prev" type="button" data-bs-target="#publicHeroCarousel" data-bs-slide="prev" aria-label="Previous"></button>
                            <button class="carousel-control-next" type="button" data-bs-target="#publicHeroCarousel" data-bs-slide="next" aria-label="Next"></button>
                        </div>
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-transparent"></div>
                    @endif
                @elseif ($designType === 'cover' && $coverUrl)
                    <div class="aspect-[16/7] w-full overflow-hidden bg-gray-100" data-radius>
                        <img src="{{ $coverUrl }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                    </div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/35 via-black/10 to-transparent"></div>
                @elseif ($bannerUrl)
                    <div class="aspect-[16/7] w-full overflow-hidden bg-gray-100" data-radius>
                        <img src="{{ $bannerUrl }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                    </div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/35 via-black/10 to-transparent"></div>
                @else
                    <div class="aspect-[16/7] w-full bg-gradient-to-br from-teal-50 via-white to-slate-100"></div>
                @endif

                <div class="absolute inset-x-0 bottom-0 px-5 pb-5 sm:px-6 sm:pb-6 md:px-8 md:pb-8">
                    <div
                        class="rounded-2xl border border-white/35 bg-transparent p-5 shadow-sm md:p-6"
                        style="background: linear-gradient(135deg, rgba(255, 255, 255, 0.42) 0%, rgba(255, 255, 255, 0.34) 55%, rgba(255, 255, 255, 0.26) 100%);"
                        data-radius
                    >
                        <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-700">Event</p>
                        <h1 class="mt-1 text-3xl font-semibold tracking-tight text-gray-900 sm:text-4xl" style="color: var(--event-name-color);">
                            {{ $event->name }}
                        </h1>
                        @if (is_string($event->tagline) && trim($event->tagline) !== '')
                            <p class="mt-2 max-w-2xl text-base leading-relaxed text-slate-800">
                                {{ $event->tagline }}
                            </p>
                        @endif
                        @php
                            $tz = $event->timezone ?: 'UTC';
                            $starts = $event->starts_at?->timezone($tz);
                            $ends = $event->ends_at?->timezone($tz);
                        @endphp
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                            @if ($starts && $ends)
                                <span class="inline-flex items-center rounded-full bg-slate-50 px-3 py-1 text-sm font-medium text-slate-700">
                                    {{ $starts->format('M j, Y g:i A') }} → {{ $ends->format('M j, Y g:i A') }}
                                    <span class="mx-2 text-slate-300" aria-hidden="true">·</span>
                                    {{ $tz }}
                                </span>
                            @endif
                            @if ($event->location_name || $event->location_address)
                                <span class="inline-flex items-center rounded-full bg-slate-50 px-3 py-1 text-sm font-medium text-slate-700">
                                    {{ collect([$event->location_name, $event->location_address])->filter()->implode(' · ') }}
                                </span>
                            @endif
                            @php
                                $orgName = is_string($event->organizer_name) && trim($event->organizer_name) !== ''
                                    ? trim($event->organizer_name)
                                    : (string) ($event->organizer?->name ?? '');
                                $orgEmail = is_string($event->organizer_support_email) && trim($event->organizer_support_email) !== ''
                                    ? trim($event->organizer_support_email)
                                    : (string) ($event->organizer?->email ?? '');
                            @endphp
                            @if ($orgName !== '' || $orgEmail !== '')
                                <span class="inline-flex items-center rounded-full bg-slate-50 px-3 py-1 text-sm font-medium text-slate-700">
                                    @if ($orgName !== '')
                                        Organizer: {{ $orgName }}
                                    @else
                                        Organizer
                                    @endif
                                    @if ($orgEmail !== '')
                                        <span class="mx-2 text-slate-300" aria-hidden="true">·</span>
                                        <a class="underline hover:opacity-90" href="mailto:{{ $orgEmail }}">{{ $orgEmail }}</a>
                                    @endif
                                </span>
                            @endif
                            @if (! $isPreview && $ends && $ends->lt(now()->timezone($tz)))
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-sm font-semibold text-amber-900" role="status">
                                    Event ended
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 md:p-8">
                @if (! empty($buyerDisplayLinkNotice))
                    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                        role="status">
                        {{ $buyerDisplayLinkNotice }}
                    </div>
                @endif
                @if ($buyerDisplayLinkActive ?? false)
                    <div class="mb-6 rounded-xl border border-teal-100 bg-teal-50/90 px-4 py-3 text-sm text-teal-900"
                        role="status">
                        {{ __('You are viewing a limited ticket list for this event.') }}
                        @if (! empty($buyerDisplayLinkLabel))
                            <span class="font-medium">{{ $buyerDisplayLinkLabel }}</span>
                        @endif
                    </div>
                @endif
                {{-- @if (! $isPreview)
                    @include('public.partials.access-code-panel', [
                        'event' => $event,
                        'buyerAppliedAccessCode' => $buyerAppliedAccessCode ?? null,
                        'publicAccessCodeApplyUrl' => $publicAccessCodeApplyUrl ?? null,
                        'publicAccessCodeClearUrl' => $publicAccessCodeClearUrl ?? null,
                    ])
                @endif 
                @if ($event->ticketTypes->isNotEmpty())
                    @php
                        $prices = $event->ticketTypes->pluck('price_cents')->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->values();
                        $minPrice = $prices->min();
                        $maxPrice = $prices->max();
                    @endphp
                    @if ($minPrice !== null && $maxPrice !== null)
                        <div class="mt-6 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-[color-mix(in_srgb,var(--event-primary-color)_12%,white)] px-3 py-1 text-sm font-semibold text-slate-900 ring-1 ring-black/5">
                                @if ($minPrice === $maxPrice)
                                    Tickets: ${{ number_format($minPrice / 100, 2) }}
                                @else
                                    Tickets: ${{ number_format($minPrice / 100, 2) }} – ${{ number_format($maxPrice / 100, 2) }}
                                @endif
                            </span>
                            @if (!empty($hasSeatMap ?? false))
                                <span class="inline-flex items-center rounded-full bg-slate-50 px-3 py-1 text-sm font-medium text-slate-700 ring-1 ring-black/5">
                                    Interactive seat map available
                                </span>
                            @endif
                        </div>
                    @endif
                @endif
                --}}

                @php
                    $websiteAbout = $website?->about_content;
                    $hasWebsiteAbout = is_string($websiteAbout) && trim(strip_tags($websiteAbout, '<img>')) !== '';
                    $eventDesc = $event->description;
                    $hasEventDescription = is_string($eventDesc) && trim(strip_tags($eventDesc, '<img>')) !== '';

                    // Website tabs (organizer checkboxes): only these appear as public tabs, in a fixed order.
                    $rawPublicTabs = $website && is_array($website->visible_tabs) ? $website->visible_tabs : [];
                    $publicTabAliasToKey = [
                        'about' => 'about',
                        'agenda' => 'agenda',
                        'speakers' => 'speakers',
                        'exhibitors' => 'exhibitors',
                        'donate' => 'donate',
                        'venue map' => 'venue_map',
                        'venue_map' => 'venue_map',
                        'venuemap' => 'venue_map',
                    ];
                    $publicTabLabels = [
                        'about' => __('About'),
                        'agenda' => __('Agenda'),
                        'speakers' => __('Speakers'),
                        'exhibitors' => __('Exhibitors'),
                        'donate' => __('Donate'),
                        'venue_map' => __('Venue Map'),
                    ];
                    $publicTabOrder = ['about', 'agenda', 'speakers', 'exhibitors', 'donate', 'venue_map'];
                    $showThumbnailAboveTabs = collect($rawPublicTabs)
                        ->map(fn ($t) => strtolower(trim((string) $t)))
                        ->filter()
                        ->contains('thumbnail');
                    $enabledTabKeys = collect($rawPublicTabs)
                        ->map(fn ($t) => strtolower(trim((string) $t)))
                        ->filter(fn ($t) => $t !== '' && array_key_exists($t, $publicTabAliasToKey))
                        ->map(fn ($t) => $publicTabAliasToKey[$t])
                        ->unique()
                        ->values();
                    if ($enabledTabKeys->isEmpty()) {
                        $enabledTabKeys = collect(['about']);
                    }
                    $contentTabKeys = collect($publicTabOrder)
                        ->filter(fn (string $k) => $enabledTabKeys->contains($k))
                        ->values();
                    $agendaHtmlPublic = $websiteSectionHtml('agenda');
                    $exhibitorsHtmlPublic = $websiteSectionHtml('exhibitors');
                    $donateHtmlPublic = $websiteSectionHtml('donate');
                    $venueMapHtmlPublic = $websiteSectionHtml('venue_map');
                    $publicSpeakers = ($event->relationLoaded('speakers') ? $event->speakers : collect())->filter(
                        fn ($s) => in_array((string) ($s->status ?? ''), ['confirmed', 'invited'], true)
                    );
                @endphp

                @if ($contentTabKeys->isNotEmpty())
                    <section
                        class="reg-card public-event-tabsCard mt-8 border border-slate-200 bg-white p-5 shadow-sm"
                        data-public-event-tabs
                        aria-label="{{ __('Event information') }}"
                    >
                        @if ($showThumbnailAboveTabs)
                            <div class="public-event-thumbnailStrip mb-6 border-b border-slate-100 pb-6">
                                @if ($thumbnailUrl)
                                    <div class="inline-flex max-w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-sm ring-1 ring-black/5">
                                        <img src="{{ $thumbnailUrl }}" alt="" class="max-h-48 w-auto max-w-full object-contain sm:max-h-56" loading="lazy" />
                                    </div>
                                @else
                                    <p class="text-sm text-gray-600">{{ __('No thumbnail image uploaded yet.') }}</p>
                                @endif
                            </div>
                        @endif
                        <div class="reg-tabs public-event-reg-tabs border-b border-slate-200 pb-3" role="tablist">
                            @foreach ($contentTabKeys as $idx => $tabKey)
                                @php
                                    $tabIsActive = $idx === 0;
                                    $tabLabel = $publicTabLabels[$tabKey] ?? $tabKey;
                                @endphp
                                <button
                                    type="button"
                                    class="reg-tab {{ $tabIsActive ? 'reg-tab-active' : '' }}"
                                    id="public-tab-{{ $tabKey }}"
                                    data-public-tab="{{ $tabKey }}"
                                    role="tab"
                                    aria-selected="{{ $tabIsActive ? 'true' : 'false' }}"
                                    aria-controls="public-panel-{{ $tabKey }}"
                                    tabindex="{{ $tabIsActive ? '0' : '-1' }}"
                                >{{ $tabLabel }}</button>
                            @endforeach
                        </div>
                        <div class="public-event-tabPanels pt-6">
                            @foreach ($contentTabKeys as $idx => $tabKey)
                                @php $panelActive = $idx === 0; @endphp
                                <div
                                    id="public-panel-{{ $tabKey }}"
                                    class="{{ $panelActive ? '' : 'hidden' }}"
                                    data-public-panel="{{ $tabKey }}"
                                    role="tabpanel"
                                    aria-labelledby="public-tab-{{ $tabKey }}"
                                    @unless ($panelActive) hidden @endunless
                                >
                                    @switch ($tabKey)
                                        @case ('about')
                                            <div class="flex items-baseline justify-between gap-4">
                                                <h2 class="text-lg font-semibold text-gray-900">{{ __('About') }}</h2>
                                                <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Details') }}</span>
                                            </div>
                                            @if ($hasEventDescription)
                                                <div class="prose prose-slate mt-4 max-w-none prose-headings:tracking-tight prose-a:text-teal-700 prose-a:no-underline hover:prose-a:underline prose-strong:text-slate-900">
                                                    {!! $eventDesc !!}
                                                </div>
                                            @elseif ($hasWebsiteAbout)
                                                <div class="prose prose-slate mt-4 max-w-none prose-headings:tracking-tight prose-a:text-teal-700 prose-a:no-underline hover:prose-a:underline prose-strong:text-slate-900">
                                                    {!! $websiteAbout !!}
                                                </div>
                                            @else
                                                <p class="mt-4 text-sm text-gray-600">{{ __('No description yet.') }}</p>
                                            @endif
                                            @break

                                        @case ('agenda')
                                            <div class="flex items-baseline justify-between gap-4">
                                                <h2 class="text-lg font-semibold text-gray-900">{{ __('Agenda') }}</h2>
                                                <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Schedule') }}</span>
                                            </div>
                                            @if ($agendaHtmlPublic !== '')
                                                <div class="prose prose-slate mt-4 max-w-none prose-headings:tracking-tight prose-a:text-teal-700 prose-a:no-underline hover:prose-a:underline prose-strong:text-slate-900">
                                                    {!! $agendaHtmlPublic !!}
                                                </div>
                                            @else
                                                <p class="mt-4 text-sm text-gray-600">{{ __('Agenda details coming soon.') }}</p>
                                            @endif
                                            @break

                                        @case ('speakers')
                                            <div class="flex items-baseline justify-between gap-4">
                                                <h2 class="text-lg font-semibold text-gray-900">{{ __('Speakers') }}</h2>
                                                <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Featured') }}</span>
                                            </div>
                                            @if ($publicSpeakers->isNotEmpty())
                                                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                                    @foreach ($publicSpeakers as $speaker)
                                                        @php
                                                            $photoUrl = null;
                                                            if (filled($speaker->photo_path)) {
                                                                $p = ltrim((string) $speaker->photo_path, '/');
                                                                if (str_starts_with($p, 'storage/')) {
                                                                    $p = substr($p, strlen('storage/'));
                                                                }
                                                                $photoUrl = asset('storage/'.$p);
                                                            }
                                                        @endphp
                                                        <div class="flex gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm ring-1 ring-black/5">
                                                            <div class="h-20 w-20 shrink-0 overflow-hidden rounded-full bg-gray-100">
                                                                @if ($photoUrl)
                                                                    <img src="{{ $photoUrl }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                                                                @else
                                                                    <div class="flex h-full w-full items-center justify-center text-lg font-semibold text-gray-500">
                                                                        {{ strtoupper(\Illuminate\Support\Str::substr($speaker->first_name ?? '?', 0, 1)) }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div class="min-w-0 flex-1">
                                                                <div class="font-semibold text-gray-900">{{ $speaker->full_name }}</div>
                                                                @if (filled($speaker->title))
                                                                    <div class="mt-0.5 text-sm font-medium text-gray-600">{{ $speaker->title }}</div>
                                                                @endif
                                                                @if (filled($speaker->bio))
                                                                    <div class="prose prose-sm prose-slate mt-2 max-w-none text-gray-600">{!! $speaker->bio !!}</div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="mt-4 text-sm text-gray-600">{{ __('Speaker lineup coming soon.') }}</p>
                                            @endif
                                            @break

                                        @case ('exhibitors')
                                            <div class="flex items-baseline justify-between gap-4">
                                                <h2 class="text-lg font-semibold text-gray-900">{{ __('Exhibitors') }}</h2>
                                                <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Info') }}</span>
                                            </div>
                                            @if ($exhibitorsHtmlPublic !== '')
                                                <div class="prose prose-slate mt-4 max-w-none prose-headings:tracking-tight prose-a:text-teal-700 prose-a:no-underline hover:prose-a:underline prose-strong:text-slate-900">
                                                    {!! $exhibitorsHtmlPublic !!}
                                                </div>
                                            @else
                                                <p class="mt-4 text-sm text-gray-600">{{ __('Exhibitor information coming soon.') }}</p>
                                            @endif
                                            @break

                                        @case ('donate')
                                            <div class="flex items-baseline justify-between gap-4">
                                                <h2 class="text-lg font-semibold text-gray-900">{{ __('Donate') }}</h2>
                                                <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Support') }}</span>
                                            </div>
                                            @if ($donateHtmlPublic !== '')
                                                <div class="prose prose-slate mt-4 max-w-none prose-headings:tracking-tight prose-a:text-teal-700 prose-a:no-underline hover:prose-a:underline prose-strong:text-slate-900">
                                                    {!! $donateHtmlPublic !!}
                                                </div>
                                            @else
                                                <p class="mt-4 text-sm text-gray-600">{{ __('Donation details coming soon.') }}</p>
                                            @endif
                                            @break

                                        @case ('venue_map')
                                            <div class="flex items-baseline justify-between gap-4">
                                                <h2 class="text-lg font-semibold text-gray-900">{{ __('Venue Map') }}</h2>
                                                <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Location') }}</span>
                                            </div>
                                            @if ($venueMapHtmlPublic !== '')
                                                <div class="prose prose-slate mt-4 max-w-none prose-headings:tracking-tight prose-a:text-teal-700 prose-a:no-underline hover:prose-a:underline prose-strong:text-slate-900">
                                                    {!! $venueMapHtmlPublic !!}
                                                </div>
                                            @else
                                                <p class="mt-4 text-sm text-gray-600">{{ __('Venue map coming soon.') }}</p>
                                            @endif
                                            @break
                                    @endswitch
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($carouselUrl && ! ($designType === 'carousel' && $event->relationLoaded('carousels') && $event->carousels->isNotEmpty()))
                    <div class="mt-8 border-t border-gray-100 pt-8">
                        <div class="flex items-baseline justify-between gap-4">
                            <h2 class="text-lg font-semibold text-gray-900">{{ __('Highlights') }}</h2>
                            <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Carousel') }}</span>
                        </div>
                        <div class="mt-4 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                            <div class="relative aspect-[16/7] w-full overflow-hidden bg-gray-100">
                                <img src="{{ $carouselUrl }}" alt="{{ $event->carousel_title ? strip_tags($event->carousel_title) : '' }}" class="h-full w-full object-cover" loading="lazy" />
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/10"></div>
                                @if ($event->carousel_title || $event->carousel_description)
                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 p-5 md:p-6">
                                        <p class="text-[11px] font-semibold uppercase tracking-widest text-gray-300">{{ __('Carousel') }}</p>
                                        @if ($event->carousel_title)
                                            <h3 class="mt-1 text-xl font-semibold tracking-tight sm:text-2xl" style="color: var(--event-primary-color);">
                                                {{ $event->carousel_title }}
                                            </h3>
                                        @endif
                                        @if ($event->carousel_description)
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                <span class="inline-flex rounded-full bg-white px-3 py-1.5 text-sm font-medium text-slate-800 shadow-sm">
                                                    {{ $event->carousel_description }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if ($designType === 'cover' && ($coverUrl || $event->cover_title || $event->cover_description))
                    <div class="mt-8 border-t border-gray-100 pt-8">
                        <div class="flex items-baseline justify-between gap-4">
                            <h2 class="text-lg font-semibold text-gray-900">{{ __('Cover') }}</h2>
                            <span class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Cover') }}</span>
                        </div>
                        <div class="mt-4 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                            @if ($coverUrl)
                                <div class="aspect-[16/7] w-full overflow-hidden bg-gray-100">
                                    <img src="{{ $coverUrl }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                                </div>
                            @endif
                            @if ($event->cover_title || $event->cover_description)
                                <div class="p-5">
                                    @if ($event->cover_title)
                                        <h3 class="text-base font-semibold text-gray-900">{{ $event->cover_title }}</h3>
                                    @endif
                                    @if ($event->cover_description)
                                        <p class="mt-1 text-sm text-gray-600">{{ $event->cover_description }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($event->relationLoaded('galleries') && $event->galleries->isNotEmpty())
                    <div class="mt-10 border-t border-gray-100/80 pt-10" id="gallery">
                        <div class="flex items-baseline justify-between gap-4">
                            <h2 class="text-lg font-semibold text-gray-900">{{ __('Gallery') }}</h2>
                            <span class="text-sm text-gray-500">{{ $event->galleries->count() }} {{ __('photos') }}</span>
                        </div>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($event->galleries as $gallery)
                                @php
                                    $img = $gallery->image;
                                    $imgUrl = null;
                                    if (is_string($img) && trim($img) !== '') {
                                        $img = trim($img);
                                    if (str_starts_with($img, 'http')) {
                                        $imgUrl = $img;
                                    } else {
                                        $img = ltrim($img, '/');
                                        if (str_starts_with($img, 'storage/')) {
                                            $img = substr($img, strlen('storage/'));
                                        }
                                        $imgUrl = asset('storage/' . $img);
                                    }
                                    }
                                @endphp
                                @if ($imgUrl)
                                    <div class="group relative aspect-[4/3] overflow-hidden rounded-2xl border border-gray-100 bg-gray-900 shadow-sm ring-1 ring-black/5 transition-transform duration-300 hover:-translate-y-0.5">
                                        <a href="{{ $imgUrl }}" target="_blank" rel="noopener" class="absolute inset-0 z-10" aria-label="{{ ($gallery->title ?? null) ? strip_tags($gallery->title) : __('Open gallery image') }}"></a>
                                        <img src="{{ $imgUrl }}" alt="{{ ($gallery->title ?? null) ? strip_tags($gallery->title) : '' }}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" loading="lazy" />
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent"></div>
                                        @if (($gallery->title ?? null) || ($gallery->description ?? null))
                                            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-[1] p-4 sm:p-5">
                                                <div
                                                    class="rounded-2xl border border-white/30 p-4 shadow-sm"
                                                    style="background: linear-gradient(135deg, rgba(255, 255, 255, 0.38) 0%, rgba(255, 255, 255, 0.3) 55%, rgba(255, 255, 255, 0.24) 100%); backdrop-filter: blur(10px);"
                                                >
                                                    @if ($gallery->title)
                                                        <div class="text-base font-semibold tracking-tight sm:text-lg" style="color: var(--event-primary-color);">
                                                            {{ $gallery->title }}
                                                        </div>
                                                    @endif
                                                    @if ($gallery->description)
                                                        <div class="mt-1 text-sm font-medium leading-relaxed text-slate-800">
                                                            {{ $gallery->description }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($event->ticketTypes->isNotEmpty())
                    @php
                        $buyerTz = $event->timezone ?: 'UTC';
                        $unlockIds = $buyerAccessCodeUnlockTypeIds ?? [];
                        $dlActive = (bool) ($buyerDisplayLinkActive ?? false);
                        $ticketTypesVisibleToBuyer = $event->ticketTypes->filter(function ($tt) use ($dlActive, $unlockIds) {
                            if ($dlActive) {
                                return true;
                            }
                            $vis = (string) ($tt->visibility ?? 'public');
                            if ($vis === 'invite_only') {
                                return false;
                            }
                            if ($vis === 'hidden') {
                                return $unlockIds !== [] && in_array((string) $tt->id, $unlockIds, true);
                            }

                            return true;
                        })->values();
                    @endphp
                    @if ($ticketTypesVisibleToBuyer->isNotEmpty())
                    <div class="mt-8 border-t border-gray-100 pt-8">
                        <h2 class="text-lg font-semibold text-gray-900">{{ __('Ticket types') }}</h2>
                        <p class="mt-1 text-sm text-gray-600">{{ __('Sales windows are set per ticket type.') }}</p>
                        <ul class="mt-4 divide-y divide-gray-100 overflow-hidden rounded-xl border border-gray-100 bg-gray-50/30" role="list">
                            @foreach ($ticketTypesVisibleToBuyer as $tt)
                                @php
                                    $reqPubVis = $dlActive
                                        ? false
                                        : (($unlockIds !== [] && in_array((string) $tt->id, $unlockIds, true)) ? false : true);
                                    $onSale = $tt->isPurchasableAt(now(), $reqPubVis);
                                    $statusLine = $onSale ? null : $tt->buyerFacingSalesBlockReason(now(), $buyerTz, $reqPubVis);
                                @endphp
                                <li class="flex flex-col gap-2 bg-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900">{{ $tt->name }}</p>
                                        @if ($tt->description)
                                            <p class="mt-1 text-sm text-gray-500">{{ \Illuminate\Support\Str::limit(trim(strip_tags($tt->description)), 160) }}</p>
                                        @endif
                                    </div>
                                    <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                                        <span class="text-base font-semibold tabular-nums text-gray-900">${{ number_format($tt->price_cents / 100, 2) }}</span>
                                        @if ($onSale)
                                            <span class="inline-flex rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-800">{{ __('On sale now') }}</span>
                                        @elseif ($statusLine)
                                            <span class="max-w-xs text-right text-xs leading-snug text-amber-900">{{ $statusLine }}</span>
                                        @else
                                            <span class="text-xs text-gray-600">{{ __('Not on sale') }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                @endif

                @php
                    $orgName = trim(($event->organizer?->first_name ?? '') . ' ' . ($event->organizer?->last_name ?? ''));
                    $orgEmail = $event->organizer?->email;
                    $ctaHref = $publicCtaHref ?? null;
                    $ctaLabel = $publicCtaLabel ?? __('Tickets');
                    $ctaDisabled = $publicCtaDisabled ?? false;
                    $ctaReason = $publicCtaDisabledReason ?? null;
                @endphp
                <div class="mt-8 border-t border-gray-100 pt-8 flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                    @if ($orgName !== '' || $orgEmail)
                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-gray-900">Contact</h2>
                            <p class="mt-2 text-sm text-gray-600">
                                @if ($orgName !== '')
                                    <span class="font-medium text-gray-900">{{ $orgName }}</span>
                                @endif
                                @if ($orgEmail)
                                    @if ($orgName !== '')
                                        <span class="text-gray-400">·</span>
                                    @endif
                                    <a class="font-medium text-teal-700 hover:text-teal-800" href="mailto:{{ $orgEmail }}">{{ $orgEmail }}</a>
                                @endif
                            </p>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:items-end">
                    @if ($isPreview && ($hasSeatMap ?? false))
                        @if (! ($ticketsOnSale ?? true) && ($ticketSalesBlockMessage ?? null))
                            <p class="w-full max-w-md text-sm text-amber-800 sm:text-right">
                                <span class="font-medium">{{ __('Preview:') }}</span>
                                {{ __('Buyers can open the map, but checkout follows each ticket type’s sales window.') }}
                                {{ $ticketSalesBlockMessage }}
                            </p>
                        @endif
                        <a href="{{ $publicSeatMapUrl ?? route('public.event.seat-map', ['slug' => $event->slug]) }}" class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700" style="background: var(--event-primary-color);">
                            Preview seat map
                        </a>
                    @elseif ($ctaHref)
                        @if ($ctaDisabled)
                            <span class="inline-flex cursor-not-allowed flex-col gap-1" title="{{ $ctaReason }}">
                                <span class="inline-flex items-center justify-center rounded-lg bg-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-600 shadow-sm">
                                    {{ $ctaLabel }}
                                </span>
                                @if ($ctaReason)
                                    <span class="max-w-md text-xs text-amber-900">{{ $ctaReason }}</span>
                                @endif
                            </span>
                        @else
                            @if ($isPreview)
                                <button type="button" data-preview-blocked class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700" style="background: var(--event-primary-color);">
                                    {{ $ctaLabel }}
                                </button>
                            @else
                                <a href="{{ $ctaHref }}" class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700" style="background: var(--event-primary-color);">
                                    {{ $ctaLabel }}
                                </a>
                            @endif
                        @endif
                    @elseif (! $isPreview && ($hasSeatMap ?? false))
                        <a href="{{ $publicSeatMapUrl ?? route('public.event.seat-map', ['slug' => $event->slug]) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-gray-800 shadow-sm transition-colors hover:bg-gray-50">
                            {{ __('Seat map') }}
                        </a>
                    @endif

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Public event tabs: flat controls (no pill radius), generous spacing, underline active state */
.public-event-root .public-event-tabsCard .public-event-reg-tabs {
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 0.5rem 1.75rem;
    row-gap: 0.25rem;
}
.public-event-root .public-event-tabsCard .public-event-reg-tabs .reg-tab {
    flex-shrink: 0;
    margin: 0;
    padding: 0.65rem 1rem 0.75rem;
    border-radius: 0 !important;
    border: none !important;
    border-bottom: 2px solid transparent !important;
    margin-bottom: -0.75rem;
    background: transparent;
    box-shadow: none;
    cursor: pointer;
    font: inherit;
    line-height: 1.35;
    color: var(--event-tabs-text, var(--color-muted));
    transition: color 0.15s ease, border-color 0.15s ease, background-color 0.15s ease;
}
.public-event-root .public-event-tabsCard .public-event-reg-tabs .reg-tab:hover {
    color: var(--color-text);
    background-color: color-mix(in srgb, var(--event-page-bg, #f8fafc) 70%, transparent);
}
.public-event-root .public-event-tabsCard .public-event-reg-tabs .reg-tab-active {
    border-bottom-color: var(--event-primary-color) !important;
    color: var(--event-primary-color) !important;
    background-color: transparent;
}
.public-event-root .public-event-tabsCard .public-event-reg-tabs .reg-tab:focus-visible {
    outline: 2px solid color-mix(in srgb, var(--event-primary-color) 55%, transparent);
    outline-offset: 2px;
}

/* Minimal Bootstrap-like carousel behavior for the public hero banner (no dependency on Bootstrap assets). */
#publicHeroCarousel{position:relative;}
#publicHeroCarousel .carousel-inner{position:relative;width:100%;height:100%;overflow:hidden;}
#publicHeroCarousel .carousel-item{display:none;width:100%;height:100%;position:relative;}
#publicHeroCarousel .carousel-item.active{display:block;}
#publicHeroCarousel .pub-hero-slide{min-height:100%;}
#publicHeroCarousel .carousel-control-prev,#publicHeroCarousel .carousel-control-next{position:absolute;top:50%;transform:translateY(-50%);width:auto;opacity:1;padding:0 8px;z-index:5;}
#publicHeroCarousel .carousel-control-prev{left:12px;}
#publicHeroCarousel .carousel-control-next{right:12px;}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-public-event-tabs]').forEach(function (wrap) {
    var btns = Array.prototype.slice.call(wrap.querySelectorAll('[data-public-tab]'));
    var panels = Array.prototype.slice.call(wrap.querySelectorAll('[data-public-panel]'));
    if (!btns.length || !panels.length) return;

    function setPublicTab(key) {
      btns.forEach(function (b) {
        var isActive = b.getAttribute('data-public-tab') === key;
        b.classList.toggle('reg-tab-active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
        b.setAttribute('tabindex', isActive ? '0' : '-1');
      });
      panels.forEach(function (p) {
        var show = p.getAttribute('data-public-panel') === key;
        p.classList.toggle('hidden', !show);
        if (show) {
          p.removeAttribute('hidden');
        } else {
          p.setAttribute('hidden', '');
        }
      });
    }

    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        setPublicTab(b.getAttribute('data-public-tab'));
      });
      b.addEventListener('keydown', function (e) {
        var keys = { ArrowLeft: -1, ArrowRight: 1, Home: 'home', End: 'end' };
        var dir = keys[e.key];
        if (dir === undefined) return;
        e.preventDefault();
        var i = btns.indexOf(b);
        var next = i;
        if (dir === 'home') next = 0;
        else if (dir === 'end') next = btns.length - 1;
        else next = (i + dir + btns.length) % btns.length;
        var t = btns[next];
        setPublicTab(t.getAttribute('data-public-tab'));
        try { t.focus(); } catch (err) {}
      });
    });
  });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var root = document.getElementById('publicHeroCarousel');
  if (!root) return;

  var items = root.querySelectorAll('.carousel-item');
  var prevBtn = root.querySelector('.carousel-control-prev');
  var nextBtn = root.querySelector('.carousel-control-next');
  var active = 0;

  for (var i = 0; i < items.length; i++) {
    if (items[i].classList.contains('active')) { active = i; break; }
  }

  function setActive(idx) {
    if (!items || !items.length) return;
    if (idx < 0) idx = items.length - 1;
    if (idx >= items.length) idx = 0;
    for (var j = 0; j < items.length; j++) items[j].classList.remove('active');
    items[idx].classList.add('active');
    active = idx;
  }

  if (prevBtn) {
    prevBtn.innerHTML = '<span aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:999px;background:rgba(255,255,255,0.9);color:#111827;font-size:24px;line-height:1;">‹</span>';
    prevBtn.addEventListener('click', function (e) { e.preventDefault(); setActive(active - 1); });
  }
  if (nextBtn) {
    nextBtn.innerHTML = '<span aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:999px;background:rgba(255,255,255,0.9);color:#111827;font-size:24px;line-height:1;">›</span>';
    nextBtn.addEventListener('click', function (e) { e.preventDefault(); setActive(active + 1); });
  }

  var timer = null;
  function start() {
    if (timer || !items || items.length < 2) return;
    timer = window.setInterval(function () { setActive(active + 1); }, 4500);
  }
  function stop() {
    if (!timer) return;
    window.clearInterval(timer);
    timer = null;
  }
  root.addEventListener('mouseenter', stop);
  root.addEventListener('mouseleave', start);
  start();
});
</script>
@if ($isPreview)
<script>
document.addEventListener('DOMContentLoaded', function () {
  var page = document.querySelector('.public-event-root[data-public-is-preview="1"]');
  if (!page) return;
  page.addEventListener('click', function (e) {
    var trigger = e.target && e.target.closest ? e.target.closest('[data-preview-blocked]') : null;
    if (!trigger || !page.contains(trigger)) return;
    e.preventDefault();
    if (typeof window.showToast === 'function') {
      window.showToast('You are on preview mode.', 'info');
    }
  });
});
</script>
@endif
@endsection
