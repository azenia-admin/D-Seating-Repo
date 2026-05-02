<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function index(Event $event): View
    {
        $this->authorizeEventBrowseSessions($event);

        $sessions = Session::query()
            ->where('event_id', $event->id)
            ->orderBy('starts_at')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('events.sessions.index', compact('event', 'sessions'));
    }

    public function create(Event $event): View
    {
        $this->authorizeEventManageSessions($event);

        $session = new Session([
            'status' => 'draft',
            'session_type' => 'regular',
            'is_bookmarkable' => true,
            'requires_rsvp' => false,
            'sort_order' => 0,
        ]);

        return view('events.sessions.create', compact('event', 'session'));
    }

    public function store(Event $event, Request $request): RedirectResponse
    {
        $this->authorizeEventManageSessions($event);

        $data = $this->validatePayload($request);

        $session = Session::create([
            'event_id' => $event->id,
            ...$data,
        ]);

        return redirect()
            ->route('events.sessions.index', $event)
            ->with('toast_success', "Session \"{$session->title}\" created.");
    }

    public function edit(Event $event, Session $session): View
    {
        $this->authorizeEventManageSessions($event);
        abort_if($session->event_id !== $event->id, 404);

        return view('events.sessions.edit', compact('event', 'session'));
    }

    public function update(Event $event, Session $session, Request $request): RedirectResponse
    {
        $this->authorizeEventManageSessions($event);
        abort_if($session->event_id !== $event->id, 404);

        $data = $this->validatePayload($request);

        $session->update($data);

        return redirect()
            ->route('events.sessions.index', $event)
            ->with('toast_success', "Session \"{$session->title}\" updated.");
    }

    public function destroy(Event $event, Session $session): RedirectResponse
    {
        $this->authorizeEventManageSessions($event);
        abort_if($session->event_id !== $event->id, 404);

        $title = (string) $session->title;
        $session->delete();

        return redirect()
            ->route('events.sessions.index', $event)
            ->with('toast_success', "Session \"{$title}\" deleted.");
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'room' => ['nullable', 'string', 'max:150'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'session_type' => ['nullable', 'in:keynote,main_stage,workshop,panel,networking,break,other,regular'],
            'status' => ['required', 'in:draft,published,cancelled'],
            'is_bookmarkable' => ['nullable', 'boolean'],
            'requires_rsvp' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        return [
            ...$validated,
            // Prefer request->boolean: unchecked checkbox + hidden "0" yields string "0", and (bool)"0" is true in PHP.
            'is_bookmarkable' => $request->boolean('is_bookmarkable'),
            'requires_rsvp' => $request->boolean('requires_rsvp'),
        ];
    }
}

