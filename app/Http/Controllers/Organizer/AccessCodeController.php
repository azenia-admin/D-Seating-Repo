<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\AccessCodeRequest;
use App\Models\AccessCode;
use App\Models\Event;
use App\Models\TicketType;
use App\Services\AccessCodeService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccessCodeController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function __construct(private readonly AccessCodeService $accessCodes) {}

    /**
     * Access codes unlock hidden ticket types only (not listed on the public page until the buyer enters a code).
     * Invite-only types belong on limited display links instead.
     * When editing, current unlock targets stay selectable so legacy rows can be corrected.
     *
     * @return Collection<int, TicketType>
     */
    private function ticketTypesForAccessCodeUnlock(Event $event, array $alwaysIncludeIds = [])
    {
        $alwaysIncludeIds = array_values(array_filter($alwaysIncludeIds, fn ($id) => is_string($id) && $id !== ''));

        return TicketType::query()
            ->forEvent((string) $event->id)
            ->where(function ($q) use ($alwaysIncludeIds) {
                $q->where('visibility', 'hidden');
                if ($alwaysIncludeIds !== []) {
                    $q->orWhereIn('id', $alwaysIncludeIds);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'visibility', 'is_active']);
    }

    public function create(Event $event): View
    {
        $this->authorizeEventManageAccessCodes($event);

        $oldUnlocks = array_values(array_filter(array_map('strval', (array) (old('unlocks_ticket_type_ids') ?? []))));
        $ticketTypes = $this->ticketTypesForAccessCodeUnlock($event, $oldUnlocks);
        $hasAnyTicketTypes = TicketType::query()->forEvent((string) $event->id)->exists();

        $accessCode = new AccessCode([
            'is_active' => true,
        ]);

        return view('organizer.access-codes.create', compact('event', 'accessCode', 'ticketTypes', 'hasAnyTicketTypes'));
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $t = trim($value);

        return $t === '' ? null : $t;
    }

    public function store(Event $event, AccessCodeRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageAccessCodes($event);

        $this->accessCodes->create($event, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Access code created.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'access']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'access'])
            ->with('toast_success', __('Access code created.'));
    }

    public function edit(Event $event, AccessCode $accessCode): View
    {
        $this->authorizeEventManageAccessCodes($event);
        abort_if((string) $accessCode->event_id !== (string) $event->id, 404);

        $currentUnlockIds = array_values(array_filter(array_map('strval', (array) ($accessCode->unlocks_ticket_type_ids ?? []))));
        $ticketTypes = $this->ticketTypesForAccessCodeUnlock($event, $currentUnlockIds);

        return view('organizer.access-codes.edit', [
            'event' => $event,
            'accessCode' => $accessCode,
            'ticketTypes' => $ticketTypes,
        ]);
    }

    public function update(Event $event, AccessCode $accessCode, AccessCodeRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageAccessCodes($event);
        abort_if((string) $accessCode->event_id !== (string) $event->id, 404);

        $this->accessCodes->update($accessCode, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Access code updated.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'access']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'access'])
            ->with('toast_success', __('Access code updated.'));
    }

    public function destroy(Request $request, Event $event, AccessCode $accessCode): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageAccessCodes($event);
        abort_if((string) $accessCode->event_id !== (string) $event->id, 404);

        $accessCode->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Access code deleted.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'access']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'access'])
            ->with('toast_success', __('Access code deleted.'));
    }
}
