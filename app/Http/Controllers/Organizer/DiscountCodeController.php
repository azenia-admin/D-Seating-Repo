<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\DiscountCodeRequest;
use App\Models\DiscountCode;
use App\Models\Event;
use App\Models\TicketType;
use App\Services\DiscountCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscountCodeController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function __construct(private readonly DiscountCodeService $discounts) {}

    public function index(Event $event): RedirectResponse
    {
        $this->authorizeEventBrowseRegistrationPromoHub($event);

        return redirect()->route('organizer.events.registration.discountCodes', [
            'event' => $event->id,
            'tab' => 'discount',
        ]);
    }

    public function create(Event $event): View
    {
        $this->authorizeEventManageDiscountCodes($event);

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'visibility', 'is_active']);

        $code = new DiscountCode([
            'discount_type' => 'percent',
            'discount_value' => 10,
            'scope' => 'order',
            'is_active' => true,
        ]);

        return view('organizer.discount-codes.create', compact('event', 'code', 'ticketTypes'));
    }

    public function store(Event $event, DiscountCodeRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageDiscountCodes($event);

        $this->discounts->create($event, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Discount code created.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'discount']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'discount'])
            ->with('toast_success', 'Discount code created.');
    }

    public function edit(Event $event, DiscountCode $discountCode): View
    {
        $this->authorizeEventManageDiscountCodes($event);
        abort_if((string) $discountCode->event_id !== (string) $event->id, 404);

        $ticketTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'visibility', 'is_active']);

        return view('organizer.discount-codes.edit', [
            'event' => $event,
            'code' => $discountCode,
            'ticketTypes' => $ticketTypes,
        ]);
    }

    public function update(Event $event, DiscountCode $discountCode, DiscountCodeRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageDiscountCodes($event);
        abort_if((string) $discountCode->event_id !== (string) $event->id, 404);

        $this->discounts->update($discountCode, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Discount code updated.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'discount']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'discount'])
            ->with('toast_success', 'Discount code updated.');
    }

    public function destroy(Request $request, Event $event, DiscountCode $discountCode): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageDiscountCodes($event);
        abort_if((string) $discountCode->event_id !== (string) $event->id, 404);

        $discountCode->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Discount code deleted.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'discount']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'discount'])
            ->with('toast_success', 'Discount code deleted.');
    }
}
