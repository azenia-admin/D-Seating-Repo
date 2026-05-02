<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\UpdateEventRequest;
use App\Http\Requests\UpdateEventWebsiteTabsRequest;
use App\Models\Buyer;
use App\Models\Event;
use App\Models\EventCarousel;
use App\Models\EventGallery;
use App\Models\EventWebsite;
use App\Models\Order;
use App\Models\Speaker;
use App\Services\EventService;
use App\Services\OrderService;
use App\Services\SeatPlannerLayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventManagementController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function __construct(
        private readonly EventService $events,
        private readonly SeatPlannerLayoutService $seatLayouts,
    ) {}

    public function index(): View
    {
        $userId = (string) Auth::id();
        $base = $this->events->eventsAccessibleByUser($userId);
        $query = clone $base;

        $now = Carbon::now();
        $view = (string) request()->query('view', 'upcoming');
        if (! in_array($view, ['upcoming', 'past', 'all'], true)) {
            $view = 'upcoming';
        }

        $viewCounts = [
            'upcoming' => (clone $base)
                ->where(function ($q) use ($now): void {
                    $q->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', $now);
                })
                ->whereIn('status', ['draft', 'published'])
                ->count(),
            'past' => (clone $base)
                ->where(function ($q) use ($now): void {
                    $q->where('status', 'ended')
                        ->orWhere('status', 'cancelled')
                        ->orWhere(function ($qq) use ($now): void {
                            $qq->whereNotNull('ends_at')->where('ends_at', '<', $now);
                        });
                })
                ->count(),
            'all' => (clone $base)->count(),
        ];

        if ($view === 'past') {
            // Past: ended events (or explicitly ended/cancelled) — newest first
            $query->where(function ($q) use ($now): void {
                $q->where('status', 'ended')
                    ->orWhere('status', 'cancelled')
                    ->orWhere(function ($qq) use ($now): void {
                        $qq->whereNotNull('ends_at')->where('ends_at', '<', $now);
                    });
            });
            $query->orderByRaw('CASE WHEN ends_at IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('ends_at')
                ->orderByDesc('starts_at')
                ->orderByDesc('created_at');
        } elseif ($view === 'all') {
            // Keep default ordering (recently edited/created first via starts_at desc in service)
        } else {
            // Upcoming/active: default view; chronological (soonest first)
            $query->where(function ($q) use ($now): void {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })->whereIn('status', ['draft', 'published']);

            $query->orderByRaw('CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('starts_at')
                ->orderBy('name');
        }

        $events = $query->paginate(12)->withQueryString();

        return view('organizer.events.index', [
            'events' => $events,
            'view' => $view,
            'viewCounts' => $viewCounts,
        ]);
    }

    public function create(): RedirectResponse
    {
        // Use existing wizard to create an event (keeps existing flow intact).
        session()->forget([
            'wizard.modules',
            'wizard.fundraising_tools',
            'wizard.details',
            'wizard.step',
            'wizard.step2_completed',
        ]);

        return redirect()->route('events.wizard.step1');
    }

    public function detailsShortcut(): RedirectResponse
    {
        $userId = (string) Auth::id();
        $event = $this->events->eventsAccessibleByUser($userId)->first();

        if (! $event) {
            return redirect()
                ->route('organizer.events.index')
                ->with('toast_error', __('Create an event first or wait for an invitation.'));
        }

        return redirect()->route('organizer.events.edit', ['event' => $event->id]);
    }

    public function edit(Event $event): View
    {
        $this->authorizeEventBrowseSetup($event);

        $organizer = Auth::user();

        $venueLayout = $event->venueLayout;
        $showCapacityResetHint = $venueLayout
            && ! $venueLayout->isLocked()
            && (
                $this->seatLayouts->countSeatsInLayoutJson($venueLayout->draft_json) > 0
                || $venueLayout->seats()->exists()
            );

        return view('organizer.events.edit', [
            'event' => $event,
            'organizer' => $organizer,
            'showCapacityResetHint' => $showCapacityResetHint,
            'seatMapPublished' => (bool) ($venueLayout?->isLocked() ?? false),
        ]);
    }

    public function design(Event $event): View
    {
        $this->authorizeEventDesign($event);

        $organizer = Auth::user();
        $gallery = EventGallery::query()
            ->where('event_id', $event->id)
            ->latest()
            ->get();

        $event->loadMissing(['carousels', 'website']);

        $speakers = Speaker::query()
            ->where('event_id', $event->id)
            ->orderBy('sort_order')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return view('organizer.events.design', [
            'event' => $event,
            'organizer' => $organizer,
            'gallery' => $gallery,
            'speakers' => $speakers,
        ]);
    }

    public function website(string $id): View
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventWebsite($event);

        $organizer = Auth::user();
        $gallery = EventGallery::query()
            ->where('event_id', $event->id)
            ->latest()
            ->get();

        $event->loadMissing(['carousels', 'website']);

        return view('organizer.events.website', [
            'event' => $event,
            'organizer' => $organizer,
            'gallery' => $gallery,
        ]);
    }

    public function saveWebsiteSections(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventWebsite($event);

        $data = $request->validate([
            'sections' => ['required', 'array', 'max:25'],
            'sections.*.key' => ['required', 'string', Rule::in(['about', 'thumbnail', 'agenda', 'speakers', 'exhibitors', 'donate', 'venue_map'])],
            'sections.*.content' => ['nullable', 'string', 'max:20000'],
        ]);

        $sections = is_array($data['sections'] ?? null) ? $data['sections'] : [];
        $patch = [];
        foreach ($sections as $row) {
            $key = strtolower(trim((string) ($row['key'] ?? '')));
            if ($key === '') {
                continue;
            }
            $patch[$key] = isset($row['content']) && is_string($row['content']) ? $row['content'] : null;
        }

        return DB::transaction(function () use ($event, $patch): JsonResponse {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            /** @var EventWebsite $website */
            $website = EventWebsite::query()->firstOrCreate(['event_id' => $locked->id], ['theme' => 'classic']);
            $sectionsContent = is_array($website->sections_content) ? $website->sections_content : [];
            $visibleTabs = is_array($website->visible_tabs) ? $website->visible_tabs : [];
            $visibleTabs = array_values(array_filter(array_map('strval', $visibleTabs), fn ($v) => $v !== ''));

            foreach ($patch as $k => $v) {
                $sectionsContent[$k] = $v;
            }

            // Keep about_content in sync when provided (backward compatibility with older renderer).
            if (array_key_exists('about', $patch)) {
                $website->about_content = $patch['about'];
            }

            // If an organizer saves content for a section, ensure that tab becomes visible on the website page.
            $autoVisibleKeys = ['about', 'agenda', 'speakers', 'exhibitors', 'donate', 'venue_map'];
            foreach (array_keys($patch) as $k) {
                if (in_array($k, $autoVisibleKeys, true) && ! in_array($k, $visibleTabs, true)) {
                    $visibleTabs[] = $k;
                }
            }

            $website->sections_content = $sectionsContent;
            $website->visible_tabs = $visibleTabs;
            $website->save();

            return response()->json([
                'success' => true,
                'sections_content' => $sectionsContent,
                'visible_tabs' => $visibleTabs,
            ]);
        });
    }

    public function websiteRegister(Request $request, string $id, OrderService $orders): RedirectResponse
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventConfigure($event);

        // PRD: preview should not create real orders/attendees.
        if ($event->status !== 'published') {
            return redirect()
                ->route('organizer.events.website', ['event' => $event->id])
                ->with('toast_success', 'Preview mode: registration simulated (no order was created).');
        }

        $validated = $request->validate([
            'buyer_first_name' => ['required', 'string', 'max:100'],
            'buyer_last_name' => ['required', 'string', 'max:100'],
            'buyer_email' => ['required', 'email', 'max:191'],
            'holder_first_name' => ['required', 'string', 'max:100'],
            'holder_last_name' => ['required', 'string', 'max:100'],
            'holder_email' => ['required', 'email', 'max:191'],
        ]);

        $alreadyRegistered = DB::table('attendees')
            ->where('event_id', $event->id)
            ->where('email', $validated['holder_email'])
            ->exists();
        if ($alreadyRegistered) {
            return redirect()
                ->route('organizer.events.website', ['event' => $event->id])
                ->with('already_registered', true)
                ->with('toast_warning', 'You are already registered.')
                ->withInput();
        }

        DB::transaction(function () use ($validated, $event, $orders): void {
            $buyer = Buyer::firstOrCreate(
                ['event_id' => $event->id, 'email' => $validated['buyer_email']],
                [
                    'first_name' => $validated['buyer_first_name'],
                    'last_name' => $validated['buyer_last_name'],
                ]
            );

            $order = Order::create([
                'event_id' => $event->id,
                'buyer_id' => $buyer->id,
                'created_by_user_id' => Auth::id(),
                'order_number' => $orders->generateOrderNumber(),
                'order_type' => 'manual',
                'status' => 'free',
                'subtotal_cents' => 0,
                'discount_cents' => 0,
                'fee_cents' => 0,
                'total_cents' => 0,
                'amount_paid_cents' => 0,
                'qr_code' => $orders->generateQrCode(),
                'checkin_count' => 0,
            ]);

            DB::table('attendees')->insert([
                'id' => (string) Str::uuid(),
                'order_id' => $order->id,
                'event_id' => $event->id,
                'first_name' => $validated['holder_first_name'],
                'last_name' => $validated['holder_last_name'],
                'email' => $validated['holder_email'],
                'phone' => null,
                'address_line1' => null,
                'address_city' => null,
                'address_country' => null,
                'registration_status' => 'registered',
                'approved_at' => null,
                'denied_at' => null,
                'form_responses' => null,
                'confirmation_sent_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('organizer.events.website', ['event' => $event->id])
            ->with('toast_success', 'Registration saved.');
    }

    public function websiteContact(Request $request, string $id): RedirectResponse
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventConfigure($event);

        $validated = $request->validate([
            'contact_name' => ['required', 'string', 'max:191'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_message' => ['required', 'string', 'max:5000'],
        ]);

        DB::table('event_contact_messages')->insert([
            'id' => (string) Str::uuid(),
            'event_id' => $event->id,
            'organizer_id' => (string) Auth::id(),
            'name' => $validated['contact_name'],
            'email' => $validated['contact_email'] ?? null,
            'message' => $validated['contact_message'],
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 512) ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('organizer.events.website', ['event' => $event->id])
            ->with('toast_success', 'Message sent.')
            ->with('contact_sent', true);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validated();

        if ($request->hasFile('event_logo')) {
            $path = $request->file('event_logo')->store('events/'.$event->id.'/logo', 'public');
            $data['event_logo'] = $path;
        }

        if ($request->hasFile('thumbnail_image')) {
            $path = $request->file('thumbnail_image')->store('events/'.$event->id.'/thumbnail', 'public');
            $data['thumbnail_image'] = $path;
        }

        if ($request->hasFile('banner_image')) {
            $path = $request->file('banner_image')->store('events/'.$event->id.'/banner', 'public');
            $data['banner_image'] = $path;
        }

        // HTML checkboxes omit the field when unchecked; validated() then has no key and
        // EventService::updateEvent would keep the old is_private. Always send an explicit boolean.
        $data['is_private'] = $request->boolean('is_private');
        $data['allow_post_event_access'] = $request->boolean('allow_post_event_access');

        $layout = $event->venueLayout;
        if (array_key_exists('capacity', $data)) {
            $newCap = $data['capacity'] === null || $data['capacity'] === '' ? null : (int) $data['capacity'];
            $oldCap = $event->capacity;
            $capacityChanging = ($newCap ?? null) !== ($oldCap ?? null);

            if ($capacityChanging && $layout?->isLocked()) {
                return redirect()
                    ->route('organizer.events.edit', ['event' => $event->id])
                    ->withInput()
                    ->withErrors([
                        'capacity' => 'Cannot change capacity after the seat layout has been published and locked.',
                    ]);
            }

            if ($capacityChanging && $layout && ! $layout->isLocked()) {
                $hasBuilderProgress = $this->seatLayouts->countSeatsInLayoutJson($layout->draft_json) > 0
                    || $layout->seats()->exists();
                if ($hasBuilderProgress && ! $request->boolean('confirm_capacity_reset')) {
                    return redirect()
                        ->route('organizer.events.edit', ['event' => $event->id])
                        ->withInput()
                        ->withErrors([
                            'capacity' => 'Changing capacity will invalidate your current seat layout. All drawn seats will be cleared. Confirm below, then save again.',
                        ]);
                }
                if ($hasBuilderProgress && $request->boolean('confirm_capacity_reset')) {
                    $this->seatLayouts->clearBuilderProgressForCapacityChange($event);
                }
            }
        }

        $this->events->updateEvent($event, $data);

        return redirect()
            ->route('organizer.events.index')
            ->with('toast_success', 'Event updated.');
    }

    public function uploadBanner(Request $request, Event $event)
    {
        $this->authorizeEventConfigure($event);

        $request->validate([
            'banner' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $path = $request->file('banner')->store('events/'.$event->id.'/banner', 'public');

        $event->forceFill([
            'banner_image' => $path,
        ])->save();

        return response()->json([
            'success' => true,
            'image_url' => asset('storage/'.$path),
        ]);
    }

    public function uploadGallery(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $request->validate([
            'shape' => ['nullable', Rule::in(['any', 'square', 'rectangular'])],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $shape = strtolower(trim((string) $request->input('shape')));
        if (in_array($shape, ['square', 'rectangular'], true)) {
            $event->forceFill(['media_shape' => $shape])->save();
        }

        // Replace gallery on each upload (requested behavior).
        EventGallery::query()->where('event_id', $event->id)->delete();

        $items = [];
        foreach ($request->file('images', []) as $i => $file) {
            $path = $file->store('events/'.$event->id.'/gallery', 'public');
            $row = EventGallery::create([
                'event_id' => $event->id,
                'image' => $path,
                'title' => null,
                'description' => null,
            ]);
            $items[] = [
                'id' => $row->id,
                'image_url' => asset('storage/'.$path),
                'title' => $row->title,
                'description' => $row->description,
            ];
        }

        return response()->json([
            'success' => true,
            'items' => $items,
        ]);
    }

    public function saveGalleryMeta(Request $request, Event $event, EventGallery $gallery): JsonResponse
    {
        $this->authorizeEventConfigure($event);
        abort_if((string) $gallery->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $gallery->forceFill([
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'id' => $gallery->id,
            'title' => $gallery->title,
            'description' => $gallery->description,
        ]);
    }

    public function deleteGallery(Request $request, Event $event, EventGallery $gallery): JsonResponse
    {
        $this->authorizeEventConfigure($event);
        abort_if((string) $gallery->event_id !== (string) $event->id, 404);

        $gallery->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    public function uploadCarousel(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'carousel_image' => ['nullable', 'file', 'image', 'max:5120'],
            'carousel_title' => ['nullable', 'string', 'max:255'],
            'carousel_description' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($request->hasFile('carousel_image')) {
            $path = $request->file('carousel_image')->store('events/'.$event->id.'/carousel-legacy', 'public');
            $event->carousel_image = $path;
        }
        $event->carousel_title = $data['carousel_title'] ?? null;
        $event->carousel_description = $data['carousel_description'] ?? null;
        $event->save();

        return response()->json([
            'success' => true,
            'carousel_image_url' => $event->carousel_image ? asset('storage/'.$event->carousel_image) : null,
            'carousel_title' => $event->carousel_title,
            'carousel_description' => $event->carousel_description,
        ]);
    }

    public function saveCover(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'cover_image' => [
                Rule::requiredIf(! is_string($event->cover_image) || trim($event->cover_image) === ''),
                'nullable',
                'file',
                'image',
                'max:5120',
            ],
            'cover_title' => ['nullable', 'string', 'max:255'],
            'cover_description' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($request, $event, $data): JsonResponse {
            $path = $event->cover_image;
            if ($request->hasFile('cover_image')) {
                $path = $request->file('cover_image')->store('events/'.$event->id.'/cover', 'public');
            }

            $event->forceFill([
                'design_type' => 'cover',
                'cover_image' => $path,
                'cover_title' => $data['cover_title'] ?? null,
                'cover_description' => $data['cover_description'] ?? null,
                // Keep backward compatibility: the banner area historically uses banner_image
                'banner_image' => $path,
                // Enforce mutual exclusivity (cover wins)
                'carousel_image' => null,
                'carousel_title' => null,
                'carousel_description' => null,
            ])->save();

            EventCarousel::query()->where('event_id', $event->id)->delete();

            return response()->json([
                'success' => true,
                'design_type' => 'cover',
                'cover_image_url' => $path ? asset('storage/'.$path) : null,
                'cover_title' => $event->cover_title,
                'cover_description' => $event->cover_description,
            ]);
        });
    }

    public function saveThumbnail(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $request->validate([
            'thumbnail_image' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $path = $request->file('thumbnail_image')->store('events/'.$event->id.'/thumbnail', 'public');
        $event->forceFill([
            'thumbnail_image' => $path,
        ])->save();

        return response()->json([
            'success' => true,
            'thumbnail_image_url' => asset('storage/'.$path),
        ]);
    }

    public function saveCarousel(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'shape' => ['nullable', Rule::in(['any', 'square', 'rectangular'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.image' => ['required', 'file', 'image', 'max:5120'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
        ]);

        $shape = strtolower(trim((string) $request->input('shape')));
        if (in_array($shape, ['square', 'rectangular'], true)) {
            $event->forceFill(['media_shape' => $shape])->save();
        }

        return DB::transaction(function () use ($event, $data, $request): JsonResponse {
            $itemsOut = [];

            // Switch mode first; enforce mutual exclusivity (carousel wins)
            $event->forceFill([
                'design_type' => 'carousel',
                'cover_image' => null,
                'cover_title' => null,
                'cover_description' => null,
                'banner_image' => null,
                // Keep legacy single-carousel fields cleared to avoid confusion
                'carousel_image' => null,
                'carousel_title' => null,
                'carousel_description' => null,
            ])->save();

            // Replace all carousel records (simplest deterministic behavior)
            EventCarousel::query()->where('event_id', $event->id)->delete();

            foreach ($data['items'] as $idx => $row) {
                $file = $row['image'] ?? null;
                // When using FormData, nested files come via $request->file('items.0.image')
                if (! $file) {
                    $file = $request->file("items.$idx.image");
                }
                if (! $file) {
                    continue;
                }
                $path = $file->store('events/'.$event->id.'/carousel', 'public');

                $rec = EventCarousel::create([
                    'event_id' => $event->id,
                    'image' => $path,
                    'title' => $row['title'] ?? null,
                    'description' => $row['description'] ?? null,
                ]);

                $itemsOut[] = [
                    'id' => $rec->id,
                    'image_url' => asset('storage/'.$path),
                    'title' => $rec->title,
                    'description' => $rec->description,
                ];
            }

            if (count($itemsOut) < 1) {
                abort(422, 'At least 1 carousel image is required.');
            }

            return response()->json([
                'success' => true,
                'design_type' => 'carousel',
                'items' => $itemsOut,
            ]);
        });
    }

    public function saveCarouselMeta(Request $request, Event $event, EventCarousel $carousel): JsonResponse
    {
        $this->authorizeEventConfigure($event);
        abort_if((string) $carousel->event_id !== (string) $event->id, 404);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $carousel->forceFill([
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'id' => $carousel->id,
            'title' => $carousel->title,
            'description' => $carousel->description,
        ]);
    }

    public function saveDesign(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'design_type' => ['nullable', Rule::in(['cover', 'carousel'])],
            'theme_name' => ['nullable', Rule::in(['classic', 'modern', 'minimal'])],
            'media_shape' => ['nullable', Rule::in(['square', 'rectangular'])],
            'primary_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'page_background_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'event_name_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'tabs_text_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6})$/'],
            'selected_tab_text_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6})$/'],
        ]);

        return DB::transaction(function () use ($event, $data): JsonResponse {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $nextType = $data['design_type'] ?? null;
            if ($nextType !== null && $nextType !== $locked->design_type) {
                if ($nextType === 'cover') {
                    EventCarousel::query()->where('event_id', $locked->id)->delete();
                    $locked->forceFill([
                        'design_type' => 'cover',
                        'carousel_image' => null,
                        'carousel_title' => null,
                        'carousel_description' => null,
                    ]);
                } else {
                    EventCarousel::query()->where('event_id', $locked->id)->delete();
                    $locked->forceFill([
                        'design_type' => 'carousel',
                        'cover_image' => null,
                        'cover_title' => null,
                        'cover_description' => null,
                        'banner_image' => null,
                    ]);
                }
            }

            $colorPatch = array_filter([
                'media_shape' => $data['media_shape'] ?? null,
                'primary_color' => $data['primary_color'] ?? null,
                'page_background_color' => $data['page_background_color'] ?? null,
                'event_name_color' => $data['event_name_color'] ?? null,
                'tabs_text_color' => $data['tabs_text_color'] ?? null,
                'selected_tab_text_color' => $data['selected_tab_text_color'] ?? null,
            ], fn ($v) => $v !== null);

            if ($colorPatch !== []) {
                $locked->forceFill($colorPatch);
            }

            $locked->save();

            if (($data['theme_name'] ?? null) !== null) {
                EventWebsite::query()->updateOrInsert(
                    ['event_id' => $locked->id],
                    [
                        'theme' => (string) $data['theme_name'],
                        'theme_name' => (string) $data['theme_name'],
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }

            if (($colorPatch['primary_color'] ?? null) !== null) {
                EventWebsite::query()->where('event_id', $locked->id)->update([
                    'primary_color' => $colorPatch['primary_color'],
                ]);
            }

            return response()->json([
                'success' => true,
                'design_type' => $locked->design_type,
                'media_shape' => $locked->media_shape,
                'primary_color' => $locked->primary_color,
                'page_background_color' => $locked->page_background_color,
                'event_name_color' => $locked->event_name_color,
                'tabs_text_color' => $locked->tabs_text_color,
                'selected_tab_text_color' => $locked->selected_tab_text_color,
            ]);
        });
    }

    public function saveVisibleTabs(UpdateEventWebsiteTabsRequest $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        /** @var array<int, string> $tabs */
        $tabs = $request->validated('visible_tabs', []);
        $tabs = array_values(array_unique(array_map('strval', $tabs)));

        return DB::transaction(function () use ($event, $tabs): JsonResponse {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            /** @var EventWebsite $website */
            $website = EventWebsite::query()->firstOrCreate(['event_id' => $locked->id], ['theme' => 'classic']);
            $website->visible_tabs = $tabs;
            $website->save();

            return response()->json(['success' => true, 'visible_tabs' => $tabs]);
        });
    }

    public function saveTagline(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'tagline' => ['nullable', 'string', 'max:500'],
        ]);

        $event->forceFill([
            'tagline' => $data['tagline'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'tagline' => $event->tagline,
        ]);
    }

    public function saveSocialLink(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'platform' => ['required', 'string', Rule::in(['linkedin', 'facebook', 'x', 'email'])],
            'url' => ['nullable', 'string', 'max:2048'],
        ]);

        $platform = (string) $data['platform'];
        $url = isset($data['url']) ? trim((string) $data['url']) : '';
        $url = $url === '' ? null : $url;

        $links = is_array($event->social_links) ? $event->social_links : [];
        $links[$platform] = $url;

        $event->forceFill([
            'social_links' => $links,
        ])->save();

        return response()->json([
            'success' => true,
            'platform' => $platform,
            'url' => $url,
            'social_links' => $event->social_links,
        ]);
    }

    public function saveDescription(Request $request, Event $event)
    {
        $this->authorizeEventConfigure($event);

        $data = $request->validate([
            'description' => ['nullable', 'string'],
        ]);

        $description = $data['description'] ?? null;

        $event->forceFill([
            'description' => $description,
        ])->save();

        EventWebsite::query()->where('event_id', $event->id)->update([
            'about_content' => $description,
        ]);

        return response()->json([
            'success' => true,
        ]);
    }

    public function destroy(Request $request, Event $event): RedirectResponse|JsonResponse
    {
        $this->authorizeEventOwner($event);

        $name = $event->name;
        $event->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Event \"{$name}\" deleted.",
                'redirect' => route('organizer.events.index'),
            ]);
        }

        return redirect()
            ->route('organizer.events.index')
            ->with('toast_success', "Event \"{$name}\" deleted.");
    }
}
