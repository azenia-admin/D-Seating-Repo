<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\OrganizerPermission;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Requests\Organizer\StoreEventRoleRequest;
use App\Http\Requests\Organizer\UpdateEventRoleRequest;
use App\Models\Event;
use App\Models\EventRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EventRoleController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function index(Event $event): View
    {
        $this->authorizeEventOwner($event);

        $roles = EventRole::query()
            ->where('event_id', $event->id)
            ->withCount('teamMembers')
            ->orderBy('name')
            ->get();

        return view('organizer.events.roles.index', compact('event', 'roles'));
    }

    public function create(Event $event): View
    {
        $this->authorizeEventOwner($event);

        $grouped = OrganizerPermission::grouped();

        return view('organizer.events.roles.create', compact('event', 'grouped'));
    }

    public function store(StoreEventRoleRequest $request, Event $event): RedirectResponse
    {
        $this->authorizeEventOwner($event);

        $data = $request->validated();

        EventRole::create([
            'event_id'    => $event->id,
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
        ]);

        return redirect()
            ->route('organizer.events.roles.index', $event)
            ->with('toast_success', __('Role created successfully.'));
    }

    public function edit(Event $event, EventRole $role): View
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $role->event_id !== (string) $event->id, 404);

        $grouped = OrganizerPermission::grouped();

        return view('organizer.events.roles.edit', compact('event', 'role', 'grouped'));
    }

    public function update(UpdateEventRoleRequest $request, Event $event, EventRole $role): RedirectResponse
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $role->event_id !== (string) $event->id, 404);

        $data = $request->validated();

        $role->update([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
        ]);

        return redirect()
            ->route('organizer.events.roles.index', $event)
            ->with('toast_success', __('Role updated successfully.'));
    }

    public function destroy(Event $event, EventRole $role): JsonResponse|RedirectResponse
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $role->event_id !== (string) $event->id, 404);

        $role->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => __('Role deleted.')]);
        }

        return redirect()
            ->route('organizer.events.roles.index', $event)
            ->with('toast_success', __('Role deleted.'));
    }
}
