{{-- Expects: $event, $hasSavedSeatMap, $venueMapOpenUrl, $venueMapOpensPublicSeatMap. Optional: $cardClass --}}
@php
    $cardClass = $cardClass ?? 'reg-card mt-4';
@endphp
@if (($event->event_format ?? '') !== 'virtual')
    @php
        $venueMapPrimary = $event->primary_color ?: ($event->website?->primary_color ?? '#0d9488');
        $seatMapReady = (bool) ($hasSavedSeatMap ?? false);
    @endphp
    <section class="{{ $cardClass }}" aria-label="{{ __('Venue Map') }}">
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="text-sm font-semibold text-slate-900">{{ __('Venue Map') }}</div>
                <div class="mt-1 text-sm text-slate-600">
                    {{ __('Preview the public seat map exactly as attendees will see it. Use this to verify sections, seat labels, and availability.') }}
                </div>
                @if (! ($venueMapOpensPublicSeatMap ?? true) && $seatMapReady)
                    <p class="mt-2 text-xs text-slate-500">
                        {{ __('Your event is not published yet — the button opens the seat map designer where you can edit and publish the layout.') }}
                    </p>
                @endif
            </div>
            <div class="shrink-0">
                @if ($seatMapReady && ! empty($venueMapOpenUrl))
                    <a
                        href="{{ $venueMapOpenUrl }}"
                        class="btn-primary"
                        @if (! empty($venueMapOpensPublicSeatMap)) target="_blank" rel="noopener" @endif
                        style="background: {{ $venueMapPrimary }}; border: 1px solid color-mix(in srgb, {{ $venueMapPrimary }} 78%, black);"
                    >@if (! empty($venueMapOpensPublicSeatMap)){{ __('Open venue map') }}@else{{ __('Open seat designer') }}@endif</a>
                @else
                    <button
                        type="button"
                        class="btn-primary cursor-not-allowed opacity-60"
                        disabled
                        aria-disabled="true"
                        title="{{ __('Seat map is not set yet. Save your layout in the seat map designer first.') }}"
                    >{{ __('Seat map not set yet') }}</button>
                @endif
            </div>
        </div>
    </section>
@endif
