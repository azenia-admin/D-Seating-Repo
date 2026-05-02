@extends('layouts.organizer')

@section('title', 'Event Website — ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', 'Event Website')

@section('page_actions')
    <a href="{{ route('organizer.events.design', $event) }}" class="btn-ghost">Edit Design</a>
@endsection

@section('content')
@php
    $designPrimary = $event->primary_color ?: ($event->website?->primary_color ?? '#4F6EF7');
    $designType = $event->design_type ?: 'cover';
    $eventLogoUrl = null;
    if (is_string($event->event_logo) && trim($event->event_logo) !== '') {
        $eventLogoUrl = asset('storage/'.ltrim(trim($event->event_logo), '/'));
    }
    $publicEventUrl = ($event->slug ?? '') !== ''
        ? $event->publicUrl()
        : url('/');
    $toImageUrl = static function ($path): ?string {
        if (!is_string($path) || trim($path) === '') {
            return null;
        }
        $p = trim($path);
        if (str_starts_with($p, 'http')) {
            return $p;
        }
        $p = ltrim($p, '/');
        if (str_starts_with($p, 'storage/')) {
            $p = substr($p, strlen('storage/'));
        }
        return asset('storage/' . $p);
    };

    $coverUrl = $toImageUrl($event->cover_image ?: null);
    $hasCarouselItems = $event->relationLoaded('carousels') && $event->carousels->isNotEmpty();
    $starts = $event->starts_at?->timezone($event->timezone ?? 'UTC');
    $ends   = $event->ends_at?->timezone($event->timezone ?? 'UTC');
    $dateLine = $starts ? $starts->format('D, M j, Y') : 'Date TBD';
    $timeLine = $starts && $ends
        ? ($starts->format('g:i A') . ' — ' . $ends->format('g:i A') . ' (' . ($event->timezone ?? 'UTC') . ')')
        : ($starts ? $starts->format('g:i A') . ' (' . ($event->timezone ?? 'UTC') . ')' : 'Time TBD');
@endphp

<div
    class="event-design-page event-website-page"
    style="
        --event-primary-color: {{ $designPrimary }};
        --event-page-bg: {{ $event->page_background_color ?? '#F9FAFB' }};
        --event-name-color: {{ $event->event_name_color ?? '#111827' }};
        --event-tabs-text: {{ $event->tabs_text_color ?? '#64748b' }};
        --event-tabs-selected: {{ $event->selected_tab_text_color ?? $event->tabs_text_color ?? '#64748b' }};
    "
    data-event-primary-color="{{ $designPrimary }}"
    data-event-page-bg="{{ $event->page_background_color ?? '#F9FAFB' }}"
    data-event-name-color="{{ $event->event_name_color ?? '#111827' }}"
    data-event-tabs-text="{{ $event->tabs_text_color ?? '#64748b' }}"
    data-event-tabs-selected="{{ $event->selected_tab_text_color ?? ($event->tabs_text_color ?? '#64748b') }}"
    data-public-event-url="{{ $publicEventUrl }}"
>
    <div class="page-container">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Event Website</div>
            </div>
            <div class="reg-top-right">
                <a href="{{ route('organizer.events.design', $event) }}" class="reg-btn reg-btn-ghost">Edit Design</a>
                @php
                    $currentTheme = $event->website?->theme_name ?: ($event->website?->theme ?? 'classic');
                @endphp
                <form id="theme-select-form" method="POST" action="{{ route('organizer.events.saveDesign', $event) }}" style="display:inline-flex;align-items:center;gap:.5rem">
                    @csrf
                    <label for="theme_name" style="font-size:12px;font-weight:700;color:#64748b;white-space:nowrap">Select Theme</label>
                    <select
                        id="theme_name"
                        name="theme_name"
                        class="reg-btn reg-btn-ghost"
                        style="padding:.45rem .6rem;border-radius:10px;border:1px solid #e2e8f0;background:#fff"
                    >
                        @foreach (['classic' => 'Classic', 'modern' => 'Modern', 'minimal' => 'Minimal'] as $k => $lbl)
                            <option value="{{ $k }}" @selected($currentTheme === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <span id="theme-save-status" style="font-size:12px;color:#64748b"></span>
                </form>
            </div>
        </div>

        <div class="reg-main">
            {{-- Hero (same structure as Event Design page) --}}
            <section class="reg-card event-design-header">
                <div class="event-design-banner">
                    <div
                        id="bannerPlaceholder"
                        style="
                            grid-column: 1;
                            grid-row: 1;
                            display: {{ ($designType === 'cover' && $coverUrl) || ($designType === 'carousel' && $hasCarouselItems) ? 'none' : 'flex' }};
                            align-items: center;
                            justify-content: center;
                            text-align: center;
                            color: #6b7280;
                            font-weight: 600;
                            padding: 16px;
                        "
                        aria-live="polite"
                    >
                        @if ($designType === 'carousel')
                            No carousel images
                        @else
                            Image not found
                        @endif
                    </div>
                    @if ($designType === 'carousel')
                        <div
                            class="event-design-bannerImg"
                            style="
                                grid-column: 1;
                                grid-row: 1;
                                display: {{ $hasCarouselItems ? 'block' : 'none' }};
                                position: relative;
                                overflow: hidden;
                                border-radius: 16px;
                            "
                            data-website-banner-carousel
                        >
                            @if ($hasCarouselItems)
                                <div id="bannerCarousel" class="carousel slide" data-bs-ride="carousel">
                                    <div class="carousel-inner" data-website-banner-carousel-track>
                                        @foreach ($event->carousels as $key => $item)
                                            <div class="carousel-item {{ $key === 0 ? 'active' : '' }}" style="position: relative;">
                                                <img
                                                    src="{{ $toImageUrl($item->image) }}"
                                                    alt="Carousel image"
                                                    class="d-block w-100"
                                                    style="width:100%;height:100%;object-fit:cover;"
                                                    onerror="this.onerror=null;this.style.display='none';"
                                                >
                                                @if ($item->title || $item->description)
                                                    <div class="carousel-caption d-none d-md-block" style="position:absolute;left:16px;right:16px;bottom:16px;text-align:left;">
                                                        <div style="background: rgba(0,0,0,0.5); padding: 10px 12px; border-radius: 12px; max-width: 520px; color:#fff;">
                                                            @if ($item->title)
                                                                <div style="font-weight: 700; font-size: 14px; line-height: 1.2;">{{ $item->title }}</div>
                                                            @endif
                                                            @if ($item->description)
                                                                <div style="margin-top: 6px; font-size: 13px; line-height: 1.35; opacity: .95;">{{ $item->description }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($event->carousels->count() > 1)
                                        <button class="carousel-control-prev" type="button" data-bs-target="#bannerCarousel" data-bs-slide="prev" aria-label="Previous"></button>
                                        <button class="carousel-control-next" type="button" data-bs-target="#bannerCarousel" data-bs-slide="next" aria-label="Next"></button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @else
                        <img
                            id="bannerPreview"
                            src="{{ $coverUrl }}"
                            alt="Cover image"
                            class="event-design-bannerImg"
                            style="grid-column: 1; grid-row: 1; display: {{ $coverUrl ? 'block' : 'none' }};"
                            @if ($coverUrl)
                                onerror="this.onerror=null;this.style.display='none';var ph=document.getElementById('bannerPlaceholder');if(ph){ph.style.display='flex';}"
                            @endif
                        >

                        <div
                            style="
                                grid-column: 1;
                                grid-row: 1;
                                display: {{ $coverUrl ? 'flex' : 'none' }};
                                align-items: flex-end;
                                pointer-events: none;
                                padding: 16px;
                            "
                        >
                            <div style="background: rgba(0,0,0,0.5); padding: 10px 12px; border-radius: 12px; max-width: 520px; color:#fff;">
                                @if ($event->cover_title)
                                    <div style="font-weight: 800; font-size: 14px; line-height: 1.2;">{{ $event->cover_title }}</div>
                                @endif
                                @if ($event->cover_description)
                                    <div style="margin-top: 6px; font-size: 13px; line-height: 1.35; opacity: .95;">{{ $event->cover_description }}</div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <div class="event-design-meta">
                    @if ($eventLogoUrl)
                        <div class="mb-3">
                            <img src="{{ $eventLogoUrl }}" alt="Event logo" style="max-height:52px;max-width:240px;object-fit:contain;border-radius:10px" />
                        </div>
                    @endif
                    <h2 class="event-design-title" style="color: var(--event-name-color, var(--event-primary-color));">{{ $event->name }}</h2>
                    @if (is_string($event->tagline) && trim($event->tagline) !== '')
                        <p class="event-design-tagline mt-2 text-slate-600">{{ $event->tagline }}</p>
                    @else
                        <p class="event-design-tagline text-slate-400">Add a tagline in Event Design to show it here.</p>
                    @endif

                    <div class="event-design-rows">
                        <div class="event-design-row">
                            <span class="event-design-rowIcon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M6 5h12a2 2 0 012 2v13a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z"/>
                                </svg>
                            </span>
                            <span>{{ $dateLine }}</span>
                        </div>
                        <div class="event-design-row">
                            <span class="event-design-rowIcon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5l3 3"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <span>{{ $timeLine }}</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Tabs (match Event Design page behavior) --}}
            <section class="reg-card event-design-tabsCard" aria-label="Event website tabs">
                <div class="reg-tabs" role="tablist" aria-label="Website tabs">
                    @php
                        $rawTabs = $event->website && is_array($event->website->visible_tabs) ? $event->website->visible_tabs : [];
                        $tabMap = [
                            'about' => ['label' => 'About', 'key' => 'about'],
                            'thumbnail' => ['label' => 'Thumbnail', 'key' => 'thumbnail'],
                            'agenda' => ['label' => 'Agenda', 'key' => 'agenda'],
                            'speakers' => ['label' => 'Speakers', 'key' => 'speakers'],
                            'exhibitors' => ['label' => 'Exhibitors', 'key' => 'exhibitors'],
                            'donate' => ['label' => 'Donate', 'key' => 'donate'],
                            'venue map' => ['label' => 'Venue Map', 'key' => 'venue-map'],
                            'venue_map' => ['label' => 'Venue Map', 'key' => 'venue-map'],
                            'venuemap' => ['label' => 'Venue Map', 'key' => 'venue-map'],
                            // Mandatory media tabs
                            'gallery' => ['label' => 'Gallery', 'key' => 'gallery'],
                            'cover image' => ['label' => 'Cover image', 'key' => 'carousel'],
                            'cover' => ['label' => 'Cover image', 'key' => 'carousel'],
                            'carousel' => ['label' => 'Cover image', 'key' => 'carousel'],
                        ];
                        $tabs = collect($rawTabs)
                            ->map(fn ($t) => strtolower(trim((string) $t)))
                            ->filter(fn ($t) => $t !== '' && array_key_exists($t, $tabMap))
                            ->values();
                        if ($tabs->count() < 1) {
                            $tabs = collect(['about']);
                        }
                        // Always show these tabs (mandatory)
                        foreach (['thumbnail', 'gallery', 'carousel'] as $must) {
                            if (! $tabs->contains($must)) {
                                $tabs->push($must);
                            }
                        }
                        $tabs = $tabs->unique()->values();
                    @endphp
                    @foreach ($tabs as $idx => $t)
                        @php $row = $tabMap[$t]; @endphp
                        <button
                            type="button"
                            class="reg-tab {{ $idx === 0 ? 'reg-tab-active' : '' }}"
                            data-website-tab="{{ $row['key'] }}"
                            role="tab"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                        >{{ $row['label'] }}</button>
                    @endforeach
                </div>
            </section>

            {{-- Body (same grid as Event Design page) --}}
            <div class="event-design-grid">
                <main class="event-design-main">
                    @php
                        $sections = is_array($event->website?->sections_content) ? $event->website?->sections_content : [];
                        $sectionHtml = static function (string $key) use ($sections): string {
                            $html = (string) ($sections[$key] ?? '');
                            return trim($html);
                        };
                    @endphp

                    <section class="reg-card description-card" data-website-panel="about">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Description</h3>
                        </div>
                        <div class="event-design-cardBody event-design-descriptionBody min-h-80">
                            @php
                                $aboutHtml = (string) ($event->website?->about_content ?? $event->description ?? '');
                            @endphp
                            @if(trim(strip_tags($aboutHtml)) === '')
                                <p>No description available</p>
                            @else
                                {!! $aboutHtml !!}
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="thumbnail" aria-label="Thumbnail" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Thumbnail</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php
                                $thumb = is_string($event->thumbnail_image) ? trim($event->thumbnail_image) : '';
                                $thumbUrl = $thumb !== '' ? asset('storage/'.ltrim($thumb, '/')) : null;
                            @endphp
                            @if ($thumbUrl)
                                <img src="{{ $thumbUrl }}" alt="Thumbnail" class="max-w-xs rounded-xl border border-slate-200" />
                            @else
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                    No thumbnail uploaded.
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="agenda" aria-label="Agenda" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Agenda</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php $html = $sectionHtml('agenda'); @endphp
                            @if($html === '')
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                    No agenda content yet.
                                </div>
                            @else
                                {!! $html !!}
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="speakers" aria-label="Speakers" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Speakers</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php $html = $sectionHtml('speakers'); @endphp
                            @if($html === '')
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                    No speakers content yet.
                                </div>
                            @else
                                {!! $html !!}
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="exhibitors" aria-label="Exhibitors" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Exhibitors</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php $html = $sectionHtml('exhibitors'); @endphp
                            @if($html === '')
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                    No exhibitors content yet.
                                </div>
                            @else
                                {!! $html !!}
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="donate" aria-label="Donate" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Donate</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php $html = $sectionHtml('donate'); @endphp
                            @if($html === '')
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                    No donate content yet.
                                </div>
                            @else
                                {!! $html !!}
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="venue-map" aria-label="Venue Map" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Venue Map</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php $html = $sectionHtml('venue_map'); @endphp
                            @if($html === '')
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                    No venue map content yet.
                                </div>
                            @else
                                {!! $html !!}
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="gallery" aria-label="Gallery" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Gallery</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @if (empty($gallery) || count($gallery) === 0)
                                <div class="image-placeholder"><span>No Image Found</span></div>
                            @else
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($gallery as $img)
                                        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                                            <div class="aspect-square w-full overflow-hidden bg-slate-50">
                                                <img
                                                    src="{{ asset('storage/' . $img->image) }}"
                                                    alt="Gallery image"
                                                    class="h-full w-full object-cover"
                                                    onerror="this.onerror=null;this.style.display='none';"
                                                >
                                            </div>
                                            @if (($img->title ?? null) || ($img->description ?? null))
                                                <div class="p-3">
                                                    @if ($img->title)
                                                        <div class="text-xs font-semibold text-slate-900">{{ $img->title }}</div>
                                                    @endif
                                                    @if ($img->description)
                                                        <div class="mt-1 text-xs text-slate-700 line-clamp-3 whitespace-pre-line">{{ $img->description }}</div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="reg-card hidden" data-website-panel="carousel" aria-label="Cover image" hidden>
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Cover Image</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @if ($event->design_type === 'carousel' && $event->relationLoaded('carousels') && $event->carousels->isNotEmpty())
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($event->carousels as $slide)
                                        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                                            <div class="aspect-square w-full overflow-hidden bg-slate-50">
                                                <img
                                                    src="{{ $toImageUrl($slide->image) }}"
                                                    alt="Cover image"
                                                    class="h-full w-full object-cover"
                                                    onerror="this.onerror=null;this.style.display='none';"
                                                >
                                            </div>
                                            @if ($slide->title || $slide->description)
                                                <div class="p-3">
                                                    @if ($slide->title)
                                                        <div class="text-xs font-semibold text-slate-900">{{ $slide->title }}</div>
                                                    @endif
                                                    @if ($slide->description)
                                                        <div class="mt-1 text-xs text-slate-700 line-clamp-3 whitespace-pre-line">{{ $slide->description }}</div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="image-placeholder"><span>No Cover Image Found</span></div>
                            @endif
                        </div>
                    </section>
                </main>

                <aside class="event-design-sidebar">
                    <section class="reg-card sidebar-card">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Date &amp; Time</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <div class="event-design-sideValue">{{ $dateLine }}</div>
                            <div class="event-design-sideMuted">{{ $timeLine }}</div>
                        </div>
                    </section>

                    <section class="reg-card sidebar-card">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Share this event</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <div class="flex flex-wrap gap-2" role="list" data-public-event-url="{{ $publicEventUrl }}">
                                <button type="button" class="btn-secondary w-9 h-9 p-0 rounded-full inline-flex items-center justify-center event-design-shareBtn" aria-label="Share on LinkedIn">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.44-2.14 2.94v5.67H9.32V9h3.41v1.6h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.25 2.36 4.25 5.43v6.27zM5.34 7.43a2.06 2.06 0 110-4.12 2.06 2.06 0 010 4.12zM7.12 20.45H3.56V9h3.56v11.45z"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn-secondary w-9 h-9 p-0 rounded-full inline-flex items-center justify-center event-design-shareBtn" aria-label="Share on Facebook">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path d="M22 12a10 10 0 10-11.5 9.9v-7h-2.1V12h2.1V9.8c0-2.1 1.25-3.3 3.17-3.3.92 0 1.88.16 1.88.16v2.07h-1.06c-1.04 0-1.36.65-1.36 1.31V12h2.32l-.37 2.9h-1.95v7A10 10 0 0022 12z"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn-secondary w-9 h-9 p-0 rounded-full inline-flex items-center justify-center event-design-shareBtn" aria-label="Share on X">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path d="M18.9 2H22l-6.8 7.8L23 22h-6.2l-4.9-6.4L6.3 22H2l7.4-8.5L1 2h6.3l4.4 5.8L18.9 2zm-1.1 18h1.7L6.4 3.9H4.6L17.8 20z"/>
                                    </svg>
                                </button>
                                <button type="button" class="btn-secondary w-9 h-9 p-0 rounded-full inline-flex items-center justify-center event-design-shareBtn" aria-label="Share by email">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v16H4V4z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6l8 7 8-7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </section>
                </aside>
            </div>

            {{-- Registration (keep working form, but match card system) --}}
            <section class="reg-card event-website-registration registration-card" aria-label="Registration">
                <div class="event-design-cardHead">
                    <h3 class="event-design-cardTitle">Registration</h3>
                </div>
                <div class="event-design-cardBody">
                    <form method="POST" action="{{ route('organizer.events.website.register', ['event' => $event->id]) }}" class="space-y-5">
                        @csrf

                        @if (session('already_registered'))
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                You are already registered.
                            </div>
                        @endif

                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                            This is a preview registration form. Submitting will save a registration record.
                        </div>

                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                            <div class="rounded-lg border border-slate-200 bg-white p-4">
                                <div class="text-sm font-semibold text-slate-900">Buyer Details</div>
                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-600" for="buyer_first_name">First Name*</label>
                                        <input id="buyer_first_name" name="buyer_first_name" type="text" required value="{{ old('buyer_first_name') }}"
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]">
                                    </div>
                                    <div>
                                        <label class="text-xs font-semibold text-slate-600" for="buyer_last_name">Last Name*</label>
                                        <input id="buyer_last_name" name="buyer_last_name" type="text" required value="{{ old('buyer_last_name') }}"
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-semibold text-slate-600" for="buyer_email">Email*</label>
                                        <input id="buyer_email" name="buyer_email" type="email" required value="{{ old('buyer_email') }}"
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]">
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-lg border border-slate-200 bg-white p-4">
                                <div class="text-sm font-semibold text-slate-900">Holder Details</div>
                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-600" for="holder_first_name">First Name*</label>
                                        <input id="holder_first_name" name="holder_first_name" type="text" required value="{{ old('holder_first_name') }}"
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]">
                                    </div>
                                    <div>
                                        <label class="text-xs font-semibold text-slate-600" for="holder_last_name">Last Name*</label>
                                        <input id="holder_last_name" name="holder_last_name" type="text" required value="{{ old('holder_last_name') }}"
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-semibold text-slate-600" for="holder_email">Email*</label>
                                        <input id="holder_email" name="holder_email" type="email" required value="{{ old('holder_email') }}"
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-1">
                            <button type="submit" class="btn-primary w-full justify-center">Register</button>
                        </div>
                    </form>
                </div>
            </section>

            <footer class="reg-card reg-card-slim">
                <div class="reg-row">
                    <div class="event-design-footerMeta">
                        <div class="event-design-footerTitle">{{ $event->name }}</div>
                        <div class="event-design-footerSub">Organizer: {{ $organizer?->name ?? 'Organizer' }}</div>
                    </div>
                    <div class="reg-row-right" id="event-website-contact">
                        <a class="reg-btn reg-btn-ghost" href="{{ route('organizer.events.index') }}">More Events</a>
                        <button type="button" class="reg-btn reg-btn-primary" data-open-contact-modal>Contact</button>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</div>

<div
    class="fixed inset-0 hidden items-center justify-center bg-black/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Contact the Organizer"
    data-contact-modal
>
    <div class="reg-card w-full max-w-2xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="reg-title text-2xl">Contact the Organizer</div>
                <div class="text-sm text-slate-600 mt-1">
                    If you have any questions for the organizer, message them now!
                </div>
            </div>
            <button type="button" class="reg-btn reg-btn-ghost" data-close-contact-modal aria-label="Close">×</button>
        </div>

        <form method="POST" action="{{ route('organizer.events.website.contact', ['event' => $event->id]) }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label class="text-sm font-semibold text-slate-700" for="contact_name">Name<span class="text-red-600">*</span></label>
                <input
                    id="contact_name"
                    name="contact_name"
                    type="text"
                    required
                    value="{{ old('contact_name') }}"
                    class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]"
                >
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700" for="contact_email">Email Address</label>
                <input
                    id="contact_email"
                    name="contact_email"
                    type="email"
                    value="{{ old('contact_email') }}"
                    class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]"
                >
            </div>

            <div>
                <label class="text-sm font-semibold text-slate-700" for="contact_message">Message<span class="text-red-600">*</span></label>
                <textarea
                    id="contact_message"
                    name="contact_message"
                    required
                    rows="6"
                    class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--color-primary)_25%,transparent)]"
                    placeholder="Enter your message here..."
                >{{ old('contact_message') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary px-6 py-3 rounded-xl">Send Message</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Minimal Bootstrap-like CSS for the hero banner carousel (in case Bootstrap CSS isn't loaded on organizer pages).
    if (!document.getElementById('bannerCarouselCss')) {
        var style = document.createElement('style');
        style.id = 'bannerCarouselCss';
        style.textContent = ''
            + '#bannerCarousel{position:relative;height:100%;}'
            + '#bannerCarousel .carousel-inner{position:relative;width:100%;height:100%;overflow:hidden;border-radius:16px;}'
            + '#bannerCarousel .carousel-item{display:none;width:100%;height:100%;}'
            + '#bannerCarousel .carousel-item.active{display:block;}'
            + '#bannerCarousel .carousel-item img{width:100%;height:100%;object-fit:cover;display:block;}'
            + '#bannerCarousel .carousel-control-prev,#bannerCarousel .carousel-control-next{position:absolute;top:50%;transform:translateY(-50%);width:auto;opacity:1;padding:0 8px;z-index:5;}'
            + '#bannerCarousel .carousel-control-prev{left:12px;}'
            + '#bannerCarousel .carousel-control-next{right:12px;}';
        document.head.appendChild(style);
    }

    // Sync design settings (same CSS variables used by the Design page)
    var root = document.querySelector('.event-website-page');
    if (root) {
        var bg = root.getAttribute('data-event-page-bg');
        var primary = root.getAttribute('data-event-primary-color');
        var nameColor = root.getAttribute('data-event-name-color');
        var tabsText = root.getAttribute('data-event-tabs-text');
        var tabsSelected = root.getAttribute('data-event-tabs-selected');
        if (bg) root.style.setProperty('--event-page-bg', bg);
        if (primary) root.style.setProperty('--event-primary-color', primary);
        // Keep primary available for buttons/accents, but event name must use the saved event_name_color.
        if (nameColor) root.style.setProperty('--event-name-color', nameColor);
        if (tabsText) root.style.setProperty('--event-tabs-text', tabsText);
        if (tabsSelected) root.style.setProperty('--event-tabs-selected', tabsSelected);
    }

    // Theme selection posts to a JSON endpoint; prevent navigation to raw JSON response.
    var themeForm = document.getElementById('theme-select-form');
    var themeSelect = document.getElementById('theme_name');
    var themeStatus = document.getElementById('theme-save-status');
    if (themeForm && themeSelect) {
        var lastTheme = themeSelect.value;
        var csrfInput = themeForm.querySelector('input[name="_token"]');
        var csrf = csrfInput ? csrfInput.value : '';

        function setThemeStatus(text, isError) {
            if (!themeStatus) return;
            themeStatus.textContent = text || '';
            themeStatus.style.color = isError ? '#b91c1c' : '#64748b';
        }

        themeSelect.addEventListener('change', function () {
            var next = themeSelect.value;
            setThemeStatus('Saving…', false);
            themeSelect.disabled = true;

            fetch(themeForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ theme_name: next }),
            }).then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, data: data || {} };
                }).catch(function () {
                    return { ok: res.ok, data: {} };
                });
            }).then(function (out) {
                if (!out.ok || !out.data || out.data.success !== true) {
                    throw new Error((out.data && out.data.message) ? out.data.message : 'Could not save theme.');
                }
                lastTheme = next;
                setThemeStatus('Saved', false);
                try { window.setTimeout(function () { window.location.reload(); }, 200); } catch (e) {}
            }).catch(function (err) {
                themeSelect.value = lastTheme;
                setThemeStatus((err && err.message) ? err.message : 'Could not save theme.', true);
            }).finally(function () {
                themeSelect.disabled = false;
                try { window.setTimeout(function () { setThemeStatus('', false); }, 2500); } catch (e) {}
            });
        });
    }

    // Tabs: About / Gallery / Carousel
    var websiteTabs = Array.prototype.slice.call(document.querySelectorAll('[data-website-tab]'));
    var websitePanels = Array.prototype.slice.call(document.querySelectorAll('[data-website-panel]'));
    function setWebsiteTab(key) {
        websiteTabs.forEach(function (b) {
            var isActive = b.getAttribute('data-website-tab') === key;
            b.classList.toggle('reg-tab-active', isActive);
            b.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        websitePanels.forEach(function (p) {
            var show = p.getAttribute('data-website-panel') === key;
            p.classList.toggle('hidden', !show);
            if (show) {
                p.removeAttribute('hidden');
            } else {
                p.setAttribute('hidden', '');
            }
            if ('inert' in p) {
                p.inert = !show;
            }
        });
    }
    websiteTabs.forEach(function (b) {
        b.addEventListener('click', function () {
            setWebsiteTab(b.getAttribute('data-website-tab'));
        });
    });
    var initial = (websiteTabs[0] && websiteTabs[0].getAttribute('data-website-tab')) ? websiteTabs[0].getAttribute('data-website-tab') : 'about';
    setWebsiteTab(initial);

    // Organizer website carousel (works even without Bootstrap JS)
    var carouselRoot = document.querySelector('[data-org-carousel]');
    if (carouselRoot) {
        var track = carouselRoot.querySelector('[data-org-carousel-track]');
        var slides = track ? Array.prototype.slice.call(track.children) : [];
        var btnPrev = carouselRoot.querySelector('[data-org-carousel-prev]');
        var btnNext = carouselRoot.querySelector('[data-org-carousel-next]');
        var idx = 0;

        var update = function () {
            if (!track) return;
            var pct = idx * 100;
            track.style.transform = 'translateX(-' + pct + '%)';
        };
        var clamp = function () {
            if (idx < 0) idx = 0;
            if (idx > slides.length - 1) idx = slides.length - 1;
        };
        if (btnPrev) btnPrev.addEventListener('click', function () { idx--; clamp(); update(); });
        if (btnNext) btnNext.addEventListener('click', function () { idx++; clamp(); update(); });
        update();
    }

    // Banner hero carousel inside the image box (cover vs carousel design_type)
    var bannerCarousel = document.getElementById('bannerCarousel');
    if (bannerCarousel) {
        var items = bannerCarousel.querySelectorAll('.carousel-item');
        var prevBtn = bannerCarousel.querySelector('.carousel-control-prev');
        var nextBtn = bannerCarousel.querySelector('.carousel-control-next');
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

        // auto-rotate (pause on hover)
        var timer = null;
        function start() {
            if (timer || !items || items.length < 2) return;
            timer = window.setInterval(function () { setActive(active + 1); }, 4000);
        }
        function stop() {
            if (!timer) return;
            window.clearInterval(timer);
            timer = null;
        }
        bannerCarousel.addEventListener('mouseenter', stop);
        bannerCarousel.addEventListener('mouseleave', start);
        start();
    }

    // Share buttons (public event URL)
    var shareRoot = document.querySelector('.event-website-page [data-public-event-url]');
    var shareBase = shareRoot && shareRoot.getAttribute('data-public-event-url');
    if (shareRoot && shareBase) {
        var shareTitle = @json($event->name);
        shareRoot.addEventListener('click', function (e) {
            var btn = e.target.closest('.event-design-shareBtn');
            if (!btn) return;
            e.preventDefault();
            var label = (btn.getAttribute('aria-label') || '').toLowerCase();
            var encUrl = encodeURIComponent(shareBase);
            var encTitle = encodeURIComponent(shareTitle);
            if (label.indexOf('linkedin') !== -1) {
                window.open('https://www.linkedin.com/sharing/share-offsite/?url=' + encUrl, '_blank', 'noopener,noreferrer');
            } else if (label.indexOf('facebook') !== -1) {
                window.open('https://www.facebook.com/sharer/sharer.php?u=' + encUrl, '_blank', 'noopener,noreferrer');
            } else if (label.indexOf('x') !== -1) {
                window.open('https://twitter.com/intent/tweet?url=' + encUrl + '&text=' + encTitle, '_blank', 'noopener,noreferrer');
            } else if (label.indexOf('email') !== -1) {
                window.location.href = 'mailto:?subject=' + encTitle + '&body=' + encUrl;
            }
        });
    }

    // Contact modal open/close
    var contactModal = document.querySelector('[data-contact-modal]');
    var openContactBtn = document.querySelector('[data-open-contact-modal]');
    var closeContactBtn = document.querySelector('[data-close-contact-modal]');
    function openContact() {
        if (!contactModal) return;
        contactModal.classList.remove('hidden');
        contactModal.classList.add('flex');
        var first = contactModal.querySelector('input,textarea,button');
        if (first) { try { first.focus(); } catch (e) {} }
    }
    function closeContact() {
        if (!contactModal) return;
        contactModal.classList.add('hidden');
        contactModal.classList.remove('flex');
    }
    if (openContactBtn) openContactBtn.addEventListener('click', function (e) { e.preventDefault(); openContact(); });
    if (closeContactBtn) closeContactBtn.addEventListener('click', function (e) { e.preventDefault(); closeContact(); });
    if (contactModal) contactModal.addEventListener('click', function (e) { if (e.target === contactModal) closeContact(); });

    // Auto-open modal when validation failed on contact form
    @if ($errors->any() && (old('contact_name') || old('contact_email') || old('contact_message')))
        openContact();
    @endif

    // Close contact modal on Escape (keeps UX consistent after removing Register modal)
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeContact(); });
});
</script>
@endpush
