<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\DiscountCode;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\TicketType;
use App\Models\User;
use App\Models\VenueSeat;
use App\Services\CheckoutConfirmationMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OrderController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function allOrders(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $userId = (string) $user->id;
        $status = $request->string('status')->toString();
        $q = $request->string('q')->toString();

        $events = Event::query()
            ->where(function ($q) use ($userId): void {
                $q->where('organizer_id', $userId)
                    ->orWhereIn('id', function ($sub) use ($userId): void {
                        $sub->select('event_id')
                            ->from('event_team_members')
                            ->where('user_id', $userId)
                            ->whereNotNull('accepted_at')
                            ->whereNull('revoked_at');
                    });
            })
            ->get(['id', 'organizer_id']);

        if ($events->isNotEmpty()) {
            $allowed = false;
            foreach ($events as $event) {
                if (Gate::forUser($user)->allows('viewOrders', $event)) {
                    $allowed = true;
                    break;
                }
            }
            abort_unless($allowed, 403);
        }

        $eventIds = $events->pluck('id');

        $query = Order::query()
            ->whereIn('event_id', $eventIds)
            ->with(['buyer', 'event'])
            ->orderByDesc('created_at');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('order_number', 'like', "%{$q}%")
                    ->orWhere('qr_code', 'like', "%{$q}%");
            });
        }

        $orders = $query->paginate(25)->withQueryString();

        return view('organizer.orders.all', [
            'orders' => $orders,
            'filters' => ['status' => $status, 'q' => $q],
        ]);
    }

    public function index(Event $event, Request $request): View
    {
        $this->authorizeEventViewOrders($event);

        $status = $request->string('status')->toString();
        $q = $request->string('q')->toString();

        $query = Order::query()
            ->where('event_id', $event->id)
            ->with('buyer')
            ->orderByDesc('created_at');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('order_number', 'like', "%{$q}%")
                    ->orWhere('qr_code', 'like', "%{$q}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('organizer.orders.index', [
            'event' => $event,
            'orders' => $orders,
            'filters' => [
                'status' => $status,
                'q' => $q,
            ],
        ]);
    }

    public function markPaid(Event $event, Order $order, Request $request, CheckoutConfirmationMailService $checkoutMails): RedirectResponse|JsonResponse
    {
        $this->authorizeEventMarkOrderPaid($event);
        abort_if((string) $order->event_id !== (string) $event->id, 404);

        try {
            $markedPaid = false;

            DB::transaction(function () use ($event, $order, &$markedPaid): void {
                /** @var Order|null $locked */
                $locked = Order::query()
                    ->whereKey($order->id)
                    ->where('event_id', $event->id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked) {
                    abort(404);
                }

                if (in_array($locked->status, ['paid', 'free'], true)) {
                    return;
                }

                if (in_array($locked->status, ['cancelled', 'expired', 'refunded', 'partially_refunded'], true)) {
                    throw new HttpException(422, 'This order cannot be marked as paid.');
                }

                $lines = OrderLine::query()
                    ->where('order_id', $locked->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get(['id', 'ticket_type_id', 'seat_id']);

                $seatIds = $lines->pluck('seat_id')->filter()->values()->all();
                if (! empty($seatIds)) {
                    // Convert offline holds to sold (do not touch already sold seats).
                    VenueSeat::query()
                        ->whereIn('id', $seatIds)
                        ->whereIn('status', ['held_offline', 'held_online'])
                        ->update(['status' => 'sold', 'held_until' => null]);
                }

                // Inventory: held → sold
                $counts = $lines
                    ->groupBy('ticket_type_id')
                    ->map(fn ($g) => $g->count());

                foreach ($counts as $ttId => $qty) {
                    $ttId = (string) $ttId;
                    $qty = (int) $qty;
                    if ($ttId === '' || $qty < 1) {
                        continue;
                    }

                    TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey($ttId)
                        ->increment('quantity_sold', $qty);

                    TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey($ttId)
                        ->update([
                            // MySQL UNSIGNED underflow protection.
                            'quantity_held' => DB::raw('CASE WHEN quantity_held >= '.(int) $qty.' THEN quantity_held - '.(int) $qty.' ELSE 0 END'),
                        ]);
                }

                $locked->update([
                    'status' => 'paid',
                    'payment_method' => $locked->payment_method ?? 'cash',
                    'amount_paid_cents' => $locked->total_cents,
                    'expires_at' => null,
                ]);

                $markedPaid = true;

                // Discount usage tracking: count once when transitioning to paid.
                if ($locked->discount_code_id) {
                    DiscountCode::query()
                        ->whereKey($locked->discount_code_id)
                        ->where('event_id', $event->id)
                        ->lockForUpdate()
                        ->increment('times_used');
                }
            });

            if ($markedPaid) {
                $fresh = Order::query()
                    ->whereKey($order->id)
                    ->with(['buyer', 'event', 'lines.ticketType', 'lines.seat'])
                    ->first();
                if ($fresh) {
                    $checkoutMails->sendCheckoutEmails($fresh);
                }
            }
        } catch (HttpException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
            }

            return redirect()
                ->back()
                ->with('toast_error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Could not mark this order as paid.'], 500);
            }

            return redirect()
                ->back()
                ->with('toast_error', 'Could not mark this order as paid.');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Order marked as paid.']);
        }

        return redirect()
            ->back()
            ->with('toast_success', 'Order marked as paid.');
    }

    public function exportCsv(Event $event, Request $request)
    {
        $this->authorizeEventExportOrders($event);

        $status = $request->string('status')->toString();
        $q = $request->string('q')->toString();

        $query = Order::query()
            ->where('event_id', $event->id)
            ->with('buyer')
            ->orderByDesc('created_at');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('order_number', 'like', "%{$q}%")
                    ->orWhere('qr_code', 'like', "%{$q}%");
            });
        }

        $rows = $query->get();

        $filename = 'orders-'.$event->slug.'.csv';
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, ['order_number', 'status', 'payment_method', 'total_cents', 'buyer_email', 'created_at']);
        foreach ($rows as $o) {
            fputcsv($handle, [
                $o->order_number,
                $o->status,
                $o->payment_method,
                $o->total_cents,
                $o->buyer?->email,
                optional($o->created_at)->toDateTimeString(),
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return Response::make($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
