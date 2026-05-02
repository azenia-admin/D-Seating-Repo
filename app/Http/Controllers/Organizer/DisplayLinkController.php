<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\EventDisplayLinkRequest;
use App\Http\Requests\Organizer\SendDisplayLinkEmailRequest;
use App\Mail\DisplayLinkSharedMail;
use App\Models\Event;
use App\Models\EventDisplayLink;
use App\Models\TicketType;
use App\Services\EventDisplayLinkService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class DisplayLinkController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function __construct(private readonly EventDisplayLinkService $displayLinks) {}

    /**
     * Limited links surface invite-only ticket types. Hidden types use access codes on the public event page.
     * When editing, currently allowed types remain selectable so legacy links can be corrected.
     *
     * @return Collection<int, TicketType>
     */
    private function ticketTypesForDisplayLink(Event $event, array $alwaysIncludeIds = [])
    {
        $alwaysIncludeIds = array_values(array_filter($alwaysIncludeIds, fn ($id) => is_string($id) && $id !== ''));

        return TicketType::query()
            ->forEvent((string) $event->id)
            ->where(function ($q) use ($alwaysIncludeIds) {
                $q->where('visibility', 'invite_only');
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
        $this->authorizeEventManageDisplayLinks($event);

        $ticketTypes = $this->ticketTypesForDisplayLink($event, []);

        $link = new EventDisplayLink([
            'is_active' => true,
        ]);

        return view('organizer.display-links.create', compact('event', 'link', 'ticketTypes'));
    }

    public function store(Event $event, EventDisplayLinkRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageDisplayLinks($event);

        $this->displayLinks->create($event, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Limited display link created.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'display']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'display'])
            ->with('toast_success', __('Limited display link created.'));
    }

    public function edit(Event $event, EventDisplayLink $display_link): View
    {
        $this->authorizeEventManageDisplayLinks($event);
        abort_if((string) $display_link->event_id !== (string) $event->id, 404);

        $currentAllowed = array_values(array_filter(array_map('strval', (array) ($display_link->allowed_ticket_type_ids ?? []))));
        $ticketTypes = $this->ticketTypesForDisplayLink($event, $currentAllowed);

        return view('organizer.display-links.edit', [
            'event' => $event,
            'link' => $display_link,
            'ticketTypes' => $ticketTypes,
        ]);
    }

    public function update(Event $event, EventDisplayLink $display_link, EventDisplayLinkRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageDisplayLinks($event);
        abort_if((string) $display_link->event_id !== (string) $event->id, 404);

        $this->displayLinks->update($display_link, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Limited display link updated.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'display']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'display'])
            ->with('toast_success', __('Limited display link updated.'));
    }

    public function sendEmail(
        SendDisplayLinkEmailRequest $request,
        Event $event,
        EventDisplayLink $display_link,
    ): JsonResponse {
        $this->authorizeEventManageDisplayLinks($event);
        abort_if((string) $display_link->event_id !== (string) $event->id, 404);

        $slug = trim((string) ($event->slug ?? ''));
        if ($slug === '') {
            return response()->json([
                'message' => __('This event does not have a public URL yet. Set a slug on the event before sharing display links.'),
            ], 422);
        }

        $publicUrl = route('public.event.show', ['slug' => $slug]).'?dl='.rawurlencode((string) $display_link->token);

        try {
            Mail::to((string) $request->validated('email'))->send(
                new DisplayLinkSharedMail($event, $display_link, $publicUrl),
            );
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('Email could not be sent. Check your mail configuration and try again.'),
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => __('Link sent.'),
        ]);
    }

    public function destroy(Request $request, Event $event, EventDisplayLink $display_link): RedirectResponse|JsonResponse
    {
        $this->authorizeEventManageDisplayLinks($event);
        abort_if((string) $display_link->event_id !== (string) $event->id, 404);

        $display_link->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Limited display link deleted.'),
                'redirect' => route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'display']),
            ]);
        }

        return redirect()
            ->route('organizer.events.registration.discountCodes', ['event' => $event->id, 'tab' => 'display'])
            ->with('toast_success', __('Limited display link deleted.'));
    }
}
