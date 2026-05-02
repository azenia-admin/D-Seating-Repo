<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessCode;
use App\Models\AuditLog;
use App\Models\DiscountCode;
use App\Models\Event;
use App\Models\Order;
use App\Models\Session;
use App\Models\Speaker;
use App\Models\TicketType;
use App\Services\EventPublishReadinessService;
use App\Services\EventService;
use App\Services\EventValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        private readonly EventValidationService $eventValidator,
        private readonly EventPublishReadinessService $publishReadiness,
        private readonly EventService $events,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $orderAgg = Order::query()
            ->select([
                'event_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw("SUM(CASE WHEN status in ('paid','free','partially_refunded') THEN total_cents ELSE 0 END) as gross_cents"),
                DB::raw('MAX(created_at) as last_order_at'),
            ])
            ->groupBy('event_id');

        $events = Event::query()
            ->select([
                'events.*',
                'users.email as organizer_email',
                'users.first_name as organizer_first_name',
                'users.last_name as organizer_last_name',
            ])
            ->leftJoin('users', 'users.id', '=', 'events.organizer_id')
            ->leftJoinSub($orderAgg, 'order_agg', function ($join): void {
                $join->on('order_agg.event_id', '=', 'events.id');
            })
            ->addSelect([
                DB::raw('COALESCE(order_agg.orders_count, 0) as orders_count'),
                DB::raw('COALESCE(order_agg.gross_cents, 0) as gross_cents'),
                'order_agg.last_order_at',
            ])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('events.name', 'like', '%'.$q.'%')
                        ->orWhere('events.slug', 'like', '%'.$q.'%')
                        ->orWhere('users.email', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('events.created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.events.index', [
            'events' => $events,
            'q' => $q,
        ]);
    }

    public function show(Event $event): View
    {
        $event->loadMissing(['website', 'setting', 'venueLayout']);

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $discountCodes = DiscountCode::query()
            ->where('event_id', $event->id)
            ->orderByDesc('created_at')
            ->get();

        $accessCodes = AccessCode::query()
            ->where('event_id', $event->id)
            ->orderByDesc('created_at')
            ->get();

        $sessions = class_exists(Session::class)
            ? Session::query()->where('event_id', $event->id)->orderBy('sort_order')->orderBy('starts_at')->get()
            : collect();

        $speakers = class_exists(Speaker::class)
            ? Speaker::query()->where('event_id', $event->id)->orderBy('sort_order')->orderBy('last_name')->orderBy('first_name')->get()
            : collect();

        $orders = Order::query()
            ->where('event_id', $event->id)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get(['id', 'order_number', 'status', 'total_cents', 'amount_paid_cents', 'created_at', 'buyer_id', 'qr_code', 'checkin_count']);

        $orderCounts = Order::query()
            ->selectRaw('status, COUNT(*) as qty')
            ->where('event_id', $event->id)
            ->groupBy('status')
            ->pluck('qty', 'status')
            ->all();

        $audit = AuditLog::query()
            ->where('event_id', $event->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'event_name', 'auditable_type', 'auditable_id', 'user_id', 'created_at']);

        $eventForPublish = $event->fresh() ?? $event;
        $publishValidationErrors = $this->eventValidator->validateBeforePublish($eventForPublish);
        $publishReadiness = $this->publishReadiness->evaluate($eventForPublish);

        return view('admin.events.show', [
            'event' => $event,
            'ticketTypes' => $ticketTypes,
            'discountCodes' => $discountCodes,
            'accessCodes' => $accessCodes,
            'sessions' => $sessions,
            'speakers' => $speakers,
            'orders' => $orders,
            'orderCounts' => $orderCounts,
            'audit' => $audit,
            'publishReadiness' => $publishReadiness,
            'publishValidationErrors' => $publishValidationErrors,
        ]);
    }

    public function publish(Event $event): RedirectResponse
    {
        $event = $event->fresh() ?? $event;

        if (in_array($event->status, ['cancelled', 'ended'], true)) {
            return redirect()
                ->route('admin.events.show', $event)
                ->with('toast_error', __('Cannot publish an event that is cancelled or ended.'));
        }

        // Same rules as organizer `EventController::publish` / dashboard Publish (EventValidationService).
        $errors = $this->eventValidator->validateBeforePublish($event);
        if (count($errors) > 0) {
            return redirect()
                ->route('admin.events.show', $event)
                ->withErrors(['publish' => $errors])
                ->with('toast_error', __('Publish checks failed. Resolve the same items required on the organizer dashboard, then try again.'));
        }

        $this->events->publishEvent($event);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('toast_success', __('Event published.'));
    }

    public function unpublish(Event $event): RedirectResponse
    {
        if ($event->status !== 'published') {
            return redirect()
                ->route('admin.events.show', $event)
                ->with('toast_error', __('Only a published event can be moved back to draft.'));
        }

        $this->events->unpublishEvent($event);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('toast_success', __('Event unpublished (draft). Public listing and checkout are no longer available.'));
    }
}
