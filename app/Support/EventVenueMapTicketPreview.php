<?php

namespace App\Support;

use App\Models\Event;

final class EventVenueMapTicketPreview
{
    /**
     * Seat map preview for organizer ticket surfaces (ticket types index, registration / tickets).
     *
     * @return array{
     *     hasSavedSeatMap: bool,
     *     venueMapOpenUrl: string|null,
     *     venueMapOpensPublicSeatMap: bool,
     * }
     */
    public static function organizerTicketSurfaces(Event $event): array
    {
        $event->loadMissing(['venueLayout', 'website']);

        $layout = $event->venueLayout;
        $draftJson = is_string($layout?->draft_json) ? trim((string) $layout->draft_json) : '';
        $publishedJson = is_string($layout?->published_json) ? trim((string) $layout->published_json) : '';
        $hasSavedSeatMap = $draftJson !== '' || $publishedJson !== '';

        $venueMapOpenUrl = null;
        $venueMapOpensPublicSeatMap = false;

        if ((string) ($event->event_format ?? '') === 'virtual') {
            return compact('hasSavedSeatMap', 'venueMapOpenUrl', 'venueMapOpensPublicSeatMap');
        }

        if (! $hasSavedSeatMap) {
            return compact('hasSavedSeatMap', 'venueMapOpenUrl', 'venueMapOpensPublicSeatMap');
        }

        if ($event->status === 'published' && filled($event->slug)) {
            $publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
            $useSubdomain = is_string($publicBaseDomain) && trim($publicBaseDomain) !== '';
            $venueMapOpenUrl = $useSubdomain
                ? route('public.event.seat-map.subdomain', ['slug' => $event->slug])
                : route('public.event.seat-map', ['slug' => $event->slug]);
            $venueMapOpensPublicSeatMap = true;
        } else {
            $venueMapOpenUrl = route('events.seat-design', $event);
        }

        return compact('hasSavedSeatMap', 'venueMapOpenUrl', 'venueMapOpensPublicSeatMap');
    }
}
