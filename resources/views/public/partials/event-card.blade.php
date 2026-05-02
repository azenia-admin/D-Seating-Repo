@php
    use Illuminate\Support\Facades\Storage;
    $tz = $event->timezone ?: 'UTC';
    $starts = $event->starts_at?->timezone($tz);

    $primaryColor = $event->primary_color ?: ($event->website?->primary_color ?: null);
    $nameColor = $event->event_name_color ?: ($primaryColor ?: null);
    $titleColor = $nameColor ?: '#111827';

    $designType = $event->design_type ?: null;

    // Card image policy: show ONLY the event thumbnail (fallback to existing sources for older events).
    $cover = $event->thumbnail_image
        ?: ($event->banner_image ?: ($event->website?->card_image_path ?: ($event->website?->hero_image_path ?: null)));
    $coverUrl = null;
    if (is_string($cover) && trim($cover) !== '') {
        $cover = trim($cover);
        if (str_starts_with($cover, 'http')) {
            $coverUrl = $cover;
        } else {
            $cover = ltrim($cover, '/');
            if (str_starts_with($cover, 'storage/')) {
                $cover = substr($cover, strlen('storage/'));
            }
            $coverUrl = asset('storage/' . $cover);
        }
    }
@endphp
<article class="group flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition-all duration-200 hover:border-teal-300 hover:shadow-md" style="border-radius: var(--event-radius, 20px);">
    @php
        $publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
        $useSubdomain = is_string($publicBaseDomain) && trim($publicBaseDomain) !== '';
        $eventShowUrl = $useSubdomain
            ? route('public.event.show.subdomain', ['slug' => $event->slug])
            : route('public.event.show', ['slug' => $event->slug]);
        $seatMapUrl = $useSubdomain
            ? route('public.event.seat-map.subdomain', ['slug' => $event->slug])
            : route('public.event.seat-map', ['slug' => $event->slug]);
    @endphp
    <a href="{{ $eventShowUrl }}" class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-teal-50 via-white to-slate-100" style="border-radius: var(--event-radius, 20px);">
        @if ($coverUrl)
            <img src="{{ $coverUrl }}" alt="" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]" loading="lazy" style="border-radius: var(--event-radius, 20px);" />
        @else
            <div class="flex h-full w-full items-center justify-center text-teal-500/35" aria-hidden="true">
                <svg class="h-14 w-14 sm:h-16 sm:w-16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.25">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-lg font-semibold leading-snug line-clamp-2">
            <a href="{{ $eventShowUrl }}" class="transition-colors hover:text-teal-700" style="color: {{ $titleColor }};">
                {{ $event->name }}
            </a>
        </h3>
        @if ($starts)
            <p class="mt-2 text-sm text-gray-600">{{ $starts->format('M j, Y') }} · {{ $starts->format('g:i A') }} {{ $starts->format('T') }}</p>
        @endif
        @if ($event->location_name || $event->location_address)
            <p class="mt-1 text-sm text-gray-500 line-clamp-2">
                {{ collect([$event->location_name, $event->location_address])->filter()->implode(' · ') }}
            </p>
        @endif
        <div class="mt-4 flex flex-1 flex-wrap items-end gap-2">
            <a href="{{ $eventShowUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-800 shadow-sm transition-colors hover:border-teal-300 hover:bg-teal-50/50"
               style="border-radius: var(--event-radius, 20px);">
                Event details
            </a>
            @if (! empty($event->has_published_seat_map))
                @if ($event->hasPurchasableTicketTypeAt())
                    <a href="{{ $seatMapUrl }}"
                       class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700"
                       style="border-radius: var(--event-radius, 20px);">
                        Select seats
                    </a>
                @else
                    <span class="inline-flex max-w-[11rem] items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-center text-sm font-medium text-amber-900"
                          style="border-radius: var(--event-radius, 20px);"
                          title="{{ $event->buyerFacingTicketSalesBlockMessage() }}">
                        {{ __('Tickets not on sale') }}
                    </span>
                @endif
            @endif
        </div>
    </div>
</article>
