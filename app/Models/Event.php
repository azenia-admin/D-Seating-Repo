<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'organizer_id',
        'organizer_name',
        'organizer_support_email',
        'event_format',
        'modules',
        'fundraising_tools',
        'name',
        'slug',
        'thumbnail_image',
        'event_logo',
        'design_type',
        'cover_image',
        'cover_title',
        'cover_description',
        'banner_image',
        'carousel_image',
        'carousel_title',
        'carousel_description',
        'primary_color',
        'page_background_color',
        'event_name_color',
        'tabs_text_color',
        'selected_tab_text_color',
        'social_links',
        'media_shape',
        'starts_at',
        'ends_at',
        'timezone',
        'location_type',
        'location_name',
        'location_address',
        'location_lat',
        'location_lng',
        'location_place_id',
        'location_formatted_address',
        'description',
        'tagline',
        'status',
        'pre_event_access_at',
        'allow_post_event_access',
        'event_type',
        'is_private',
        'capacity',
        'wizard_step',
        'wizard_completed',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'modules' => 'array',
            'fundraising_tools' => 'array',
            'social_links' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'pre_event_access_at' => 'datetime',
            'allow_post_event_access' => 'boolean',
            'is_private' => 'boolean',
            'wizard_completed' => 'boolean',
            'wizard_step' => 'integer',
            'capacity' => 'integer',
            'location_lat' => 'decimal:7',
            'location_lng' => 'decimal:7',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * True when {@see $this->starts_at} is set and that instant is not after "now" in the event timezone.
     * Used for refund inventory rules (do not put sold inventory back after the event has begun).
     */
    public function hasOfficiallyStarted(?CarbonInterface $at = null): bool
    {
        if (! $this->starts_at instanceof CarbonInterface) {
            return false;
        }

        $tz = (string) ($this->timezone ?: config('app.timezone', 'UTC'));
        $now = ($at ?? now())->copy()->timezone($tz);

        return $this->starts_at->copy()->timezone($tz)->lte($now);
    }

    /**
     * @return HasMany<EventTeamMember, $this>
     */
    public function teamMembers(): HasMany
    {
        return $this->hasMany(EventTeamMember::class, 'event_id');
    }

    /**
     * Organizer returns "owner"; accepted team rows return role string; otherwise null.
     */
    public function teamRoleForUser(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if ((string) $this->organizer_id === (string) $user->id) {
            return 'owner';
        }

        $member = $this->teamMembers()
            ->activeForUser($user->id)
            ->first();

        return $member?->role;
    }

    /**
     * Whether the given user may access organizer routes for this event (owner or active team).
     */
    public function userHasOrganizerAccess(?User $user): bool
    {
        return $this->teamRoleForUser($user) !== null;
    }

    /**
     * Convenience for views: current user's role for this event, or null.
     */
    public function currentUserTeamRole(): ?string
    {
        $user = Auth::user();

        return $user instanceof User ? $this->teamRoleForUser($user) : null;
    }

    /**
     * Accepted team row for this user, or null for the organizer owner / no membership.
     */
    public function activeTeamMemberForUser(?User $user): ?EventTeamMember
    {
        if (! $user) {
            return null;
        }
        if ((string) $this->organizer_id === (string) $user->id) {
            return null;
        }

        return $this->teamMembers()
            ->activeForUser((string) $user->id)
            ->with('eventRole')
            ->first();
    }

    public function website(): HasOne
    {
        return $this->hasOne(EventWebsite::class, 'event_id');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(EventGallery::class, 'event_id')->latest();
    }

    public function carousels(): HasMany
    {
        return $this->hasMany(EventCarousel::class, 'event_id')->latest();
    }

    /**
     * @return HasOne<EventSetting, $this>
     */
    public function setting(): HasOne
    {
        return $this->hasOne(EventSetting::class, 'event_id');
    }

    public function venueLayout(): HasOne
    {
        return $this->hasOne(VenueLayout::class, 'event_id');
    }

    /**
     * @return HasMany<EventSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(EventSchedule::class, 'event_id')->orderBy('sort_order')->orderBy('starts_at');
    }

    /**
     * @return HasMany<EmailTemplate, $this>
     */
    public function emailTemplates(): HasMany
    {
        return $this->hasMany(EmailTemplate::class, 'event_id');
    }

    /**
     * @return HasMany<TicketType, $this>
     */
    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class, 'event_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<Speaker, $this>
     */
    public function speakers(): HasMany
    {
        return $this->hasMany(Speaker::class, 'event_id')->orderBy('sort_order')->orderBy('last_name')->orderBy('first_name');
    }

    /**
     * Whether any ticket type for this event is purchasable at the given instant (public buyer rules: active, public visibility, sales window).
     *
     * @param  bool  $requirePublicVisibility  When false, hidden / invite-only types may count as purchasable (limited display links).
     */
    public function hasPurchasableTicketTypeAt(?CarbonInterface $at = null, bool $requirePublicVisibility = true): bool
    {
        $at ??= now();

        if ($this->relationLoaded('ticketTypes')) {
            return $this->ticketTypes->contains(fn (TicketType $t) => $t->isPurchasableAt($at, $requirePublicVisibility));
        }

        return TicketType::query()
            ->forEvent((string) $this->id)
            ->get()
            ->contains(fn (TicketType $t) => $t->isPurchasableAt($at, $requirePublicVisibility));
    }

    /**
     * When no ticket type is purchasable, a buyer-facing explanation; null if at least one is purchasable.
     *
     * @param  bool  $requirePublicVisibility  When false, matches relaxed rules for limited display links.
     */
    public function buyerFacingTicketSalesBlockMessage(
        ?CarbonInterface $at = null,
        ?string $eventTimezone = null,
        bool $requirePublicVisibility = true,
    ): ?string {
        if ($this->hasPurchasableTicketTypeAt($at, $requirePublicVisibility)) {
            return null;
        }

        $at ??= now();
        $tz = $eventTimezone ?? $this->timezone ?? config('app.timezone');

        $types = $this->relationLoaded('ticketTypes')
            ? $this->ticketTypes
            : TicketType::query()->forEvent((string) $this->id)->get();

        if ($types->isEmpty()) {
            return __('No tickets are available for this event.');
        }

        foreach ($types as $tt) {
            if (! $tt->isPurchasableAt($at, $requirePublicVisibility)) {
                $msg = $tt->buyerFacingSalesBlockReason($at, $tz, $requirePublicVisibility);
                if ($msg !== null && $msg !== '') {
                    return $msg;
                }
            }
        }

        return __('No tickets are on sale at this time.');
    }

    /**
     * @return HasMany<AccessCode, $this>
     */
    public function accessCodes(): HasMany
    {
        return $this->hasMany(AccessCode::class, 'event_id')->orderByDesc('created_at');
    }

    /**
     * @return HasMany<EventDisplayLink, $this>
     */
    public function displayLinks(): HasMany
    {
        return $this->hasMany(EventDisplayLink::class, 'event_id')->orderByDesc('created_at');
    }

    public function isPreEventAccessLocked(?CarbonInterface $at = null): bool
    {
        $at ??= now();
        if (! $this->pre_event_access_at) {
            return false;
        }

        return $at->lt($this->pre_event_access_at);
    }

    /**
     * Full public URL for this event (published or preview depending on status).
     * Keeps existing slug/path routes and uses subdomain routes when configured.
     */
    public function publicUrl(): string
    {
        $publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
        $useSubdomain = is_string($publicBaseDomain) && trim($publicBaseDomain) !== '';
        $slug = (string) ($this->slug ?? '');

        if ($slug === '') {
            return url('/');
        }

        if ($this->status === 'published') {
            return $useSubdomain
                ? route('public.event.show.subdomain', ['slug' => $slug])
                : route('public.event.show', ['slug' => $slug]);
        }

        return $useSubdomain
            ? route('public.event.preview.subdomain', ['slug' => $slug])
            : route('public.event.preview', ['slug' => $slug]);
    }

    /**
     * Explicit preview URL (always preview routes).
     */
    public function previewUrl(): string
    {
        $publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
        $useSubdomain = is_string($publicBaseDomain) && trim($publicBaseDomain) !== '';
        $slug = (string) ($this->slug ?? '');

        if ($slug === '') {
            return url('/');
        }

        return $useSubdomain
            ? route('public.event.preview.subdomain', ['slug' => $slug])
            : route('public.event.preview', ['slug' => $slug]);
    }

    /**
     * Attach merged ticket types (event-specific + platform generic) to each event's `ticketTypes` relation.
     *
     * @param  Collection<int, Event>  $events
     */
    public static function hydrateApplicableTicketTypes(Collection $events): void
    {
        if ($events->isEmpty()) {
            return;
        }

        $ids = $events->pluck('id')->unique()->filter()->values()->all();
        if ($ids === []) {
            return;
        }

        $types = TicketType::query()
            ->where(function ($q) use ($ids): void {
                $q->whereIn('event_id', $ids)->orWhereNull('event_id');
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        foreach ($events as $event) {
            $eid = (string) $event->id;
            $event->setRelation(
                'ticketTypes',
                $types
                    ->filter(fn (TicketType $t) => $t->event_id === null || (string) $t->event_id === $eid)
                    ->values(),
            );
        }
    }

    /**
     * Load `ticketTypes` relation as event-owned rows plus platform-wide generic types.
     */
    public function loadApplicableTicketTypes(): self
    {
        self::hydrateApplicableTicketTypes(collect([$this]));

        return $this;
    }
}
