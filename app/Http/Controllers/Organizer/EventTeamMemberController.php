<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\StoreEventTeamMemberRequest;
use App\Http\Requests\Organizer\UpdateEventTeamMemberRequest;
use App\Mail\EventTeamInvitationMail;
use App\Models\Event;
use App\Models\EventRole;
use App\Models\EventTeamMember;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventTeamMemberController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function create(Event $event): View
    {
        $this->authorizeEventOwner($event);

        $customRoles = $this->customRolesForEvent($event);

        return view('organizer.events.team-members.create', compact('event', 'customRoles'));
    }

    public function edit(Event $event, EventTeamMember $eventTeamMember): View
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $eventTeamMember->event_id !== (string) $event->id, 404);

        $customRoles = $this->customRolesForEvent($event);

        return view('organizer.events.team-members.edit', [
            'event' => $event,
            'member' => $eventTeamMember->loadMissing(['user', 'eventRole']),
            'customRoles' => $customRoles,
        ]);
    }

    public function update(UpdateEventTeamMemberRequest $request, Event $event, EventTeamMember $eventTeamMember): JsonResponse|RedirectResponse
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $eventTeamMember->event_id !== (string) $event->id, 404);

        $data = $request->validated();

        $didChangeEmail = false;
        $newEmail = null;

        DB::transaction(function () use ($eventTeamMember, $data, $event, &$didChangeEmail, &$newEmail): void {
            /** @var EventTeamMember $locked */
            $locked = EventTeamMember::query()
                ->whereKey($eventTeamMember->id)
                ->lockForUpdate()
                ->firstOrFail();

            $membership = $this->resolveMembershipRole($event, (string) $data['role']);
            $locked->role = $membership['role'];
            $locked->event_role_id = $membership['event_role_id'];

            // Only update invite-profile fields when member is still pending (before user accepts).
            if ($locked->accepted_at === null) {
                $requestedEmail = self::nullIfBlank($data['email'] ?? null);
                if ($requestedEmail !== null) {
                    $requestedEmail = EventTeamMember::normalizeInviteEmail($requestedEmail);
                }

                if ($requestedEmail !== null && strcasecmp((string) $requestedEmail, (string) $locked->invite_email) !== 0) {
                    $ownerEmail = EventTeamMember::normalizeInviteEmail((string) ($event->organizer?->email ?? ''));
                    if ($ownerEmail !== '' && strcasecmp($ownerEmail, (string) $requestedEmail) === 0) {
                        throw ValidationException::withMessages([
                            'email' => __('You cannot invite the event owner.'),
                        ]);
                    }

                    $exists = EventTeamMember::query()
                        ->where('event_id', $event->id)
                        ->whereRaw('LOWER(invite_email) = ?', [$requestedEmail])
                        ->where('id', '!=', $locked->id)
                        ->lockForUpdate()
                        ->exists();
                    if ($exists) {
                        throw ValidationException::withMessages([
                            'email' => __('This email is already on the team or has a pending invitation.'),
                        ]);
                    }

                    $locked->invite_email = $requestedEmail;
                    $locked->invite_token = Str::random(64);
                    $locked->invite_sent_at = now();
                    $didChangeEmail = true;
                    $newEmail = $requestedEmail;
                }

                $locked->invite_first_name = self::nullIfBlank($data['first_name'] ?? null);
                $locked->invite_last_name = self::nullIfBlank($data['last_name'] ?? null);
                $locked->invite_phone = self::nullIfBlank($data['phone'] ?? null);
                $locked->invite_title = self::nullIfBlank($data['title'] ?? null);
                $locked->invite_note = self::nullIfBlank($data['note'] ?? null);
            }

            $locked->save();
        });

        if ($didChangeEmail) {
            // Send a fresh invitation to the updated email.
            $fresh = EventTeamMember::query()->whereKey($eventTeamMember->id)->first();
            if ($fresh) {
                $this->sendInvitationMail($event, $fresh);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Team member updated.'),
                'redirect' => route('organizer.events.settings.team', ['event' => $event->id]),
            ]);
        }

        return redirect()
            ->route('organizer.events.settings.team', ['event' => $event->id])
            ->with('toast_success', __('Team member updated.'));
    }

    public function store(StoreEventTeamMemberRequest $request, Event $event): JsonResponse|RedirectResponse
    {
        $this->authorizeEventOwner($event);

        $email = EventTeamMember::normalizeInviteEmail($request->validated('email'));
        $firstName = trim((string) ($request->validated('first_name') ?? ''));
        $lastName = trim((string) ($request->validated('last_name') ?? ''));
        $phone = trim((string) ($request->validated('phone') ?? ''));
        $title = trim((string) ($request->validated('title') ?? ''));
        $note = trim((string) ($request->validated('note') ?? ''));
        if ($firstName === '') {
            $firstName = null;
        }
        if ($lastName === '') {
            $lastName = null;
        }
        if ($phone === '') {
            $phone = null;
        }
        if ($title === '') {
            $title = null;
        }
        if ($note === '') {
            $note = null;
        }

        $owner = $event->organizer;
        if (! $owner) {
            abort(500);
        }
        if (strcasecmp((string) $owner->email, $email) === 0) {
            throw ValidationException::withMessages([
                'email' => __('You cannot invite the event owner.'),
            ]);
        }

        $roleInput = (string) $request->validated('role');
        $membership = $this->resolveMembershipRole($event, $roleInput);

        $member = DB::transaction(function () use ($event, $email, $membership, $firstName, $lastName, $phone, $title, $note): EventTeamMember {
            /** @var EventTeamMember|null $existing */
            $existing = EventTeamMember::query()
                ->where('event_id', $event->id)
                ->whereRaw('LOWER(invite_email) = ?', [$email])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->isRevoked()) {
                    $token = Str::random(64);
                    $existing->fill([
                        'user_id' => null,
                        'role' => $membership['role'],
                        'event_role_id' => $membership['event_role_id'],
                        'invited_by' => auth()->id(),
                        'invite_token' => $token,
                        'invite_sent_at' => now(),
                        'accepted_at' => null,
                        'revoked_at' => null,
                        'invite_first_name' => $firstName,
                        'invite_last_name' => $lastName,
                        'invite_phone' => $phone,
                        'invite_title' => $title,
                        'invite_note' => $note,
                    ]);
                    $existing->save();

                    return $existing->fresh();
                }
                if ($existing->isPendingInvite()) {
                    throw ValidationException::withMessages([
                        'email' => __('This person has already been invited.'),
                    ]);
                }
                if ($existing->accepted_at !== null && ! $existing->isRevoked()) {
                    throw ValidationException::withMessages([
                        'email' => __('This person is already a team member.'),
                    ]);
                }
            }

            $token = Str::random(64);

            return EventTeamMember::create([
                'event_id' => $event->id,
                'user_id' => null,
                'role' => $membership['role'],
                'event_role_id' => $membership['event_role_id'],
                'invited_by' => auth()->id(),
                'invite_email' => $email,
                'invite_first_name' => $firstName,
                'invite_last_name' => $lastName,
                'invite_phone' => $phone,
                'invite_title' => $title,
                'invite_note' => $note,
                'invite_token' => $token,
                'invite_sent_at' => now(),
            ]);
        });

        $this->sendInvitationMail($event, $member);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Invitation sent.'),
                'redirect' => route('organizer.events.settings.team', ['event' => $event->id]),
                'member' => $this->memberToArray($member),
            ], 201);
        }

        return redirect()
            ->route('organizer.events.settings.team', ['event' => $event->id])
            ->with('toast_success', __('Invitation sent.'));
    }

    public function revoke(Event $event, EventTeamMember $eventTeamMember): JsonResponse
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $eventTeamMember->event_id !== (string) $event->id, 404);
        $eventTeamMember->revoked_at = now();
        $eventTeamMember->save();

        return response()->json(['message' => __('Access removed.')]);
    }

    public function resend(Event $event, EventTeamMember $eventTeamMember): JsonResponse
    {
        $this->authorizeEventOwner($event);
        abort_if((string) $eventTeamMember->event_id !== (string) $event->id, 404);
        if (! $eventTeamMember->isPendingInvite()) {
            throw ValidationException::withMessages([
                'email' => __('You can only resend pending invitations.'),
            ]);
        }
        $eventTeamMember->invite_token = Str::random(64);
        $eventTeamMember->invite_sent_at = now();
        $eventTeamMember->save();
        $this->sendInvitationMail($event, $eventTeamMember->fresh());

        return response()->json(['message' => __('Invitation resent.')]);
    }

    private static function nullIfBlank(mixed $v): ?string
    {
        $s = trim((string) ($v ?? ''));

        return $s === '' ? null : $s;
    }

    /**
     * @return Collection<int, EventRole>
     */
    private function customRolesForEvent(Event $event)
    {
        return EventRole::query()
            ->where('event_id', $event->id)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return array{role: string, event_role_id: ?string}
     */
    private function resolveMembershipRole(Event $event, string $input): array
    {
        if (in_array($input, EventTeamMember::ROLES, true)) {
            return [
                'role' => $input,
                'event_role_id' => null,
            ];
        }

        $custom = EventRole::query()
            ->where('event_id', $event->id)
            ->whereKey($input)
            ->firstOrFail();

        return [
            'role' => EventTeamMember::ROLE_STAFF,
            'event_role_id' => (string) $custom->id,
        ];
    }

    private function sendInvitationMail(Event $event, EventTeamMember $member): void
    {
        $url = URL::temporarySignedRoute(
            'event-team-invitation.show',
            now()->addDays(7),
            ['eventTeamMember' => $member->id],
        );
        Mail::to($member->invite_email)->send(new EventTeamInvitationMail($event, $member, $url));
    }

    /**
     * @return array<string, mixed>
     */
    private function memberToArray(EventTeamMember $member): array
    {
        $member->loadMissing(['user', 'eventRole']);

        return [
            'id' => $member->id,
            'invite_email' => $member->invite_email,
            'role' => $member->role,
            'event_role_id' => $member->event_role_id,
            'role_label' => $member->eventRole?->name,
            'status' => $member->isPendingInvite()
                ? 'pending'
                : ($member->isRevoked() ? 'revoked' : 'active'),
            'invite_sent_at' => $member->invite_sent_at?->toIso8601String(),
            'accepted_at' => $member->accepted_at?->toIso8601String(),
            'user' => $member->user
                ? [
                    'first_name' => $member->user->first_name,
                    'last_name' => $member->user->last_name,
                    'email' => $member->user->email,
                ]
                : null,
        ];
    }
}
