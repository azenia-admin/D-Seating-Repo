<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventSchedule;
use App\Models\EventWebsite;
use App\Models\User;
use App\Models\VenueLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function createEvent(string $organizerId, array $payload): Event
    {
        return DB::transaction(function () use ($organizerId, $payload): Event {
            $name = (string) ($payload['name'] ?? '');
            $preferredSlug = (string) ($payload['slug'] ?? '');
            $slug = $preferredSlug !== '' ? $preferredSlug : $this->generateUniqueSlug($name);

            /** @var User|null $organizer */
            $organizer = User::query()->whereKey($organizerId)->first(['first_name', 'last_name', 'email']);
            $defaultOrganizerName = $organizer
                ? trim(implode(' ', array_filter([(string) $organizer->first_name, (string) $organizer->last_name])))
                : '';
            if ($defaultOrganizerName === '') {
                $defaultOrganizerName = null;
            }

            /** @var Event $event */
            $description = $payload['description'] ?? null;
            if (is_string($description) && trim($description) === '') {
                $description = null;
            }

            $thumb = $payload['thumbnail_image'] ?? null;
            $thumbnailPath = is_string($thumb) && $thumb !== '' ? $thumb : null;

            $event = Event::create([
                'organizer_id' => $organizerId,
                'organizer_name' => $payload['organizer_name'] ?? $defaultOrganizerName,
                'organizer_support_email' => $payload['organizer_support_email'] ?? $organizer?->email,
                'name' => $name,
                'slug' => $slug,
                'thumbnail_image' => $thumbnailPath,
                'starts_at' => $payload['starts_at'] ?? null,
                'ends_at' => $payload['ends_at'] ?? null,
                'timezone' => $payload['timezone'] ?? 'UTC',
                'event_format' => $payload['event_format'] ?? null,
                'modules' => $payload['modules'] ?? null,
                'fundraising_tools' => $payload['fundraising_tools'] ?? null,
                'location_type' => $payload['location_type'] ?? 'venue',
                'location_name' => $payload['location_name'] ?? null,
                'location_address' => $payload['location_address'] ?? null,
                'description' => $description,
                'is_private' => (bool) ($payload['is_private'] ?? false),
                'capacity' => $payload['capacity'] ?? null,
                'wizard_step' => (int) ($payload['wizard_step'] ?? 3),
                'wizard_completed' => (bool) ($payload['wizard_completed'] ?? true),
                'status' => 'draft',
            ]);

            // Ensure website/design record exists for design module.
            $modules = is_array($event->modules) ? array_values(array_unique(array_filter(array_map('strtolower', array_map('strval', $event->modules))))) : [];
            $defaultTabs = ['about'];
            if (in_array('sessions', $modules, true) || in_array('main_stage', $modules, true)) {
                $defaultTabs[] = 'agenda';
                $defaultTabs[] = 'speakers';
            }
            if (in_array('expo', $modules, true)) {
                $defaultTabs[] = 'exhibitors';
            }
            if (in_array('fundraising', $modules, true)) {
                $defaultTabs[] = 'donate';
            }

            EventWebsite::firstOrCreate(
                ['event_id' => $event->id],
                [
                    'theme' => 'classic',
                    'visible_tabs' => $defaultTabs,
                ],
            );

            // Persist schedule slots if provided.
            if (! empty($payload['schedules'])) {
                $this->syncSchedules($event, $payload['schedules']);
            }

            return $event->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateEvent(Event $event, array $payload): Event
    {
        $fill = [
            'name' => $payload['name'] ?? $event->name,
            'starts_at' => $payload['starts_at'] ?? $event->starts_at,
            'ends_at' => $payload['ends_at'] ?? $event->ends_at,
            'timezone' => $payload['timezone'] ?? $event->timezone,
            'event_format' => $payload['event_format'] ?? $event->event_format,
            'event_type' => $payload['event_type'] ?? $event->event_type,
            'location_type' => $payload['location_type'] ?? $event->location_type,
            'location_name' => $payload['location_name'] ?? $event->location_name,
            'location_address' => $payload['location_address'] ?? $event->location_address,
            'pre_event_access_at' => $payload['pre_event_access_at'] ?? $event->pre_event_access_at,
            'allow_post_event_access' => array_key_exists('allow_post_event_access', $payload)
                ? (bool) $payload['allow_post_event_access']
                : (bool) ($event->allow_post_event_access ?? false),
            'modules' => $payload['modules'] ?? $event->modules,
            'is_private' => array_key_exists('is_private', $payload) ? (bool) $payload['is_private'] : $event->is_private,
        ];

        if (array_key_exists('organizer_name', $payload)) {
            $fill['organizer_name'] = is_string($payload['organizer_name']) && trim($payload['organizer_name']) !== ''
                ? trim($payload['organizer_name'])
                : null;
        }
        if (array_key_exists('organizer_support_email', $payload)) {
            $fill['organizer_support_email'] = is_string($payload['organizer_support_email']) && trim($payload['organizer_support_email']) !== ''
                ? trim($payload['organizer_support_email'])
                : null;
        }

        // Always keep safe defaults if fields are unset.
        if (! isset($fill['organizer_name']) || $fill['organizer_name'] === null) {
            $fill['organizer_name'] = $event->organizer_name ?: $event->organizer?->name;
        }
        if (! isset($fill['organizer_support_email']) || $fill['organizer_support_email'] === null) {
            $fill['organizer_support_email'] = $event->organizer_support_email ?: $event->organizer?->email;
        }

        if (array_key_exists('slug', $payload) && is_string($payload['slug']) && trim($payload['slug']) !== '') {
            $fill['slug'] = trim($payload['slug']);
        }

        if (array_key_exists('capacity', $payload)) {
            $fill['capacity'] = $payload['capacity'] === '' || $payload['capacity'] === null
                ? null
                : (int) $payload['capacity'];
        }

        if (array_key_exists('fundraising_tools', $payload)) {
            $fill['fundraising_tools'] = is_array($payload['fundraising_tools']) ? $payload['fundraising_tools'] : $event->fundraising_tools;
        }

        foreach (['location_lat', 'location_lng', 'location_place_id', 'location_formatted_address'] as $geoKey) {
            if (array_key_exists($geoKey, $payload)) {
                $v = $payload[$geoKey];
                if ($v === '' || $v === null) {
                    $fill[$geoKey] = null;
                } else {
                    $fill[$geoKey] = $geoKey === 'location_lat' || $geoKey === 'location_lng' ? $v : (string) $v;
                }
            }
        }

        if (array_key_exists('banner_image', $payload) && is_string($payload['banner_image']) && $payload['banner_image'] !== '') {
            $fill['banner_image'] = $payload['banner_image'];
        }

        if (array_key_exists('event_logo', $payload) && is_string($payload['event_logo']) && $payload['event_logo'] !== '') {
            $fill['event_logo'] = $payload['event_logo'];
        }

        if (array_key_exists('thumbnail_image', $payload) && is_string($payload['thumbnail_image']) && $payload['thumbnail_image'] !== '') {
            $fill['thumbnail_image'] = $payload['thumbnail_image'];
        }

        foreach (
            [
                'carousel_image',
                'carousel_title',
                'carousel_description',
                'primary_color',
                'page_background_color',
                'event_name_color',
                'tabs_text_color',
                'selected_tab_text_color',
            ] as $designKey
        ) {
            if (array_key_exists($designKey, $payload)) {
                $v = $payload[$designKey];
                $fill[$designKey] = $v === '' || $v === null ? null : (string) $v;
            }
        }

        if (array_key_exists('description', $payload)) {
            $desc = $payload['description'];
            if ($desc === null || (is_string($desc) && trim($desc) === '')) {
                $fill['description'] = null;
            } else {
                $fill['description'] = is_string($desc) ? $desc : (string) $desc;
            }
        }

        $event->fill($fill);

        $event->save();

        // Sync schedule slots (replace all existing).
        if (array_key_exists('schedules', $payload)) {
            $this->syncSchedules($event, $payload['schedules'] ?? []);
        }

        return $event->fresh();
    }

    /**
     * Replace all schedule slots for an event.
     *
     * @param  array<int, array<string, mixed>>  $slots
     */
    private function syncSchedules(Event $event, array $slots): void
    {
        $event->schedules()->delete();

        foreach ($slots as $i => $slot) {
            if (empty($slot['starts_at']) || empty($slot['ends_at'])) {
                continue;
            }
            EventSchedule::create([
                'event_id' => $event->id,
                'label' => isset($slot['label']) && $slot['label'] !== '' ? $slot['label'] : null,
                'starts_at' => $slot['starts_at'],
                'ends_at' => $slot['ends_at'],
                'sort_order' => $i,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateDesign(Event $event, array $payload): EventWebsite
    {
        /** @var EventWebsite $website */
        $website = EventWebsite::firstOrCreate(['event_id' => $event->id], ['theme' => 'classic']);

        $website->fill([
            'about_content' => $payload['about_content'] ?? $website->about_content,
            'hero_image_path' => $payload['hero_image_path'] ?? $website->hero_image_path,
            'visible_tabs' => $payload['visible_tabs'] ?? $website->visible_tabs,
        ]);
        $website->save();

        return $website->fresh();
    }

    public function publishEvent(Event $event): Event
    {
        $event->status = 'published';
        $event->published_at = Carbon::now();
        $event->save();

        return $event->fresh();
    }

    public function unpublishEvent(Event $event): Event
    {
        $event->status = 'draft';
        $event->published_at = null;
        $event->save();

        return $event->fresh();
    }

    public function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'event';
        $base = Str::limit($base, 50, '');
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'event';
        }

        $slug = $base;
        $i = 2;
        while ($this->slugExists($slug)) {
            $suffix = '-'.$i;
            $slug = Str::limit($base, 50 - strlen($suffix), '').$suffix;
            $slug = trim($slug, '-');
            $i++;
        }

        return $slug;
    }

    public function getEventBySlug(string $slug): ?Event
    {
        /** @var Event|null $event */
        $event = Event::query()
            ->where('slug', $slug)
            ->first();

        return $event;
    }

    /**
     * Published, non-private events that have not ended — for public browse / homepage.
     * Sets dynamic attribute `has_published_seat_map` on each event.
     *
     * @return Collection<int, Event>
     */
    public function publicBrowseEvents(int $limit = 24): Collection
    {
        /** @var Collection<int, Event> $events */
        $events = $this->publicBrowseBaseQuery()
            ->limit($limit)
            ->get();

        $this->attachPublishedSeatMapFlag($events);

        return $events;
    }

    /**
     * Homepage teaser: purchasable events first, then the rest, de-duplicated.
     *
     * @return Collection<int, Event>
     */
    public function publicHomepageBrowseEvents(int $limit = 8): Collection
    {
        /** @var Collection<int, Event> $pool */
        $pool = $this->publicBrowseBaseQuery()
            ->limit(max($limit * 4, 32))
            ->get();

        $this->attachPublishedSeatMapFlag($pool);

        $now = Carbon::now();
        $onSale = $pool->filter(fn (Event $e) => $e->hasPurchasableTicketTypeAt($now))->values();
        $upcoming = $pool->reject(fn (Event $e) => $e->hasPurchasableTicketTypeAt($now))->values();

        return $onSale->concat($upcoming)->unique('id')->take($limit)->values();
    }

    /**
     * @return array{on_sale: Collection<int, Event>, upcoming: Collection<int, Event>}
     */
    public function publicBrowseEventSections(int $eachLimit = 24): array
    {
        /** @var Collection<int, Event> $pool */
        $pool = $this->publicBrowseBaseQuery()
            ->limit(min($eachLimit * 4, 120))
            ->get();

        $this->attachPublishedSeatMapFlag($pool);

        $now = Carbon::now();
        $onSale = $pool->filter(fn (Event $e) => $e->hasPurchasableTicketTypeAt($now))->take($eachLimit)->values();
        $upcoming = $pool->reject(fn (Event $e) => $e->hasPurchasableTicketTypeAt($now))->take($eachLimit)->values();

        return [
            'on_sale' => $onSale,
            'upcoming' => $upcoming,
        ];
    }

    /**
     * @return Builder<Event>
     */
    private function publicBrowseBaseQuery(): Builder
    {
        $now = Carbon::now();

        return Event::query()
            ->where('status', 'published')
            ->where('is_private', false)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->with([
                'website' => static function ($q): void {
                    $q->select(['id', 'event_id', 'hero_image_path', 'card_image_path', 'primary_color', 'about_content']);
                },
                'carousels' => static function ($q): void {
                    // Public listing cards only need the first slide image.
                    $q->select(['id', 'event_id', 'image', 'title', 'description'])
                        ->latest()
                        ->limit(1);
                },
                'galleries' => static function ($q): void {
                    $q->select(['id', 'event_id', 'image'])->latest();
                },
            ])
            ->orderByRaw('CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('starts_at')
            ->orderBy('name');
    }

    /**
     * @param  Collection<int, Event>  $events
     */
    private function attachPublishedSeatMapFlag(Collection $events): void
    {
        if ($events->isEmpty()) {
            return;
        }

        $withSeatMap = VenueLayout::query()
            ->whereIn('event_id', $events->pluck('id'))
            ->whereNotNull('published_json')
            ->where('published_json', '!=', '')
            ->pluck('event_id');

        foreach ($events as $event) {
            $event->setAttribute('has_published_seat_map', $withSeatMap->contains($event->id));
        }

        Event::hydrateApplicableTicketTypes($events);
    }

    /**
     * @return Builder<Event>
     */
    public function organizerEventsQuery(string $organizerId): Builder
    {
        return Event::query()
            ->where('organizer_id', $organizerId)
            ->orderByDesc('starts_at')
            ->orderByDesc('created_at');
    }

    /**
     * Events the user may open in the organizer area: owned or accepted team membership.
     *
     * @return Builder<Event>
     */
    public function eventsAccessibleByUser(string $userId): Builder
    {
        return Event::query()
            ->where(function (Builder $q) use ($userId): void {
                $q->where('organizer_id', $userId)
                    ->orWhereIn('id', function ($sub) use ($userId): void {
                        $sub->select('event_id')
                            ->from('event_team_members')
                            ->where('user_id', $userId)
                            ->whereNotNull('accepted_at')
                            ->whereNull('revoked_at');
                    });
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('created_at');
    }

    private function slugExists(string $slug): bool
    {
        return Event::query()->where('slug', $slug)->exists();
    }
}
