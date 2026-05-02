@extends('layouts.organizer')

@section('title', 'Event Design - ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', 'Event Design')

@section('page_actions')
    <a href="{{ route('organizer.events.website', $event) }}" target="_blank" rel="noopener" class="btn-secondary">View Website</a>
@endsection

@section('content')
@php
    $starts = $event->starts_at?->timezone($event->timezone ?? 'UTC');
    $ends   = $event->ends_at?->timezone($event->timezone ?? 'UTC');
    $dateLine = $starts ? $starts->format('D, M j, Y') : 'Date TBD';
    $timeLine = $starts && $ends
        ? ($starts->format('g:i A') . ' - ' . $ends->format('g:i A') . ' (' . ($event->timezone ?? 'UTC') . ')')
        : ($starts ? $starts->format('g:i A') . ' (' . ($event->timezone ?? 'UTC') . ')' : 'Time TBD');
    $publicEventUrl = ($event->slug ?? '') !== ''
        ? $event->publicUrl()
        : url('/');
    $galleryDeleteUrlTemplate = str_replace(
        '00000000-0000-0000-0000-000000000099',
        '__ID__',
        route('organizer.events.gallery.delete', [
            'event' => $event,
            'gallery' => '00000000-0000-0000-0000-000000000099',
        ])
    );
    $galleryMetaUrlTemplate = str_replace(
        '00000000-0000-0000-0000-000000000099',
        '__ID__',
        route('organizer.events.gallery.meta', [
            'event' => $event,
            'gallery' => '00000000-0000-0000-0000-000000000099',
        ])
    );
    $carouselMetaUrlTemplate = str_replace(
        '00000000-0000-0000-0000-000000000099',
        '__ID__',
        route('organizer.events.carousel.meta', [
            'event' => $event,
            'carousel' => '00000000-0000-0000-0000-000000000099',
        ])
    );
    $googleCalUrl = '#';
    if ($event->starts_at) {
        $sUtc = $event->starts_at->clone()->utc();
        $eUtc = ($event->ends_at ?? $event->starts_at->clone()->addHour())->clone()->utc();
        $fmt = 'Ymd\THis\Z';
        $googleCalUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
            . '&text=' . rawurlencode($event->name)
            . '&dates=' . $sUtc->format($fmt) . '/' . $eUtc->format($fmt)
            . '&details=' . rawurlencode(__('View event') . ': ' . $publicEventUrl);
    }
    $designPrimary = $event->primary_color ?: ($event->website?->primary_color ?? '#4F6EF7');

    // Tab strip + panels follow EventWebsite.visible_tabs (same rules as website preview): optional sections
    // from saved tabs, plus mandatory thumbnail/gallery/carousel for media editing.
    $rawDesignTabs = $event->website && is_array($event->website->visible_tabs) ? $event->website->visible_tabs : [];
    $designTabAliasToKey = [
        'about' => 'about',
        'thumbnail' => 'thumbnail',
        'agenda' => 'agenda',
        'speakers' => 'speakers',
        'exhibitors' => 'exhibitors',
        'donate' => 'donate',
        'venue map' => 'venue_map',
        'venue_map' => 'venue_map',
        'venuemap' => 'venue_map',
        'gallery' => 'gallery',
        'cover image' => 'carousel',
        'cover' => 'carousel',
        'carousel' => 'carousel',
    ];
    $designTabLabels = [
        'about' => 'About',
        'thumbnail' => 'Thumbnail',
        'gallery' => 'Gallery',
        'carousel' => 'Cover image',
        'agenda' => 'Agenda',
        'speakers' => 'Speakers',
        'exhibitors' => 'Exhibitors',
        'donate' => 'Donate',
        'venue_map' => 'Venue Map',
    ];
    $designVisiblePanels = collect($rawDesignTabs)
        ->map(fn ($t) => strtolower(trim((string) $t)))
        ->filter(fn ($t) => $t !== '' && array_key_exists($t, $designTabAliasToKey))
        ->map(fn ($t) => $designTabAliasToKey[$t])
        ->values();
    if ($designVisiblePanels->isEmpty()) {
        $designVisiblePanels = collect(['about']);
    }
    foreach (['thumbnail', 'gallery', 'carousel'] as $mustHaveDesignTab) {
        if (! $designVisiblePanels->contains($mustHaveDesignTab)) {
            $designVisiblePanels->push($mustHaveDesignTab);
        }
    }
    $designVisiblePanels = $designVisiblePanels->unique()->values();
    $designVisiblePanelsArray = $designVisiblePanels->all();
    $designDefaultTab = $designVisiblePanels->first() ?? 'about';
    $designPanelUi = [];
    foreach (['about', 'thumbnail', 'gallery', 'carousel', 'agenda', 'speakers', 'exhibitors', 'donate', 'venue_map'] as $_designKey) {
        $designPanelUi[$_designKey] = [
            'enabled' => in_array($_designKey, $designVisiblePanelsArray, true),
            'active' => in_array($_designKey, $designVisiblePanelsArray, true) && $designDefaultTab === $_designKey,
        ];
    }
@endphp

<div
    class="event-design-page"
    style="
        --event-primary-color: {{ $designPrimary }};
        --event-page-bg: {{ $event->page_background_color ?? '#F9FAFB' }};
        --event-name-color: {{ $event->event_name_color ?? '#111827' }};
        --event-tabs-text: {{ $event->tabs_text_color ?? '#64748b' }};
        --event-tabs-selected: {{ $event->selected_tab_text_color ?? $event->tabs_text_color ?? '#64748b' }};
    "
>
    <style>
        /* Click-through fix: ensure tabs sit above hero/header overlays. */
        .event-design-page .event-design-tabsCard{position:relative;z-index:50;}
        .event-design-page .event-design-header{position:relative;z-index:10;}
    </style>
    <div class="page-container">
        <div class="reg-main">
            {{-- Header card --}}
            <section class="reg-card event-design-header">
                <div class="event-design-banner">
                    @php
                        $designType = $event->design_type ?: 'cover';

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
                    @endphp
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
                            data-design-carousel
                        >
                            @if ($hasCarouselItems)
                                <div id="bannerCarouselDesign" class="carousel slide" data-bs-ride="carousel">
                                    <div class="carousel-inner" data-design-carousel-track>
                                        @foreach ($event->carousels as $idx => $slide)
                                            <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}" style="position: relative;">
                                                <img
                                                    src="{{ $toImageUrl($slide->image) }}"
                                                    alt="Carousel image"
                                                    class="d-block w-100"
                                                    style="width:100%;height:100%;object-fit:cover;"
                                                    onerror="this.onerror=null;this.style.display='none';"
                                                >
                                                @if ($slide->title || $slide->description)
                                                    <div
                                                        class="carousel-caption d-none d-md-block"
                                                        style="
                                                            position: absolute;
                                                            left: 16px;
                                                            right: 16px;
                                                            bottom: 16px;
                                                            text-align: left;
                                                        "
                                                    >
                                                        <div
                                                            style="
                                                                background: rgba(0,0,0,0.55);
                                                                color: #fff;
                                                                padding: 12px 14px;
                                                                border-radius: 12px;
                                                                backdrop-filter: blur(6px);
                                                                max-width: 520px;
                                                            "
                                                        >
                                                            @if ($slide->title)
                                                                <div style="font-weight: 700; font-size: 14px; line-height: 1.2;">
                                                                    {{ $slide->title }}
                                                                </div>
                                                            @endif
                                                            @if ($slide->description)
                                                                <div style="margin-top: 6px; font-size: 13px; line-height: 1.35; opacity: 0.95;">
                                                                    {{ $slide->description }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($event->carousels->count() > 1)
                                        <button class="carousel-control-prev" type="button" data-bs-target="#bannerCarouselDesign" data-bs-slide="prev" aria-label="Previous"></button>
                                        <button class="carousel-control-next" type="button" data-bs-target="#bannerCarouselDesign" data-bs-slide="next" aria-label="Next"></button>
                                    @endif
                                </div>

                                <button type="button" class="reg-btn reg-btn-ghost event-design-change hidden" data-design-carousel-prev aria-label="Previous">&lsaquo;</button>
                                <button type="button" class="reg-btn reg-btn-ghost event-design-change hidden" style="right:16px; left:auto;" data-design-carousel-next aria-label="Next">&rsaquo;</button>
                            @endif
                        </div>
                    @else
                        <img
                            id="bannerPreview"
                            src="{{ $coverUrl }}"
                            alt="Cover image"
                            class="event-design-bannerImg"
                            style="
                                grid-column: 1;
                                grid-row: 1;
                                display: {{ $coverUrl ? 'block' : 'none' }};
                            "
                            @if ($coverUrl)
                                onerror="this.onerror=null;this.style.display='none';var ph=document.getElementById('bannerPlaceholder');if(ph){ph.style.display='flex';}"
                            @endif
                        >

                        {{-- Cover overlay text --}}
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
                            <div
                                style="
                                    background: rgba(0,0,0,0.55);
                                    color: #fff;
                                    padding: 12px 14px;
                                    border-radius: 12px;
                                    backdrop-filter: blur(6px);
                                    max-width: 520px;
                                "
                            >
                                @if ($event->cover_title)
                                    <div id="coverTitleOverlay" style="font-weight: 800; font-size: 14px; line-height: 1.2;">
                                        {{ $event->cover_title }}
                                    </div>
                                @else
                                    <div id="coverTitleOverlay" style="font-weight: 800; font-size: 14px; line-height: 1.2; display:none;"></div>
                                @endif
                                @if ($event->cover_description)
                                    <div id="coverDescOverlay" style="margin-top: 6px; font-size: 13px; line-height: 1.35; opacity: 0.95;">
                                        {{ $event->cover_description }}
                                    </div>
                                @else
                                    <div id="coverDescOverlay" style="margin-top: 6px; font-size: 13px; line-height: 1.35; opacity: 0.95; display:none;"></div>
                                @endif
                            </div>
                        </div>
                    @endif

                </div>

                <div class="event-design-meta">
                    <div class="event-design-metaPrimary">
                        <h2 class="event-design-title">{{ $event->name }}</h2>
                        <div class="event-design-taglineBlock">
                            <label for="tagline_input" class="event-design-taglineLabel">Tagline</label>
                            <input
                                id="tagline_input"
                                type="text"
                                class="input w-full text-sm event-design-taglineInput"
                                maxlength="500"
                                value="{{ old('tagline', $event->tagline) }}"
                                placeholder="Optional - shown under the title on the public event page"
                                autocomplete="off"
                            />
                            <div class="event-design-taglineActions">
                                <button type="button" class="reg-btn reg-btn-primary" data-save-tagline>Save tagline</button>
                                <span class="text-sm text-slate-600 hidden" data-tagline-loading aria-live="polite">Saving...</span>
                            </div>
                        </div>
                    </div>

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

            {{-- Tabs: only sections enabled in Website tabs (+ mandatory media tabs), same order as saved + appended media --}}
            <section class="reg-card event-design-tabsCard" aria-label="Event website tabs">
                <div class="reg-tabs" role="tablist" aria-label="Event website sections">
                    @foreach ($designVisiblePanels as $idx => $panelKey)
                        @php
                            $tabLabel = $designTabLabels[$panelKey] ?? $panelKey;
                            $isFirstDesignTab = $idx === 0;
                        @endphp
                        <button
                            type="button"
                            class="reg-tab {{ $isFirstDesignTab ? 'reg-tab-active' : '' }}"
                            data-design-tab="{{ $panelKey }}"
                            id="design-tab-{{ $panelKey }}"
                            role="tab"
                            aria-selected="{{ $isFirstDesignTab ? 'true' : 'false' }}"
                            aria-controls="design-panel-{{ $panelKey }}"
                            tabindex="{{ $isFirstDesignTab ? '0' : '-1' }}"
                        >{{ $tabLabel }}</button>
                    @endforeach
                </div>
            </section>

            {{-- 2-column layout --}}
            <div class="event-design-grid">
                <main class="event-design-main">
                    <section
                        class="reg-card{{ $designPanelUi['about']['active'] ? '' : ' hidden' }}"
                        data-design-panel="about"
                        id="design-panel-about"
                        role="tabpanel"
                        @if ($designPanelUi['about']['enabled'])
                            aria-labelledby="design-tab-about"
                        @else
                            aria-label="{{ $designTabLabels['about'] }}"
                        @endif
                        @unless ($designPanelUi['about']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['about']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['about']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Description</h3>
                        </div>

                        <form method="POST" action="#" data-description-form>
                            @csrf

                            <textarea
                                id="event-description"
                                name="description"
                                class="textarea w-full richtext-editor"
                                rows="10"
                            >{{ old('description', $event->description) }}</textarea>

                            <div class="mt-3 flex justify-end">
                                <button type="submit" class="reg-btn reg-btn-primary" data-save-description>Save Description</button>
                            </div>
                        </form>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['thumbnail']['active'] ? '' : ' hidden' }}"
                        data-design-panel="thumbnail"
                        id="design-panel-thumbnail"
                        role="tabpanel"
                        @if ($designPanelUi['thumbnail']['enabled'])
                            aria-labelledby="design-tab-thumbnail"
                        @else
                            aria-label="{{ $designTabLabels['thumbnail'] }}"
                        @endif
                        @unless ($designPanelUi['thumbnail']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['thumbnail']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['thumbnail']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Thumbnail <span class="text-red-600">*</span></h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php
                                $thumbUrl = $toImageUrl($event->thumbnail_image ?: null);
                            @endphp
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:gap-6">
                                <div class="w-full sm:w-56">
                                    <div class="aspect-square w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 flex items-center justify-center">
                                        @if ($thumbUrl)
                                            <img id="thumbnailPreview" src="{{ $thumbUrl }}" alt="Thumbnail" class="h-full w-full object-cover" onerror="this.onerror=null;this.style.display='none';">
                                        @else
                                            <img id="thumbnailPreview" src="" alt="Thumbnail" class="h-full w-full object-cover hidden">
                                            <div id="thumbnailPlaceholder" class="text-sm text-slate-500 px-3 text-center">No thumbnail uploaded</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex-1 min-w-0">
                                 
                                    <div class="mt-4 flex flex-wrap items-center gap-3">
                                        <input type="file" id="thumbnailInput" class="sr-only" accept="image/*">
                                        <label for="thumbnailInput" class="reg-btn reg-btn-ghost">Choose image</label>
                                        <button type="button" class="reg-btn reg-btn-primary" data-save-thumbnail>Save thumbnail</button>
                                        <span class="text-sm text-slate-600 hidden" data-thumbnail-loading aria-live="polite">Uploading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['gallery']['active'] ? '' : ' hidden' }}"
                        data-design-panel="gallery"
                        id="design-panel-gallery"
                        role="tabpanel"
                        @if ($designPanelUi['gallery']['enabled'])
                            aria-labelledby="design-tab-gallery"
                        @else
                            aria-label="{{ $designTabLabels['gallery'] }}"
                        @endif
                        @unless ($designPanelUi['gallery']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['gallery']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['gallery']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Gallery</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <div class="flex flex-wrap items-center gap-3">
                                <input type="file" id="galleryInput" class="sr-only" multiple accept="image/*">
                                <label for="galleryInput" class="reg-btn reg-btn-ghost">Choose Files</label>
                                <div class="text-sm text-slate-600" data-gallery-files>no files selected</div>
                                <button type="button" class="reg-btn reg-btn-primary" data-upload-gallery>Upload</button>
                                <div class="text-sm text-slate-600 hidden" data-gallery-loading>Uploading...</div>
                            </div>
                            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-gallery-grid>
                                @foreach (($gallery ?? []) as $img)
                                    <div class="relative group" data-gallery-item="{{ $img->id }}">
                                        <div class="aspect-square w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                            <img
                                                src="{{ asset('storage/' . $img->image) }}"
                                                alt="Gallery image"
                                                class="h-full w-full object-cover"
                                                onerror="this.onerror=null;this.style.display='none';"
                                            >
                                        </div>
                                        <div class="mt-2 space-y-2">
                                            <input
                                                type="text"
                                                class="input w-full text-xs"
                                                placeholder="Title (optional)"
                                                value="{{ $img->title ?? '' }}"
                                                data-gallery-title="{{ $img->id }}"
                                            >
                                            <input
                                                type="text"
                                                class="input w-full text-xs"
                                                placeholder="Short description (optional)"
                                                value="{{ $img->description ?? '' }}"
                                                data-gallery-desc="{{ $img->id }}"
                                            >
                                            <div class="flex justify-end">
                                                <button type="button" class="reg-btn reg-btn-ghost text-xs" data-save-gallery-meta="{{ $img->id }}" data-save-url="{{ route('organizer.events.gallery.meta', ['event' => $event->id, 'gallery' => $img->id]) }}">Save</button>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            class="reg-btn reg-btn-ghost absolute top-2 right-2 !p-0 w-8 h-8 rounded-full hidden group-hover:inline-flex items-center justify-center"
                                            aria-label="Delete image"
                                            data-delete-gallery="{{ $img->id }}"
                                        >&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['carousel']['active'] ? '' : ' hidden' }}"
                        data-design-panel="carousel"
                        id="design-panel-carousel"
                        role="tabpanel"
                        @if ($designPanelUi['carousel']['enabled'])
                            aria-labelledby="design-tab-carousel"
                        @else
                            aria-label="{{ $designTabLabels['carousel'] }}"
                        @endif
                        @unless ($designPanelUi['carousel']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['carousel']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['carousel']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Cover Image</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <div class="mb-4 rounded-xl border border-[color-mix(in_srgb,var(--event-primary-color)_55%,#cbd5e1)] bg-[color-mix(in_srgb,var(--event-primary-color)_14%,white)] px-4 py-3 text-sm text-slate-800">
                                <span class="font-semibold" style="color: var(--event-primary-color);">Tip:</span>
                                <span class="ml-1">Upload one image to use it as a cover image. Upload multiple images to create a carousel slider.</span>
                            </div>
                            <div class="grid grid-cols-1 gap-4">
                                <div class="rounded-xl border border-slate-200 bg-white p-4">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <input type="file" id="carouselImagesInput" class="sr-only" accept="image/*" multiple>
                                        <label for="carouselImagesInput" class="reg-btn reg-btn-ghost">Choose Images</label>
                                        <div class="text-sm text-slate-600" data-carousel-files>no files selected</div>
                                        <button type="button" class="reg-btn reg-btn-primary" data-save-carousel-multi>Upload</button>
                                        <div class="text-sm text-slate-600 hidden" data-carousel-loading>Uploading...</div>
                                    </div>
                                </div>

                                {{-- Existing carousel items (show like Gallery) --}}
                                @if ($event->relationLoaded('carousels') && $event->carousels->isNotEmpty())
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-carousel-existing-grid>
                                        @foreach ($event->carousels as $slide)
                                            @php
                                                $slideUrl = $toImageUrl($slide->image);
                                            @endphp
                                            <div class="relative group rounded-xl border border-slate-200 bg-white overflow-hidden">
                                                @if ($slideUrl)
                                                    <div class="aspect-square w-full overflow-hidden bg-slate-50">
                                                        <img
                                                            src="{{ $slideUrl }}"
                                                            alt="Carousel image"
                                                            class="h-full w-full object-cover"
                                                            onerror="this.onerror=null;this.style.display='none';"
                                                        >
                                                    </div>
                                                @else
                                                    <div class="aspect-square w-full flex items-center justify-center text-xs text-slate-500 bg-slate-50">Image not found</div>
                                                @endif
                                                <div class="p-3 space-y-2">
                                                    <input
                                                        type="text"
                                                        class="input w-full text-xs"
                                                        placeholder="Title (optional)"
                                                        value="{{ $slide->title ?? '' }}"
                                                        data-carousel-title="{{ $slide->id }}"
                                                    >
                                                    <input
                                                        type="text"
                                                        class="input w-full text-xs"
                                                        placeholder="Short description (optional)"
                                                        value="{{ $slide->description ?? '' }}"
                                                        data-carousel-desc="{{ $slide->id }}"
                                                    >
                                                    <div class="flex justify-end">
                                                        <button type="button" class="reg-btn reg-btn-ghost text-xs" data-save-carousel-meta="{{ $slide->id }}" data-save-url="{{ route('organizer.events.carousel.meta', ['event' => $event->id, 'carousel' => $slide->id]) }}">Save</button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-carousel-items></div>
                            </div>
                        </div>
                    </section>

                    @php
                        $sections = is_array($event->website?->sections_content) ? $event->website?->sections_content : [];
                    @endphp

                    <section
                        class="reg-card{{ $designPanelUi['agenda']['active'] ? '' : ' hidden' }}"
                        data-design-panel="agenda"
                        id="design-panel-agenda"
                        role="tabpanel"
                        @if ($designPanelUi['agenda']['enabled'])
                            aria-labelledby="design-tab-agenda"
                        @else
                            aria-label="{{ $designTabLabels['agenda'] }}"
                        @endif
                        @unless ($designPanelUi['agenda']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['agenda']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['agenda']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Agenda</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <p class="text-sm text-slate-600">
                                This tab controls the public “Agenda” section. Add agenda/session content here.
                            </p>
                            <form class="mt-4 space-y-3" data-section-form data-section-key="agenda" data-save-url="{{ route('organizer.events.website.sections.save', $event) }}">
                                @csrf
                                <textarea id="website_section_agenda" class="textarea w-full richtext-editor" rows="8" data-section-input>{{ old('agenda', (string) ($sections['agenda'] ?? '')) }}</textarea>
                                <div class="flex items-center justify-end gap-3">
                                    <span class="text-xs text-slate-500" data-section-status aria-live="polite"></span>
                                    <button type="submit" class="reg-btn reg-btn-primary">Save Agenda</button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['speakers']['active'] ? '' : ' hidden' }}"
                        data-design-panel="speakers"
                        id="design-panel-speakers"
                        role="tabpanel"
                        @if ($designPanelUi['speakers']['enabled'])
                            aria-labelledby="design-tab-speakers"
                        @else
                            aria-label="{{ $designTabLabels['speakers'] }}"
                        @endif
                        @unless ($designPanelUi['speakers']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['speakers']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['speakers']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Speakers</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <p class="text-sm text-slate-600">
                                Add speakers for the public event page. They appear when the <strong>Speakers</strong> tab is enabled in Website tabs. Name is required; image, designation, and about are optional.
                            </p>

                            @if ($errors->has('full_name') || $errors->has('photo') || $errors->has('title') || $errors->has('bio'))
                                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                    <ul class="list-disc space-y-1 pl-5">
                                        @foreach (['full_name', 'photo', 'title', 'bio'] as $sf)
                                            @foreach ($errors->get($sf) as $msg)
                                                <li>{{ $msg }}</li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @php
                                $designSpeakers = $speakers ?? collect();
                                $designGate = auth()->user() ? \Illuminate\Support\Facades\Gate::forUser(auth()->user()) : null;
                                $canBrowseSpeakersPanel = (bool) ($designGate?->allows('browseSpeakers', $event) ?? false);
                                $canManageSpeakersPanel = (bool) ($designGate?->allows('manageSpeakers', $event) ?? false);
                            @endphp
                            @if (! $canBrowseSpeakersPanel)
                                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                    You do not have permission to view the speakers list.
                                </div>
                            @elseif ($designSpeakers->isNotEmpty())
                                <div class="mt-5 space-y-3">
                                    @foreach ($designSpeakers as $sp)
                                        <div class="flex flex-wrap items-start gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                            <div class="h-14 w-14 shrink-0 overflow-hidden rounded-full bg-slate-200 ring-1 ring-slate-100">
                                                @if ($sp->photo_path)
                                                    <img src="{{ asset('storage/'.$sp->photo_path) }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                                                @else
                                                    <div class="flex h-full w-full items-center justify-center text-xs font-semibold text-slate-500">
                                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($sp->first_name ?? '?', 0, 1)) }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="font-semibold text-slate-900">{{ $sp->full_name }}</div>
                                                @if (filled($sp->title))
                                                    <div class="mt-0.5 text-sm text-slate-600">{{ $sp->title }}</div>
                                                @endif
                                                @if (filled($sp->bio))
                                                    <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($sp->bio), 160) }}</p>
                                                @endif
                                            </div>
                                            @if ($canManageSpeakersPanel)
                                                <form
                                                    method="POST"
                                                    action="{{ route('events.speakers.destroy', [$event, $sp]) }}?return_to=organizer_design"
                                                    class="shrink-0"
                                                    onsubmit="return confirm('Remove this speaker from the event website?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="reg-btn reg-btn-ghost text-red-700 hover:bg-red-50">Remove</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($canManageSpeakersPanel)
                                <form
                                    method="POST"
                                    action="{{ route('events.speakers.store', $event) }}?return_to=organizer_design"
                                    enctype="multipart/form-data"
                                    class="mt-6 space-y-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-4"
                                >
                                    @csrf
                                    <input type="hidden" name="status" value="confirmed">

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-slate-700" for="design-speaker-name">Speaker name <span class="text-red-600">*</span></label>
                                    <input
                                        id="design-speaker-name"
                                        type="text"
                                        name="full_name"
                                        value="{{ old('full_name') }}"
                                        required
                                        autocomplete="name"
                                        class="input w-full"
                                        placeholder="First Last"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-slate-700" for="design-speaker-photo">Speaker image</label>
                                    <input
                                        id="design-speaker-photo"
                                        type="file"
                                        name="photo"
                                        accept="image/*"
                                        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                                    />
                                    <p class="mt-1 text-xs text-slate-500">PNG or JPG, up to 5&nbsp;MB.</p>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-slate-700" for="design-speaker-title">Speakers designation</label>
                                    <input
                                        id="design-speaker-title"
                                        type="text"
                                        name="title"
                                        value="{{ old('title') }}"
                                        class="input w-full"
                                        placeholder="e.g. CEO, Keynote speaker"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-slate-700" for="design-speaker-bio">About <span class="text-slate-400">(optional)</span></label>
                                    <textarea
                                        id="design-speaker-bio"
                                        name="bio"
                                        rows="4"
                                        class="textarea w-full"
                                        placeholder="Short bio for the event page"
                                    >{{ old('bio') }}</textarea>
                                </div>

                                    <div class="flex justify-end">
                                        <button type="submit" class="reg-btn reg-btn-primary">Add speaker</button>
                                    </div>
                                </form>
                            @elseif ($canBrowseSpeakersPanel)
                                <p class="mt-4 text-sm text-slate-600">You can view speakers but cannot add or remove them.</p>
                            @endif
                        </div>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['exhibitors']['active'] ? '' : ' hidden' }}"
                        data-design-panel="exhibitors"
                        id="design-panel-exhibitors"
                        role="tabpanel"
                        @if ($designPanelUi['exhibitors']['enabled'])
                            aria-labelledby="design-tab-exhibitors"
                        @else
                            aria-label="{{ $designTabLabels['exhibitors'] }}"
                        @endif
                        @unless ($designPanelUi['exhibitors']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['exhibitors']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['exhibitors']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Exhibitors</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <p class="text-sm text-slate-600">
                                This tab controls the public “Exhibitors” section. Add exhibitor content here.
                            </p>
                            <form class="mt-4 space-y-3" data-section-form data-section-key="exhibitors" data-save-url="{{ route('organizer.events.website.sections.save', $event) }}">
                                @csrf
                                <textarea id="website_section_exhibitors" class="textarea w-full richtext-editor" rows="8" data-section-input>{{ old('exhibitors', (string) ($sections['exhibitors'] ?? '')) }}</textarea>
                                <div class="flex items-center justify-end gap-3">
                                    <span class="text-xs text-slate-500" data-section-status aria-live="polite"></span>
                                    <button type="submit" class="reg-btn reg-btn-primary">Save Exhibitors</button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['donate']['active'] ? '' : ' hidden' }}"
                        data-design-panel="donate"
                        id="design-panel-donate"
                        role="tabpanel"
                        @if ($designPanelUi['donate']['enabled'])
                            aria-labelledby="design-tab-donate"
                        @else
                            aria-label="{{ $designTabLabels['donate'] }}"
                        @endif
                        @unless ($designPanelUi['donate']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['donate']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['donate']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Donate</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <p class="text-sm text-slate-600">
                                This tab controls the public “Donate” section. Add donation / fundraising content here.
                            </p>
                            <form class="mt-4 space-y-3" data-section-form data-section-key="donate" data-save-url="{{ route('organizer.events.website.sections.save', $event) }}">
                                @csrf
                                <textarea id="website_section_donate" class="textarea w-full richtext-editor" rows="8" data-section-input>{{ old('donate', (string) ($sections['donate'] ?? '')) }}</textarea>
                                <div class="flex items-center justify-end gap-3">
                                    <span class="text-xs text-slate-500" data-section-status aria-live="polite"></span>
                                    <button type="submit" class="reg-btn reg-btn-primary">Save Donate</button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <section
                        class="reg-card{{ $designPanelUi['venue_map']['active'] ? '' : ' hidden' }}"
                        data-design-panel="venue_map"
                        id="design-panel-venue_map"
                        role="tabpanel"
                        @if ($designPanelUi['venue_map']['enabled'])
                            aria-labelledby="design-tab-venue_map"
                        @else
                            aria-label="{{ $designTabLabels['venue_map'] }}"
                        @endif
                        @unless ($designPanelUi['venue_map']['active']) hidden @endunless
                        data-design-panel-enabled="{{ $designPanelUi['venue_map']['enabled'] ? '1' : '0' }}"
                        @unless ($designPanelUi['venue_map']['enabled']) inert @endunless
                    >
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Venue Map</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <p class="text-sm text-slate-600">
                                This tab controls the public “Venue Map” section. Add venue map content here.
                            </p>
                            <form class="mt-4 space-y-3" data-section-form data-section-key="venue_map" data-save-url="{{ route('organizer.events.website.sections.save', $event) }}">
                                @csrf
                                <textarea id="website_section_venue_map" class="textarea w-full richtext-editor" rows="8" data-section-input>{{ old('venue_map', (string) ($sections['venue_map'] ?? '')) }}</textarea>
                                <div class="flex items-center justify-end gap-3">
                                    <span class="text-xs text-slate-500" data-section-status aria-live="polite"></span>
                                    <button type="submit" class="reg-btn reg-btn-primary">Save Venue Map</button>
                                </div>
                            </form>
                        </div>
                    </section>
                </main>

                <aside class="event-design-sidebar">
                    <section class="reg-card">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Date &amp; Time</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <div class="event-design-sideValue">{{ $dateLine }}</div>
                            <div class="event-design-sideMuted">{{ $timeLine }}</div>
                        </div>
                    </section>

                    <section class="reg-card">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Website Sections Shape</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <style>
                                .event-design-page [data-shape-option]{
                                    display:flex;
                                    align-items:center;
                                    justify-content:space-between;
                                    gap:12px;
                                    padding:10px 12px;
                                    border:1px solid #e5e7eb;
                                    border-radius:12px;
                                    background:#fff;
                                    cursor:pointer;
                                    user-select:none;
                                }
                                .event-design-page [data-shape-option].is-active{
                                    border-color: var(--event-primary-color);
                                    box-shadow: 0 0 0 1px var(--event-primary-color);
                                }
                                .event-design-page [data-shape-option]:hover{
                                    border-color: color-mix(in_srgb,var(--event-primary-color)_55%,#cbd5e1);
                                }
                            </style>

                            {{-- keep a hidden select for existing upload JS --}}
                            <select class="hidden" data-media-shape aria-hidden="true" tabindex="-1">
                                <option value="square" @selected(($event->media_shape ?? 'square') === 'square')>Square</option>
                                <option value="rectangular" @selected(($event->media_shape ?? 'square') === 'rectangular')>Rounded</option>
                            </select>

                            <div class="grid grid-cols-1 gap-2" role="radiogroup" aria-label="Image shape">
                                <div data-shape-option data-shape-value="square" class="{{ (($event->media_shape ?? 'square') === 'square') ? 'is-active' : '' }}">
                                    <div class="text-sm font-semibold text-slate-900">Square</div>
                                </div>
                                <div data-shape-option data-shape-value="rectangular" class="{{ (($event->media_shape ?? 'square') === 'rectangular') ? 'is-active' : '' }}">
                                    <div class="text-sm font-semibold text-slate-900">Rounded</div>
                                </div>
                            </div>
                            <div class="mt-2 text-xs text-slate-600">Used for Gallery and Cover Image uploads.</div>
                        </div>
                    </section>

                    <section class="reg-card" aria-label="Website tabs">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Website tabs</h3>
                        </div>
                        <div class="event-design-cardBody">
                            @php
                                $tabOptions = [
                                    ['key' => 'about', 'label' => 'About'],
                                    ['key' => 'agenda', 'label' => 'Agenda'],
                                    ['key' => 'speakers', 'label' => 'Speakers'],
                                    ['key' => 'exhibitors', 'label' => 'Exhibitors'],
                                    ['key' => 'donate', 'label' => 'Donate'],
                                    ['key' => 'venue_map', 'label' => 'Venue Map'],
                                ];
                                $currentTabs = is_array($event->website?->visible_tabs) ? $event->website?->visible_tabs : [];
                                $currentTabs = array_values(array_filter(array_map('strval', $currentTabs), fn ($v) => $v !== ''));
                                if (count($currentTabs) < 1) {
                                    $currentTabs = ['about'];
                                }
                            @endphp

                            <div class="space-y-2" data-visible-tabs>
                                @foreach ($tabOptions as $opt)
                                    @php $tabId = 'website_tab_' . $opt['key']; @endphp
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input
                                            type="checkbox"
                                            class="checkbox"
                                            id="{{ $tabId }}"
                                            name="visible_tabs[]"
                                            value="{{ $opt['key'] }}"
                                            @checked(in_array($opt['key'], $currentTabs, true))
                                        >
                                        <span>{{ $opt['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <p class="mt-2 text-xs text-slate-500">
                                Controls which tabs appear on the public event site.
                            </p>

                            <div class="mt-3 flex items-center justify-end gap-3">
                                <span class="text-sm text-slate-600 hidden" data-tabs-saving aria-live="polite">Saving…</span>
                                <button type="button" class="reg-btn reg-btn-primary" data-save-visible-tabs>Save tabs</button>
                            </div>
                        </div>
                    </section>

                    <section class="reg-card">
                        <div class="event-design-cardHead">
                            <h3 class="event-design-cardTitle">Share this event</h3>
                        </div>
                        <div class="event-design-cardBody">
                            <div class="event-design-share" role="list" data-public-event-url="{{ $publicEventUrl }}">
                                <button type="button" class="reg-btn reg-btn-ghost event-design-shareBtn" data-social-platform="linkedin" aria-label="Share on LinkedIn" title="LinkedIn" data-social-url="{{ data_get($event->social_links, 'linkedin', '') }}">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.44-2.14 2.94v5.67H9.32V9h3.41v1.6h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.25 2.36 4.25 5.43v6.27zM5.34 7.43a2.06 2.06 0 110-4.12 2.06 2.06 0 010 4.12zM7.12 20.45H3.56V9h3.56v11.45z"/>
                                    </svg>
                                </button>
                                <button type="button" class="reg-btn reg-btn-ghost event-design-shareBtn" data-social-platform="facebook" aria-label="Share on Facebook" title="Facebook" data-social-url="{{ data_get($event->social_links, 'facebook', '') }}">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path d="M22 12a10 10 0 10-11.5 9.9v-7h-2.1V12h2.1V9.8c0-2.1 1.25-3.3 3.17-3.3.92 0 1.88.16 1.88.16v2.07h-1.06c-1.04 0-1.36.65-1.36 1.31V12h2.32l-.37 2.9h-1.95v7A10 10 0 0022 12z"/>
                                    </svg>
                                </button>
                                <button type="button" class="reg-btn reg-btn-ghost event-design-shareBtn" data-social-platform="x" aria-label="Share on X" title="X" data-social-url="{{ data_get($event->social_links, 'x', '') }}">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                        <path d="M18.9 2H22l-6.8 7.8L23 22h-6.2l-4.9-6.4L6.3 22H2l7.4-8.5L1 2h6.3l4.4 5.8L18.9 2zm-1.1 18h1.7L6.4 3.9H4.6L17.8 20z"/>
                                    </svg>
                                </button>
                                <button type="button" class="reg-btn reg-btn-ghost event-design-shareBtn" data-social-platform="email" aria-label="Share by email" title="Email" data-social-url="{{ data_get($event->social_links, 'email', '') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v16H4V4z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6l8 7 8-7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </section>

                    <section class="reg-card" aria-label="Colors">
                        <button type="button" class="event-design-colorsHead" data-colors-toggle aria-expanded="true">
                            <span class="event-design-colorsTitle">Colors</span>
                            <span class="event-design-colorsChevron" aria-hidden="true"></span>
                        </button>

                        <div class="event-design-colorsBody" data-colors-body>
                            <div class="event-design-colorRow">
                                <div class="event-design-colorLabel">Accent &amp; buttons</div>
                                <div class="event-design-colorControl">
                                    <input
                                        type="text"
                                        inputmode="text"
                                        class="event-design-colorHex"
                                        value="{{ $designPrimary }}"
                                        data-color-hex="primary_color"
                                        readonly
                                    >
                                    <input
                                        type="color"
                                        id="primaryColorPicker"
                                        value="{{ $designPrimary }}"
                                        class="event-design-colorSwatch"
                                        data-color-picker="primary_color"
                                    >
                                </div>
                            </div>
                            <div class="event-design-colorRow">
                                <div class="event-design-colorLabel">Page background</div>
                                <div class="event-design-colorControl">
                                    <input
                                        type="text"
                                        inputmode="text"
                                        class="event-design-colorHex"
                                        value="{{ $event->page_background_color ?? '#F9FAFB' }}"
                                        data-color-hex="page_background_color"
                                        readonly
                                    >
                                    <input
                                        type="color"
                                        id="pageBgColorPicker"
                                        value="{{ $event->page_background_color ?? '#F9FAFB' }}"
                                        class="event-design-colorSwatch"
                                        data-color-picker="page_background_color"
                                    >
                                </div>
                            </div>

                            <div class="event-design-colorRow">
                                <div class="event-design-colorLabel">Event name</div>
                                <div class="event-design-colorControl">
                                    <input
                                        type="text"
                                        class="event-design-colorHex"
                                        value="{{ $event->event_name_color ?? '#111827' }}"
                                        data-color-hex="event_name_color"
                                        readonly
                                    >
                                    <input
                                        type="color"
                                        id="eventNameColorPicker"
                                        value="{{ $event->event_name_color ?? '#111827' }}"
                                        class="event-design-colorSwatch"
                                        data-color-picker="event_name_color"
                                    >
                                </div>
                            </div>

                            <div class="event-design-colorRow">
                                <div class="event-design-colorLabel">Tabs text</div>
                                <div class="event-design-colorControl">
                                    <input
                                        type="text"
                                        class="event-design-colorHex"
                                        value="{{ $event->tabs_text_color ?? '#64748b' }}"
                                        data-color-hex="tabs_text_color"
                                        readonly
                                    >
                                    <input
                                        type="color"
                                        id="tabsTextColorPicker"
                                        value="{{ $event->tabs_text_color ?? '#64748b' }}"
                                        class="event-design-colorSwatch"
                                        data-color-picker="tabs_text_color"
                                    >
                                </div>
                            </div>

                            <div class="event-design-colorRow">
                                <div class="event-design-colorLabel">Selected tab text</div>
                                <div class="event-design-colorControl">
                                    <input
                                        type="text"
                                        class="event-design-colorHex"
                                        value="{{ $event->selected_tab_text_color ?? $event->tabs_text_color ?? '#64748b' }}"
                                        data-color-hex="selected_tab_text_color"
                                        readonly
                                    >
                                    <input
                                        type="color"
                                        id="selectedTabTextColorPicker"
                                        value="{{ $event->selected_tab_text_color ?? $event->tabs_text_color ?? '#64748b' }}"
                                        class="event-design-colorSwatch"
                                        data-color-picker="selected_tab_text_color"
                                    >
                                </div>
                            </div>
                        </div>
                    </section>

                </aside>
            </div>

            <footer class="reg-card reg-card-slim">
                <div class="reg-row">
                    <div class="event-design-footerMeta">
                        <div class="event-design-footerTitle">{{ $event->name }}</div>
                        <div class="event-design-footerSub">Organizer: {{ $organizer?->name ?? 'Organizer' }}</div>
                    </div>
                    <div class="reg-row-right">
                        <button type="button" class="reg-btn reg-btn-primary" data-save-all style="background: var(--event-primary-color); border-color: color-mix(in srgb, var(--event-primary-color) 78%, black);">
                            Save All
                        </button>
                        <span class="text-sm text-slate-600 hidden" data-save-all-loading aria-live="polite">Saving...</span>
                        <a class="reg-btn reg-btn-ghost" href="{{ route('events.dashboard', $event) }}">Cancel</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</div>

@include('partials.ckeditor-4-standard')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Minimal Bootstrap-like CSS for the banner carousel (in case Bootstrap CSS isn't loaded here).
    if (!document.getElementById('bannerCarouselCssDesign')) {
        var style = document.createElement('style');
        style.id = 'bannerCarouselCssDesign';
        style.textContent = ''
            + '[data-design-carousel] .carousel{position:relative;height:100%;}'
            + '[data-design-carousel] .carousel-inner{position:relative;width:100%;height:100%;overflow:hidden;border-radius:16px;}'
            + '[data-design-carousel] .carousel-item{display:none;width:100%;height:100%;}'
            + '[data-design-carousel] .carousel-item.active{display:block;}'
            + '[data-design-carousel] .carousel-item img{width:100%;height:100%;object-fit:cover;display:block;}'
            + '[data-design-carousel] .carousel-control-prev,[data-design-carousel] .carousel-control-next{position:absolute;top:50%;transform:translateY(-50%);width:auto;opacity:1;padding:0 8px;z-index:5;}'
            + '[data-design-carousel] .carousel-control-prev{left:12px;}'
            + '[data-design-carousel] .carousel-control-next{right:12px;}';
        document.head.appendChild(style);
    }

    // Mutual exclusivity warning when switching design type; persist to server (was client-only before).
    var typeRadios = Array.prototype.slice.call(document.querySelectorAll('[data-design-type-radio]'));
    var hasCoverData = {{ ($event->banner_image || $event->cover_image) ? 'true' : 'false' }};
    var hasCarouselData = {{ ($event->carousel_image || ($event->relationLoaded('carousels') && $event->carousels->isNotEmpty())) ? 'true' : 'false' }};
    var saveDesignUrl = @json(route('organizer.events.saveDesign', $event));
    var saveVisibleTabsUrl = @json(route('organizer.events.saveVisibleTabs', $event));
    function currentType() {
        var checked = typeRadios.find(function (r) { return r.checked; });
        return checked ? checked.value : 'cover';
    }
    var lastType = currentType();
    typeRadios.forEach(function (r) {
        r.addEventListener('change', function () {
            var next = currentType();
            if (next === lastType) return;
            var shouldWarn = (lastType === 'cover' && hasCoverData) || (lastType === 'carousel' && hasCarouselData);
            if (shouldWarn) {
                var ok = window.confirm('Switching will remove previous data. Continue?');
                if (!ok) {
                    typeRadios.forEach(function (x) { x.checked = (x.value === lastType); });
                    return;
                }
            }
            fetch(saveDesignUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    Accept: 'application/json'
                },
                body: JSON.stringify({ design_type: next })
            })
                .then(function (res) {
                    return res.text().then(function (text) {
                        var data = null;
                        try {
                            data = text ? JSON.parse(text) : null;
                        } catch (e) {
                            data = null;
                        }
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function (result) {
                    if (result.ok && result.data && result.data.success) {
                        lastType = next;
                        hasCoverData = false;
                        hasCarouselData = false;
                        window.showToast('Design type saved', 'success');
                        window.location.reload();
                    } else {
                        window.showToast('Could not save design type', 'error');
                        typeRadios.forEach(function (x) { x.checked = (x.value === lastType); });
                    }
                })
                .catch(function () {
                    window.showToast('Could not save design type', 'error');
                    typeRadios.forEach(function (x) { x.checked = (x.value === lastType); });
                });
        });
    });

    var bannerPlaceholderEl = document.getElementById('bannerPlaceholder');

    /**
     * Tab system (About / Gallery / Carousel): one panel visible, others inert + hidden.
     * Error state (design-tab--error) is per-tab only; cleared on successful save or local edit (see bindTabDirtyClears).
     */
    function parseFetchResult(res, text) {
        var data = null;
        try {
            data = text ? JSON.parse(text) : null;
        } catch (e) {
            data = null;
        }
        return { ok: res.ok, status: res.status, data: data };
    }

    function setDesignTabIndicator(tabKey, mode) {
        var el = document.querySelector('.event-design-page [data-design-tab="' + tabKey + '"]');
        if (!el) return;
        if (mode === 'error') {
            el.classList.add('design-tab--error');
            el.setAttribute('aria-invalid', 'true');
        } else {
            el.classList.remove('design-tab--error');
            el.removeAttribute('aria-invalid');
        }
    }

    // Tabs: strip matches EventWebsite.visible_tabs (+ mandatory media); panels with data-design-panel-enabled="0" stay hidden/inert.
    var designAllowedTabs = @json($designVisiblePanelsArray);
    var designDefaultTab = @json($designDefaultTab);
    var tabBtns = Array.prototype.slice.call(document.querySelectorAll('[data-design-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-design-panel]'));
    function resolveDesignTabKey(key) {
        if (designAllowedTabs.indexOf(key) !== -1) {
            return key;
        }
        return designDefaultTab;
    }
    function setActiveTab(key) {
        key = resolveDesignTabKey(key);
        tabBtns.forEach(function (b) {
            var isActive = b.getAttribute('data-design-tab') === key;
            b.classList.toggle('reg-tab-active', isActive);
            b.classList.toggle('reg-tab', true);
            b.setAttribute('aria-selected', isActive ? 'true' : 'false');
            b.setAttribute('tabindex', isActive ? '0' : '-1');
        });
        panels.forEach(function (p) {
            var enabled = p.getAttribute('data-design-panel-enabled') !== '0';
            var panelKey = p.getAttribute('data-design-panel');
            var show = enabled && panelKey === key;
            p.classList.toggle('hidden', !show);
            if (show) {
                p.removeAttribute('hidden');
            } else {
                p.setAttribute('hidden', '');
            }
            if ('inert' in p) {
                p.inert = !enabled || !show;
            }
        });
    }
    tabBtns.forEach(function (b) {
        b.addEventListener('click', function () {
            setActiveTab(b.getAttribute('data-design-tab'));
        });
        b.addEventListener('keydown', function (e) {
            var keys = { ArrowLeft: -1, ArrowRight: 1, Home: 'home', End: 'end' };
            var dir = keys[e.key];
            if (dir === undefined) return;
            e.preventDefault();
            var i = tabBtns.indexOf(b);
            var next = i;
            if (dir === 'home') next = 0;
            else if (dir === 'end') next = tabBtns.length - 1;
            else next = (i + dir + tabBtns.length) % tabBtns.length;
            var t = tabBtns[next];
            setActiveTab(t.getAttribute('data-design-tab'));
            try { t.focus(); } catch (err) {}
        });
    });
    var initialDesignTab = designDefaultTab;
    try {
        var hashKey = (window.location.hash || '').replace(/^#/, '');
        var hashMatch = hashKey.match(/^design-panel-(.+)$/);
        if (hashMatch && designAllowedTabs.indexOf(hashMatch[1]) !== -1) {
            initialDesignTab = hashMatch[1];
        }
    } catch (e) {}
    setActiveTab(initialDesignTab);

    (function bindTabDirtyClears() {
        var ckAttempts = 0;
        function bindCk() {
            ckAttempts += 1;
            if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances['event-description']) {
                CKEDITOR.instances['event-description'].on('change', function () {
                    setDesignTabIndicator('about', 'ok');
                });
                return;
            }
            if (ckAttempts < 60) {
                setTimeout(bindCk, 50);
            }
        }
        bindCk();
        var gIn = document.getElementById('galleryInput');
        if (gIn) {
            gIn.addEventListener('change', function () {
                setDesignTabIndicator('gallery', 'ok');
            });
        }
    })();

    var bannerPreview = document.getElementById('bannerPreview');
    var bannerCarousel = document.getElementById('bannerCarouselDesign');

    function ensureLiveBannerCarousel() {
        if (bannerCarousel && bannerCarousel.parentElement) return bannerCarousel;
        var host = document.querySelector('.event-design-banner');
        if (!host) return null;

        var wrap = document.createElement('div');
        wrap.className = 'event-design-bannerImg';
        wrap.setAttribute('data-design-carousel', '');
        wrap.style.gridColumn = '1';
        wrap.style.gridRow = '1';
        wrap.style.display = 'none';
        wrap.style.position = 'relative';
        wrap.style.overflow = 'hidden';
        wrap.style.borderRadius = '16px';

        var carouselEl = document.createElement('div');
        carouselEl.id = 'bannerCarouselDesignLive';
        carouselEl.className = 'carousel slide';

        var inner = document.createElement('div');
        inner.className = 'carousel-inner';
        inner.setAttribute('data-design-carousel-track', '');

        carouselEl.appendChild(inner);
        wrap.appendChild(carouselEl);
        host.appendChild(wrap);

        bannerCarousel = carouselEl;
        return bannerCarousel;
    }

    function setBannerPlaceholderVisible(isVisible) {
        if (!bannerPlaceholderEl) return;
        bannerPlaceholderEl.style.display = isVisible ? 'flex' : 'none';
    }

    function showBannerCover(src) {
        if (!bannerPreview) {
            // If the banner is in carousel mode, fall back to a 1-item carousel preview.
            showBannerCarousel([src]);
            return;
        }
        if (bannerCarousel && bannerCarousel.parentElement) {
            bannerCarousel.parentElement.style.display = 'none';
        }
        setBannerPlaceholderVisible(false);
        bannerPreview.style.display = 'block';
        bannerPreview.src = src;
        bannerPreview.setAttribute('src', src);
    }

    function showBannerCarousel(imageUrls) {
        if (!bannerCarousel) {
            bannerCarousel = ensureLiveBannerCarousel();
        }
        if (!bannerCarousel) return;
        var wrap = bannerCarousel.parentElement; // [data-design-carousel]
        var track = bannerCarousel.querySelector('[data-design-carousel-track]');
        if (!wrap || !track) return;

        if (bannerPreview) bannerPreview.style.display = 'none';
        setBannerPlaceholderVisible(false);
        wrap.style.display = 'block';

        track.innerHTML = '';
        imageUrls.forEach(function (u, idx) {
            var item = document.createElement('div');
            item.className = 'carousel-item' + (idx === 0 ? ' active' : '');
            item.style.position = 'relative';
            var img = document.createElement('img');
            img.src = u;
            img.alt = 'Carousel image';
            img.className = 'd-block w-100';
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
            item.appendChild(img);
            track.appendChild(item);
        });
    }

    // Banner carousel arrows INSIDE the banner image (matches organizer Website page)
    if (bannerCarousel) {
        var items = bannerCarousel.querySelectorAll('.carousel-item');
        var prevBtn = bannerCarousel.querySelector('.carousel-control-prev');
        var nextBtn = bannerCarousel.querySelector('.carousel-control-next');
        var activeIdx = 0;
        for (var i = 0; i < items.length; i++) {
            if (items[i].classList.contains('active')) { activeIdx = i; break; }
        }
        function setActive(idx) {
            if (!items || !items.length) return;
            if (idx < 0) idx = items.length - 1;
            if (idx >= items.length) idx = 0;
            for (var j = 0; j < items.length; j++) items[j].classList.remove('active');
            items[idx].classList.add('active');
            activeIdx = idx;
        }
        if (prevBtn) {
            prevBtn.innerHTML = '<span aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:999px;background:rgba(255,255,255,0.9);color:#111827;font-size:24px;line-height:1;">&lsaquo;</span>';
            prevBtn.addEventListener('click', function (e) { e.preventDefault(); setActive(activeIdx - 1); });
        }
        if (nextBtn) {
            nextBtn.innerHTML = '<span aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:999px;background:rgba(255,255,255,0.9);color:#111827;font-size:24px;line-height:1;">&rsaquo;</span>';
            nextBtn.addEventListener('click', function (e) { e.preventDefault(); setActive(activeIdx + 1); });
        }

        // auto-rotate (pause on hover)
        var timer = null;
        function start() {
            if (timer || !items || items.length < 2) return;
            timer = window.setInterval(function () { setActive(activeIdx + 1); }, 4000);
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

    // Gallery upload (AJAX)
    var galleryInput = document.getElementById('galleryInput');
    var galleryGrid = document.querySelector('[data-gallery-grid]');
    var galleryUploadBtn = document.querySelector('[data-upload-gallery]');
    var galleryLoading = document.querySelector('[data-gallery-loading]');
    var galleryFilesLabel = document.querySelector('[data-gallery-files]');
    var galleryShapeSel = document.querySelector('[data-media-shape]');
    var galleryMetaUrlTemplate = @json($galleryMetaUrlTemplate);

    // Image shape UI (sidebar options -> hidden select value)
    (function bindImageShapeOptions() {
        var sel = galleryShapeSel;
        if (!sel) return;
        var opts = Array.prototype.slice.call(document.querySelectorAll('[data-shape-option][data-shape-value]'));
        if (!opts.length) return;

        function setActive(val) {
            var v = val || 'any';
            opts.forEach(function (el) {
                var isOn = (el.getAttribute('data-shape-value') === v);
                el.classList.toggle('is-active', isOn);
                el.setAttribute('aria-checked', isOn ? 'true' : 'false');
                el.setAttribute('role', 'radio');
                el.tabIndex = isOn ? 0 : -1;
            });
        }

        setActive(sel.value || 'square');

        opts.forEach(function (el) {
            el.addEventListener('click', function () {
                var v = el.getAttribute('data-shape-value') || 'any';
                sel.value = v;
                try { sel.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
                setActive(v);

                // Persist immediately so the public event page matches this choice.
                try {
                    if (!saveDesignUrl) return;
                    fetch(saveDesignUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            Accept: 'application/json'
                        },
                        body: JSON.stringify({ media_shape: v })
                    })
                        .then(function (r) { return r.json().catch(function () { return null; }); })
                        .then(function (data) {
                            if (data && data.success) {
                                window.showToast('Image shape saved', 'success');
                            }
                        })
                        .catch(function () {});
                } catch (e) {}
            });
            el.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                e.preventDefault();
                el.click();
            });
        });
    })();

    // Thumbnail upload (AJAX)
    var thumbInput = document.getElementById('thumbnailInput');
    var thumbSaveBtn = document.querySelector('[data-save-thumbnail]');
    var thumbLoading = document.querySelector('[data-thumbnail-loading]');
    var thumbPreview = document.getElementById('thumbnailPreview');
    var thumbPlaceholder = document.getElementById('thumbnailPlaceholder');
    if (thumbInput && thumbSaveBtn) {
        // Local preview immediately on select (do not wait for server).
        thumbInput.addEventListener('change', function () {
            var f = thumbInput.files && thumbInput.files[0];
            if (!f) return;
            try {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var src = e && e.target && e.target.result ? String(e.target.result) : '';
                    if (!src) return;
                    if (thumbPreview) {
                        thumbPreview.src = src;
                        thumbPreview.classList.remove('hidden');
                        thumbPreview.style.display = '';
                        thumbPreview.onerror = null;
                    }
                    if (thumbPlaceholder) thumbPlaceholder.style.display = 'none';
                };
                reader.readAsDataURL(f);
            } catch (e) {
                // Ignore
            }
        });

        thumbSaveBtn.addEventListener('click', function () {
            var file = thumbInput.files && thumbInput.files[0];
            if (!file) {
                window.showToast('Please choose a thumbnail image', 'error');
                return;
            }
            var fd = new FormData();
            fd.append('thumbnail_image', file);
            if (thumbLoading) thumbLoading.classList.remove('hidden');
            thumbSaveBtn.disabled = true;
            thumbSaveBtn.setAttribute('aria-busy', 'true');
            fetch(@json(route('organizer.events.saveThumbnail', $event)), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' },
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (thumbLoading) thumbLoading.classList.add('hidden');
                thumbSaveBtn.disabled = false;
                thumbSaveBtn.removeAttribute('aria-busy');
                if (data && data.success && data.thumbnail_image_url) {
                    // Swap to persisted URL only after it loads; otherwise keep local preview.
                    if (thumbPreview) {
                        var url = String(data.thumbnail_image_url || '');
                        var sep = url.indexOf('?') === -1 ? '?' : '&';
                        var finalUrl = url + sep + 'v=' + Date.now();
                        var preload = new Image();
                        preload.onload = function () {
                            thumbPreview.src = finalUrl;
                            thumbPreview.classList.remove('hidden');
                            thumbPreview.style.display = '';
                            thumbPreview.onerror = null;
                        };
                        preload.onerror = function () {
                            // Keep current preview
                        };
                        preload.src = finalUrl;
                    }
                    if (thumbPlaceholder) thumbPlaceholder.style.display = 'none';
                    window.showToast('Thumbnail saved', 'success');
                } else {
                    window.showToast('Could not save thumbnail', 'error');
                }
            })
            .catch(function () {
                if (thumbLoading) thumbLoading.classList.add('hidden');
                thumbSaveBtn.disabled = false;
                thumbSaveBtn.removeAttribute('aria-busy');
                window.showToast('Could not save thumbnail', 'error');
            });
        });
    }
    function galleryItemHtml(item) {
        return (
            '<div class="relative group" data-gallery-item="' + item.id + '">' +
                '<div class="aspect-square w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-50">' +
                    '<img src="' + item.image_url + '" alt="Gallery image" class="h-full w-full object-cover" onerror="this.onerror=null;this.style.display=\'none\';" />' +
                '</div>' +
                '<div class="mt-2 space-y-2">' +
                    '<input type="text" class="input w-full text-xs" placeholder="Title (optional)" value="" data-gallery-title="' + item.id + '">' +
                    '<input type="text" class="input w-full text-xs" placeholder="Short description (optional)" value="" data-gallery-desc="' + item.id + '">' +
                    '<div class="flex justify-end">' +
                        '<button type="button" class="reg-btn reg-btn-ghost text-xs" data-save-gallery-meta="' + item.id + '" data-save-url="' + String(galleryMetaUrlTemplate || '').replace("__ID__", String(item.id)) + '">Save</button>' +
                    '</div>' +
                '</div>' +
                '<button type="button" class="reg-btn reg-btn-ghost absolute top-2 right-2 !p-0 w-8 h-8 rounded-full hidden group-hover:inline-flex items-center justify-center" aria-label="Delete image" data-delete-gallery="' + item.id + '">&times;</button>' +
            '</div>'
        );
    }
    function bindGalleryDeletes() {
        if (!galleryGrid) return;
        galleryGrid.querySelectorAll('[data-delete-gallery]').forEach(function (btn) {
            if (btn.dataset.bound === '1') return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', function () {
                var gid = btn.getAttribute('data-delete-gallery');
                fetch(@json($galleryDeleteUrlTemplate).replace('__ID__', gid), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        Accept: 'application/json'
                    }
                })
                .then(function (r) {
                    return r.text().then(function (text) {
                        return parseFetchResult(r, text);
                    });
                })
                .then(function (result) {
                    if (result.ok && result.data && result.data.success) {
                        var node = galleryGrid.querySelector('[data-gallery-item="' + gid + '"]');
                        if (node) node.remove();
                        setDesignTabIndicator('gallery', 'ok');
                    } else {
                        setDesignTabIndicator('gallery', 'error');
                        window.showToast('Could not remove image', 'error');
                    }
                })
                .catch(function () {
                    setDesignTabIndicator('gallery', 'error');
                    window.showToast('Could not remove image', 'error');
                });
            });
        });
    }
    bindGalleryDeletes();
    if (galleryInput) {
        galleryInput.addEventListener('change', function () {
            if (!galleryFilesLabel) return;
            var files = galleryInput.files ? Array.prototype.slice.call(galleryInput.files) : [];
            if (!files.length) { galleryFilesLabel.textContent = 'no files selected'; return; }
            if (files.length === 1) { galleryFilesLabel.textContent = files[0].name; return; }
            galleryFilesLabel.textContent = files.length + ' files selected';
        });
    }
    if (galleryUploadBtn) {
        galleryUploadBtn.addEventListener('click', function () {
            if (!galleryInput || !galleryInput.files || !galleryInput.files.length) return;
            var fd = new FormData();
            Array.prototype.slice.call(galleryInput.files).forEach(function (f, idx) {
                fd.append('images[' + idx + ']', f);
            });
            if (galleryShapeSel && galleryShapeSel.value) {
                fd.append('shape', galleryShapeSel.value);
            }
            if (galleryLoading) galleryLoading.classList.remove('hidden');
            galleryUploadBtn.disabled = true;
            galleryUploadBtn.setAttribute('aria-busy', 'true');
            fetch(@json(route('organizer.events.uploadGallery', $event)), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    Accept: 'application/json'
                },
                body: fd
            })
            .then(function (r) {
                return r.text().then(function (text) {
                    return parseFetchResult(r, text);
                });
            })
            .then(function (result) {
                if (galleryLoading) galleryLoading.classList.add('hidden');
                galleryUploadBtn.disabled = false;
                galleryUploadBtn.removeAttribute('aria-busy');
                if (result.ok && result.data && result.data.success && Array.isArray(result.data.items) && galleryGrid) {
                    // Replace existing gallery items with the newly uploaded set.
                    galleryGrid.innerHTML = '';
                    result.data.items.forEach(function (it) {
                        galleryGrid.insertAdjacentHTML('beforeend', galleryItemHtml(it));
                    });
                    bindGalleryDeletes();
                    galleryInput.value = '';
                    if (galleryFilesLabel) galleryFilesLabel.textContent = 'no files selected';
                    setDesignTabIndicator('gallery', 'ok');
                    window.showToast('Gallery updated successfully', 'success');
                } else {
                    setDesignTabIndicator('gallery', 'error');
                    var msg = 'Gallery upload failed';
                    if (result.data) {
                        if (result.data.message) msg = result.data.message;
                        else if (result.data.errors) {
                            var firstKey = Object.keys(result.data.errors)[0];
                            var arr = firstKey ? result.data.errors[firstKey] : null;
                            if (arr && arr[0]) msg = arr[0];
                        }
                    }
                    window.showToast(msg, 'error');
                }
            })
            .catch(function () {
                if (galleryLoading) galleryLoading.classList.add('hidden');
                galleryUploadBtn.disabled = false;
                galleryUploadBtn.removeAttribute('aria-busy');
                setDesignTabIndicator('gallery', 'error');
                window.showToast('Gallery upload failed', 'error');
            });
        });
    }

    // Carousel save (AJAX) - multi images
    var carouselImagesInput = document.getElementById('carouselImagesInput');
    var carouselFilesLabel = document.querySelector('[data-carousel-files]');
    var carouselSaveBtn = document.querySelector('[data-save-carousel-multi]');
    var carouselLoading = document.querySelector('[data-carousel-loading]');
    var carouselItemsWrap = document.querySelector('[data-carousel-items]');
    var carouselShapeSel = document.querySelector('[data-media-shape]');
    var carouselMetaUrlTemplate = @json($carouselMetaUrlTemplate);
    var carouselExistingGrid = document.querySelector('[data-carousel-existing-grid]');
    function setCarouselFileLabel() {
        if (!carouselImagesInput || !carouselFilesLabel) return;
        var files = carouselImagesInput.files ? Array.prototype.slice.call(carouselImagesInput.files) : [];
        if (!files.length) {
            carouselFilesLabel.textContent = 'no files selected';
            setDesignTabIndicator('carousel', 'ok');
            return;
        }
        if (files.length === 1) {
            carouselFilesLabel.textContent = files[0].name;
        } else {
            carouselFilesLabel.textContent = files.length + ' files selected';
        }
        setDesignTabIndicator('carousel', 'ok');

        // Live preview in the top banner (no refresh)
        try {
            if (files.length === 1) {
                showBannerCover(URL.createObjectURL(files[0]));
            } else if (files.length > 1) {
                showBannerCarousel(files.map(function (f) { return URL.createObjectURL(f); }));
            }
        } catch (e) {
            // Ignore preview errors
        }
    }
    if (carouselImagesInput) {
        carouselImagesInput.addEventListener('change', setCarouselFileLabel);
    }

    function renderCarouselItems(items) {
        if (!carouselItemsWrap) return;
        carouselItemsWrap.innerHTML = '';
        items.forEach(function (it) {
            var escAttr = function (v) {
                var s = v === null || v === undefined ? '' : String(v);
                return s
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/"/g, '&quot;');
            };
            var html =
                '<div class=\"relative group rounded-xl border border-slate-200 bg-white overflow-hidden\">' +
                    '<div class=\"aspect-square w-full overflow-hidden bg-slate-50\">' +
                        '<img src=\"' + it.image_url + '\" alt=\"Carousel image\" class=\"h-full w-full object-cover\" onerror=\"this.onerror=null;this.style.display=&apos;none&apos;;\" />' +
                    '</div>' +
                    '<div class=\"p-3 space-y-2\">' +
                        '<input type=\"text\" class=\"input w-full text-xs\" placeholder=\"Title (optional)\" value=\"' + escAttr(it.title) + '\" data-carousel-title=\"' + it.id + '\">' +
                        '<input type=\"text\" class=\"input w-full text-xs\" placeholder=\"Short description (optional)\" value=\"' + escAttr(it.description) + '\" data-carousel-desc=\"' + it.id + '\">' +
                        '<div class=\"flex justify-end\">' +
                            '<button type=\"button\" class=\"reg-btn reg-btn-ghost text-xs\" data-save-carousel-meta=\"' + it.id + '\" data-save-url=\"' + String(carouselMetaUrlTemplate || "").replace("__ID__", String(it.id)) + '\">Save</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            carouselItemsWrap.insertAdjacentHTML('beforeend', html);
        });
    }

    if (carouselSaveBtn) {
        carouselSaveBtn.addEventListener('click', function () {
            var fd = new FormData();
            if (!carouselImagesInput || !carouselImagesInput.files || !carouselImagesInput.files.length) return;
            /* Payload matches saveCarousel only: items[n][image|title|description] */
            Array.prototype.slice.call(carouselImagesInput.files).forEach(function (f, idx) {
                fd.append('items[' + idx + '][image]', f);
                fd.append('items[' + idx + '][title]', '');
                fd.append('items[' + idx + '][description]', '');
            });
            if (carouselShapeSel && carouselShapeSel.value) {
                fd.append('shape', carouselShapeSel.value);
            }
            if (carouselLoading) carouselLoading.classList.remove('hidden');
            carouselSaveBtn.disabled = true;
            carouselSaveBtn.setAttribute('aria-busy', 'true');
            fetch(@json(route('organizer.events.saveCarousel', $event)), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    Accept: 'application/json'
                },
                body: fd
            })
            .then(function (r) {
                return r.text().then(function (text) {
                    return parseFetchResult(r, text);
                });
            })
            .then(function (result) {
                if (carouselLoading) carouselLoading.classList.add('hidden');
                carouselSaveBtn.disabled = false;
                carouselSaveBtn.removeAttribute('aria-busy');
                if (result.ok && result.data && result.data.success && Array.isArray(result.data.items)) {
                    // Remove server-rendered existing grid so only the latest upload is shown.
                    if (carouselExistingGrid) {
                        try { carouselExistingGrid.remove(); } catch (e) {}
                        carouselExistingGrid = null;
                    }
                    renderCarouselItems(result.data.items);
                    // Update top banner immediately using persisted URLs.
                    try {
                        if (result.data.items.length === 1 && result.data.items[0] && result.data.items[0].image_url) {
                            showBannerCover(String(result.data.items[0].image_url));
                        } else if (result.data.items.length > 1) {
                            showBannerCarousel(result.data.items.map(function (it) { return String(it.image_url); }));
                        }
                    } catch (e) {}
                    setDesignTabIndicator('carousel', 'ok');
                    window.showToast('Carousel updated successfully', 'success');
                    hasCarouselData = true;
                    hasCoverData = false;
                    if (carouselImagesInput) carouselImagesInput.value = '';
                    if (carouselFilesLabel) carouselFilesLabel.textContent = 'no files selected';
                } else {
                    setDesignTabIndicator('carousel', 'error');
                    var msg = 'Carousel upload failed';
                    if (result.data) {
                        if (result.data.message) msg = result.data.message;
                        else if (result.data.errors) {
                            var fk = Object.keys(result.data.errors)[0];
                            var a = fk ? result.data.errors[fk] : null;
                            if (a && a[0]) msg = a[0];
                        }
                    }
                    window.showToast(msg, 'error');
                }
            })
            .catch(function () {
                if (carouselLoading) carouselLoading.classList.add('hidden');
                carouselSaveBtn.disabled = false;
                carouselSaveBtn.removeAttribute('aria-busy');
                setDesignTabIndicator('carousel', 'error');
                window.showToast('Carousel upload failed', 'error');
            });
        });
    }

    // Save description via AJAX - body is ONLY { description } (matches saveDescription)
    var descForm = document.querySelector('[data-description-form]');
    var saveBtn = document.querySelector('[data-save-description]');
    if (descForm && saveBtn) {
        descForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var value = '';
            try {
                if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances['event-description']) {
                    value = CKEDITOR.instances['event-description'].getData();
                } else {
                    var ta = document.getElementById('event-description');
                    value = ta ? ta.value : '';
                }
            } catch (err) {
                var ta2 = document.getElementById('event-description');
                value = ta2 ? ta2.value : '';
            }

            var payload = { description: value };
            saveBtn.disabled = true;
            saveBtn.setAttribute('aria-busy', 'true');
            fetch(@json(route('organizer.events.saveDescription', $event)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            })
            .then(function (r) {
                return r.text().then(function (text) {
                    return parseFetchResult(r, text);
                });
            })
            .then(function (result) {
                saveBtn.disabled = false;
                saveBtn.removeAttribute('aria-busy');
                if (result.ok && result.data && result.data.success) {
                    setDesignTabIndicator('about', 'ok');
                    window.showToast('Description saved successfully', 'success');
                } else {
                    setDesignTabIndicator('about', 'error');
                    window.showToast('Failed to save description', 'error');
                }
            })
            .catch(function () {
                saveBtn.disabled = false;
                saveBtn.removeAttribute('aria-busy');
                setDesignTabIndicator('about', 'error');
                window.showToast('Failed to save description', 'error');
            });
        });
    }

    // Save Website section content (Agenda/Sponsors/Speakers/Exhibitors/Donate/Venue Map)
    var sectionForms = Array.prototype.slice.call(document.querySelectorAll('[data-section-form][data-section-key][data-save-url]'));
    sectionForms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var key = (form.getAttribute('data-section-key') || '').trim();
            var url = form.getAttribute('data-save-url');
            var input = form.querySelector('[data-section-input]');
            var status = form.querySelector('[data-section-status]');
            var btn = form.querySelector('button[type="submit"]');
            var content = input ? input.value : '';
            try {
                if (input && input.id && window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances[input.id]) {
                    content = CKEDITOR.instances[input.id].getData();
                }
            } catch (errCk) {}

            if (!key || !url) return;

            if (status) { status.textContent = 'Saving…'; status.style.color = '#64748b'; }
            if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    sections: [{ key: key, content: content }]
                })
            })
            .then(function (r) {
                return r.text().then(function (text) {
                    return parseFetchResult(r, text);
                });
            })
            .then(function (result) {
                if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
                if (result.ok && result.data && result.data.success) {
                    if (status) { status.textContent = 'Saved'; status.style.color = '#16a34a'; }
                    window.showToast('Saved', 'success');
                } else {
                    if (status) { status.textContent = 'Could not save'; status.style.color = '#b91c1c'; }
                    window.showToast('Could not save', 'error');
                }
                try { window.setTimeout(function () { if (status) { status.textContent = ''; status.style.color = '#64748b'; } }, 2500); } catch (err) {}
            })
            .catch(function () {
                if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
                if (status) { status.textContent = 'Could not save'; status.style.color = '#b91c1c'; }
                window.showToast('Could not save', 'error');
                try { window.setTimeout(function () { if (status) { status.textContent = ''; status.style.color = '#64748b'; } }, 2500); } catch (err2) {}
            });
        });
    });

    // Tagline (matches public event page)
    var taglineBtn = document.querySelector('[data-save-tagline]');
    var taglineLoading = document.querySelector('[data-tagline-loading]');
    if (taglineBtn) {
        taglineBtn.addEventListener('click', function () {
            var inp = document.getElementById('tagline_input');
            var val = inp ? inp.value : '';
            taglineBtn.disabled = true;
            if (taglineLoading) taglineLoading.classList.remove('hidden');
            fetch(@json(route('organizer.events.saveTagline', $event)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ tagline: val ? val : null })
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                taglineBtn.disabled = false;
                if (taglineLoading) taglineLoading.classList.add('hidden');
                if (data && data.success) {
                    window.showToast('Tagline saved', 'success');
                } else {
                    window.showToast('Could not save tagline', 'error');
                }
            })
            .catch(function () {
                taglineBtn.disabled = false;
                if (taglineLoading) taglineLoading.classList.add('hidden');
                window.showToast('Could not save tagline', 'error');
            });
        });
    }

    // Design color picker (apply instantly + persist via AJAX)
    var designRoot = document.querySelector('.event-design-page');
    var primaryPicker = document.getElementById('primaryColorPicker');
    var pageBgPicker = document.getElementById('pageBgColorPicker');
    var eventNamePicker = document.getElementById('eventNameColorPicker');
    var tabsTextPicker = document.getElementById('tabsTextColorPicker');
    var selectedTabTextPicker = document.getElementById('selectedTabTextColorPicker');

    if (designRoot) {
        var saveTimeout = null;
        var lastPayloadJson = '';

        var syncHex = function (key, value) {
            var el = document.querySelector('[data-color-hex="' + key + '"]');
            if (el) el.value = value;
        };

        var applyVars = function () {
            if (primaryPicker) {
                designRoot.style.setProperty('--event-primary-color', primaryPicker.value);
                syncHex('primary_color', primaryPicker.value);
            }
            if (pageBgPicker) { designRoot.style.setProperty('--event-page-bg', pageBgPicker.value); syncHex('page_background_color', pageBgPicker.value); }
            if (eventNamePicker) { designRoot.style.setProperty('--event-name-color', eventNamePicker.value); syncHex('event_name_color', eventNamePicker.value); }
            if (tabsTextPicker) {
                designRoot.style.setProperty('--event-tabs-text', tabsTextPicker.value);
                syncHex('tabs_text_color', tabsTextPicker.value);
            }
            if (selectedTabTextPicker) {
                designRoot.style.setProperty('--event-tabs-selected', selectedTabTextPicker.value);
                syncHex('selected_tab_text_color', selectedTabTextPicker.value);
            }
        };

        var scheduleSave = function () {
            if (saveTimeout) clearTimeout(saveTimeout);
            saveTimeout = setTimeout(function () {
                var payload = {
                    primary_color: primaryPicker ? primaryPicker.value : null,
                    page_background_color: pageBgPicker ? pageBgPicker.value : null,
                    event_name_color: eventNamePicker ? eventNamePicker.value : null,
                    tabs_text_color: tabsTextPicker ? tabsTextPicker.value : null,
                    selected_tab_text_color: selectedTabTextPicker ? selectedTabTextPicker.value : null
                };

                var json = JSON.stringify(payload);
                if (json === lastPayloadJson) return;
                lastPayloadJson = json;

                fetch(saveDesignUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: json
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.success) {
                        window.showToast('Failed to save design', 'error');
                    }
                })
                .catch(function () {
                    window.showToast('Failed to save design', 'error');
                });
            }, 250);
        };

        applyVars();

        [primaryPicker, pageBgPicker, eventNamePicker, tabsTextPicker, selectedTabTextPicker].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', function () {
                applyVars();
                scheduleSave();
            });
        });
    }

    // Colors card collapse (UI-only)
    var colorsToggle = document.querySelector('[data-colors-toggle]');
    var colorsBody = document.querySelector('[data-colors-body]');
    if (colorsToggle && colorsBody) {
        colorsToggle.addEventListener('click', function () {
            var expanded = colorsToggle.getAttribute('aria-expanded') === 'true';
            colorsToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            colorsBody.classList.toggle('is-collapsed', expanded);
        });
    }

    // Social links (modal edit + save)
    var shareRoot = document.querySelector('[data-public-event-url]');
    var shareBase = shareRoot && shareRoot.getAttribute('data-public-event-url');
    if (shareRoot && shareBase) {
        var saveSocialLinkUrl = @json(route('organizer.events.saveSocialLink', $event));

        function ensureSocialModal() {
            var existing = document.getElementById('socialLinkModalDesign');
            if (existing) return existing;

            var modal = document.createElement('div');
            modal.id = 'socialLinkModalDesign';
            modal.style.position = 'fixed';
            modal.style.inset = '0';
            modal.style.background = 'rgba(0,0,0,0.55)';
            modal.style.display = 'none';
            modal.style.alignItems = 'center';
            modal.style.justifyContent = 'center';
            modal.style.zIndex = '9999';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');

            modal.innerHTML =
                '<div style="width:min(520px,calc(100vw - 32px));background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,0.25);overflow:hidden;">' +
                    '<div style="padding:16px 18px;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;gap:12px;">' +
                        '<div style="font-weight:800;color:#111827;">Social media URL</div>' +
                        '<button type="button" data-social-close class="reg-btn reg-btn-ghost" style="padding:6px 10px;">Close</button>' +
                    '</div>' +
                    '<div style="padding:16px 18px;">' +
                        '<div class="text-sm text-slate-700 mb-2" data-social-platform-label></div>' +
                        '<input type="url" class="input w-full" placeholder="https://..." data-social-url-input />' +
                        '<div class="mt-3 flex items-center justify-end gap-3">' +
                            '<div class="text-sm text-slate-600 hidden" data-social-saving>Saving...</div>' +
                            '<button type="button" class="reg-btn reg-btn-primary" data-social-save>Save</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            document.body.appendChild(modal);

            function close() {
                modal.style.display = 'none';
                modal.dataset.platform = '';
            }

            modal.addEventListener('click', function (e) {
                if (e.target === modal) close();
            });
            var closeBtn = modal.querySelector('[data-social-close]');
            if (closeBtn) closeBtn.addEventListener('click', close);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.style.display !== 'none') close();
            });

            var saveBtn = modal.querySelector('[data-social-save]');
            if (saveBtn) {
                saveBtn.addEventListener('click', function () {
                    var platform = modal.dataset.platform || '';
                    if (!platform) return;
                    var input = modal.querySelector('[data-social-url-input]');
                    var saving = modal.querySelector('[data-social-saving]');
                    var url = input && input.value ? String(input.value).trim() : '';

                    if (saving) saving.classList.remove('hidden');
                    saveBtn.disabled = true;
                    saveBtn.setAttribute('aria-busy', 'true');

                    fetch(saveSocialLinkUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ platform: platform, url: url })
                    })
                    .then(function (r) {
                        return r.json().catch(function () { return null; }).then(function (data) { return { ok: r.ok, data: data }; });
                    })
                    .then(function (res) {
                        if (saving) saving.classList.add('hidden');
                        saveBtn.disabled = false;
                        saveBtn.removeAttribute('aria-busy');
                        if (res.ok && res.data && res.data.success) {
                            var activeBtn = shareRoot.querySelector('[data-social-platform="' + platform + '"]');
                            if (activeBtn) activeBtn.setAttribute('data-social-url', res.data.url || '');
                            window.showToast('Social link saved', 'success');
                            close();
                        } else {
                            window.showToast('Could not save social link', 'error');
                        }
                    })
                    .catch(function () {
                        if (saving) saving.classList.add('hidden');
                        saveBtn.disabled = false;
                        saveBtn.removeAttribute('aria-busy');
                        window.showToast('Could not save social link', 'error');
                    });
                });
            }

            return modal;
        }

        function openSocialModal(platform, currentUrl) {
            var modal = ensureSocialModal();
            if (!modal) return;
            modal.dataset.platform = platform;
            var label = modal.querySelector('[data-social-platform-label]');
            if (label) label.textContent = 'Platform: ' + platform;
            var input = modal.querySelector('[data-social-url-input]');
            if (input) input.value = currentUrl || '';
            modal.style.display = 'flex';
            try { if (input) input.focus(); } catch (e) {}
        }

        shareRoot.addEventListener('click', function (e) {
            var btn = e.target.closest('.event-design-shareBtn');
            if (!btn) return;
            e.preventDefault();
            var platform = btn.getAttribute('data-social-platform') || '';
            if (!platform) return;
            var currentUrl = btn.getAttribute('data-social-url') || '';
            openSocialModal(platform, currentUrl);
        });
    }

    // Save per-image meta (Gallery + Carousel)
    function postJson(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                Accept: 'application/json'
            },
            body: JSON.stringify(body || {})
        }).then(function (r) {
            return r.text().then(function (text) {
                var data = null;
                try { data = text ? JSON.parse(text) : null; } catch (e) { data = null; }
                return { ok: r.ok, data: data };
            });
        });
    }

    // Website tab visibility (PRD): persist EventWebsite.visible_tabs.
    var saveTabsBtn = document.querySelector('[data-save-visible-tabs]');
    var saveTabsLoading = document.querySelector('[data-tabs-saving]');
    if (saveTabsBtn) {
        saveTabsBtn.addEventListener('click', function () {
            if (!saveVisibleTabsUrl) return;
            var root = document.querySelector('[data-visible-tabs]');
            if (!root) return;
            var checked = Array.prototype.slice.call(root.querySelectorAll('input[type="checkbox"]'))
                .filter(function (c) { return c && c.checked; })
                .map(function (c) { return c.value; })
                .filter(Boolean);
            if (checked.length < 1) {
                window.showToast && window.showToast('Select at least one tab.', 'error');
                return;
            }
            saveTabsBtn.disabled = true;
            if (saveTabsLoading) saveTabsLoading.classList.remove('hidden');
            postJson(saveVisibleTabsUrl, { visible_tabs: checked })
                .then(function (result) {
                    if (!result.ok || !result.data || !result.data.success) {
                        var msg = (result.data && result.data.message) ? result.data.message : 'Could not save tabs.';
                        window.showToast && window.showToast(msg, 'error');
                        return;
                    }
                    window.showToast && window.showToast('Tabs saved.', 'success');
                    // Reload so the sidebar reflects saved selections after refresh too.
                    try { window.setTimeout(function () { window.location.reload(); }, 250); } catch (e) {}
                })
                .catch(function () {
                    window.showToast && window.showToast('Network error. Please try again.', 'error');
                })
                .finally(function () {
                    saveTabsBtn.disabled = false;
                    if (saveTabsLoading) saveTabsLoading.classList.add('hidden');
                });
        });
    }

    // Save-all convenience button (reuses the existing endpoints; does not change current flows)
    var saveAllBtn = document.querySelector('[data-save-all]');
    var saveAllLoading = document.querySelector('[data-save-all-loading]');
    if (saveAllBtn) {
        function getDescriptionValue() {
            var value = '';
            try {
                if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances['event-description']) {
                    value = CKEDITOR.instances['event-description'].getData();
                } else {
                    var ta = document.getElementById('event-description');
                    value = ta ? ta.value : '';
                }
            } catch (err) {
                var ta2 = document.getElementById('event-description');
                value = ta2 ? ta2.value : '';
            }
            return value || '';
        }

        function saveColorsNow() {
            if (!saveDesignUrl) return Promise.resolve({ ok: true });
            var payload = {
                primary_color: primaryPicker ? primaryPicker.value : null,
                page_background_color: pageBgPicker ? pageBgPicker.value : null,
                event_name_color: eventNamePicker ? eventNamePicker.value : null,
                tabs_text_color: tabsTextPicker ? tabsTextPicker.value : null,
                selected_tab_text_color: selectedTabTextPicker ? selectedTabTextPicker.value : null
            };
            return fetch(saveDesignUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    Accept: 'application/json'
                },
                body: JSON.stringify(payload)
            }).then(function (r) { return r.json().catch(function () { return null; }).then(function (data) { return { ok: r.ok && data && data.success, data: data }; }); })
              .catch(function () { return { ok: false }; });
        }

        function saveTaglineNow() {
            var inp = document.getElementById('tagline_input');
            if (!inp) return Promise.resolve({ ok: true });
            return fetch(@json(route('organizer.events.saveTagline', $event)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ tagline: (inp.value ? inp.value : null) })
            }).then(function (r) { return r.json().catch(function () { return null; }).then(function (data) { return { ok: r.ok && data && data.success, data: data }; }); })
              .catch(function () { return { ok: false }; });
        }

        function saveCoverTextNow() {
            var coverTitleEl = document.getElementById('cover_title_input');
            var coverDescEl = document.getElementById('cover_description_input');
            if (!coverTitleEl && !coverDescEl) return Promise.resolve({ ok: true });
            var fd = new FormData();
            fd.append('cover_title', coverTitleEl ? coverTitleEl.value : '');
            fd.append('cover_description', coverDescEl ? coverDescEl.value : '');
            return fetch(@json(route('organizer.events.saveCover', $event)), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            }).then(function (r) { return r.json().catch(function () { return null; }).then(function (data) { return { ok: r.ok && data && data.success, data: data }; }); })
              .catch(function () { return { ok: false }; });
        }

        function saveDescriptionNow() {
            var ta = document.getElementById('event-description');
            if (!ta) return Promise.resolve({ ok: true });
            var payload = { description: getDescriptionValue() };
            return fetch(@json(route('organizer.events.saveDescription', $event)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            }).then(function (r) {
                return r.text().then(function (text) {
                    return parseFetchResult(r, text);
                }).then(function (result) {
                    return { ok: !!(result && result.ok && result.data && result.data.success), data: result.data };
                });
            }).catch(function () { return { ok: false }; });
        }

        saveAllBtn.addEventListener('click', function () {
            saveAllBtn.disabled = true;
            saveAllBtn.setAttribute('aria-busy', 'true');
            if (saveAllLoading) saveAllLoading.classList.remove('hidden');

            // Ensure any pending debounced color save isn't left behind
            try { if (typeof saveTimeout !== 'undefined' && saveTimeout) { clearTimeout(saveTimeout); saveTimeout = null; } } catch (e) {}

            Promise.resolve()
                .then(saveColorsNow)
                .then(function (res) {
                    if (!res || !res.ok) throw new Error('colors');
                    return saveTaglineNow();
                })
                .then(function (res) {
                    if (!res || !res.ok) throw new Error('tagline');
                    return saveCoverTextNow();
                })
                .then(function (res) {
                    if (!res || !res.ok) throw new Error('cover');
                    return saveDescriptionNow();
                })
                .then(function (res) {
                    if (!res || !res.ok) throw new Error('description');
                    window.showToast('All changes saved', 'success');
                })
                .catch(function () {
                    window.showToast('Some changes could not be saved. Please review and try again.', 'error');
                })
                .finally(function () {
                    saveAllBtn.disabled = false;
                    saveAllBtn.removeAttribute('aria-busy');
                    if (saveAllLoading) saveAllLoading.classList.add('hidden');
                });
        });
    }

    // Delegated handler so it works for newly uploaded items too (ASCII-only block).
    document.addEventListener("click", function (e) {
        var target = e && e.target ? e.target : null;
        if (!target || !target.closest) return;

        var gBtn = target.closest("[data-save-gallery-meta]");
        if (gBtn) {
            var gid = gBtn.getAttribute("data-save-gallery-meta");
            var gurl = gBtn.getAttribute("data-save-url");
            if (!gid || !gurl) return;

            var gTitleEl = document.querySelector("[data-gallery-title=\"" + gid + "\"]");
            var gDescEl = document.querySelector("[data-gallery-desc=\"" + gid + "\"]");
            postJson(gurl, {
                title: gTitleEl ? gTitleEl.value : null,
                description: gDescEl ? gDescEl.value : null
            }).then(function (res) {
                if (res && res.ok && res.data && res.data.success) {
                    window.showToast("Saved", "success");
                } else {
                    window.showToast("Could not save", "error");
                }
            }).catch(function () {
                window.showToast("Could not save", "error");
            });
            return;
        }

        var cBtn = target.closest("[data-save-carousel-meta]");
        if (cBtn) {
            var cid = cBtn.getAttribute("data-save-carousel-meta");
            var curl = cBtn.getAttribute("data-save-url");
            if (!cid || !curl) return;

            var cTitleEl = document.querySelector("[data-carousel-title=\"" + cid + "\"]");
            var cDescEl = document.querySelector("[data-carousel-desc=\"" + cid + "\"]");
            postJson(curl, {
                title: cTitleEl ? cTitleEl.value : null,
                description: cDescEl ? cDescEl.value : null
            }).then(function (res) {
                if (res && res.ok && res.data && res.data.success) {
                    window.showToast("Saved", "success");
                } else {
                    window.showToast("Could not save", "error");
                }
            }).catch(function () {
                window.showToast("Could not save", "error");
            });
        }
    });
});
</script>
@endsection

