<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * @var list<string>
     */
    private const STATUSES = [
        'draft',
        'pending_payment',
        'paid',
        'free',
        'expired',
        'cancelled',
        'refunded',
        'partially_refunded',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $eventId = trim((string) $request->query('event_id', ''));

        $query = Order::query()
            ->with([
                'event:id,name,slug',
                'buyer:id,email,first_name,last_name',
            ]);

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('orders.order_number', 'like', $like)
                    ->orWhere('orders.stripe_payment_intent_id', 'like', $like)
                    ->orWhereHas('buyer', function ($b) use ($like): void {
                        $b->where('email', 'like', $like)
                            ->orWhere('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like);
                    })
                    ->orWhereHas('event', function ($e) use ($like): void {
                        $e->where('name', 'like', $like)
                            ->orWhere('slug', 'like', $like);
                    });
            });
        }

        if (is_string($status) && in_array($status, self::STATUSES, true)) {
            $query->where('orders.status', $status);
        }

        if ($eventId !== '') {
            $query->where('orders.event_id', $eventId);
        }

        $orders = $query
            ->orderByDesc('orders.created_at')
            ->paginate(25)
            ->withQueryString();

        $eventsForFilter = Event::query()
            ->orderByDesc('starts_at')
            ->orderBy('name')
            ->limit(400)
            ->get(['id', 'name', 'slug']);

        return view('admin.orders.index', [
            'orders' => $orders,
            'q' => $q,
            'status' => is_string($status) ? $status : '',
            'eventId' => $eventId,
            'eventsForFilter' => $eventsForFilter,
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'event:id,name,slug,organizer_id',
            'buyer',
            'lines.ticketType',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }
}
