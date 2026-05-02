<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventTeamMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EventTeamInvitationController extends Controller
{
    public function show(Request $request, EventTeamMember $eventTeamMember): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403);
        }

        $eventTeamMember->load('event');

        if ($eventTeamMember->isRevoked()) {
            return view('event-team-invitation.invalid', ['reason' => 'revoked']);
        }

        if ($eventTeamMember->accepted_at) {
            return redirect()
                ->route('organizer.events.index')
                ->with('toast_success', __('You are already on this team.'));
        }

        if (! Auth::check()) {
            $inviteEmail = EventTeamMember::normalizeInviteEmail((string) ($eventTeamMember->invite_email ?? ''));
            if ($inviteEmail === '') {
                abort(404);
            }

            $existingUser = User::query()
                ->whereRaw('LOWER(email) = ?', [$inviteEmail])
                ->exists();

            if ($existingUser) {
                session()->put('url.intended', $request->fullUrl());

                return redirect()
                    ->route('login')
                    ->with('status', __('You already have an account for this email. Sign in with your existing password to accept the invitation — you do not need to create a new password.'));
            }

            $setupActionUrl = URL::temporarySignedRoute(
                'event-team-invitation.setup-account',
                now()->addDays(7),
                ['eventTeamMember' => $eventTeamMember->id],
            );

            return view('event-team-invitation.setup-account', [
                'eventTeamMember' => $eventTeamMember,
                'event' => $eventTeamMember->event,
                'setupActionUrl' => $setupActionUrl,
            ]);
        }

        $user = Auth::user();
        $userEmail = strtolower(trim((string) ($user?->email ?? '')));
        $inviteEmail = strtolower(trim((string) ($eventTeamMember->invite_email ?? '')));
        if ($userEmail === '' || $inviteEmail === '' || strcasecmp($userEmail, $inviteEmail) !== 0) {
            session()->put('url.intended', $request->fullUrl());

            return view('event-team-invitation.wrong-account', [
                'eventTeamMember' => $eventTeamMember,
                'inviteEmail' => $eventTeamMember->invite_email,
                'currentEmail' => $userEmail,
            ]);
        }

        return view('event-team-invitation.confirm', [
            'eventTeamMember' => $eventTeamMember,
            'event' => $eventTeamMember->event,
        ]);
    }

    public function setupAccount(Request $request, EventTeamMember $eventTeamMember): RedirectResponse|View
    {
        if (! $request->hasValidSignature()) {
            abort(403);
        }

        if (Auth::check()) {
            return redirect()
                ->route('organizer.dashboard')
                ->with('toast_warning', __('You are already signed in. Use Accept invitation from the invitation page, or sign out first.'));
        }

        $eventTeamMember->loadMissing('event');

        if ($eventTeamMember->isRevoked()) {
            return view('event-team-invitation.invalid', ['reason' => 'revoked']);
        }

        if ($eventTeamMember->accepted_at !== null) {
            return redirect()
                ->route('organizer.events.index')
                ->with('toast_success', __('You are already on this team.'));
        }

        $inviteEmail = EventTeamMember::normalizeInviteEmail((string) ($eventTeamMember->invite_email ?? ''));
        if ($inviteEmail === '') {
            abort(404);
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$inviteEmail])->exists()) {
            session()->put('url.intended', URL::temporarySignedRoute(
                'event-team-invitation.show',
                now()->addDays(7),
                ['eventTeamMember' => $eventTeamMember->id],
            ));

            return redirect()
                ->route('login')
                ->with('status', __('You already have an account for this email. Sign in with your existing password to accept the invitation — you do not need to create a new password.'));
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $redirect = DB::transaction(function () use ($request, $eventTeamMember, $validated, $inviteEmail): RedirectResponse {
            /** @var EventTeamMember $m */
            $m = EventTeamMember::query()
                ->whereKey($eventTeamMember->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($m->isRevoked()) {
                return redirect()
                    ->route('login')
                    ->with('toast_error', __('This invitation is no longer valid.'));
            }

            if ($m->accepted_at !== null) {
                return redirect()
                    ->route('organizer.events.index')
                    ->with('toast_success', __('You are already on this team.'));
            }

            if (User::query()->whereRaw('LOWER(email) = ?', [$inviteEmail])->exists()) {
                session()->put('url.intended', URL::temporarySignedRoute(
                    'event-team-invitation.show',
                    now()->addDays(7),
                    ['eventTeamMember' => $m->id],
                ));

                return redirect()
                    ->route('login')
                    ->with('status', __('You already have an account for this email. Sign in with your existing password to accept the invitation — you do not need to create a new password.'));
            }

            $user = User::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $inviteEmail,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
            ]);

            $m->user_id = $user->id;
            $m->accepted_at = now();
            $m->invite_token = null;
            $m->save();

            Auth::login($user);
            $request->session()->regenerate();

            return $this->redirectAfterJoiningEventTeam($m, $user)
                ->with('toast_success', __('Welcome to the team.'));
        });

        return $redirect;
    }

    public function accept(Request $request, EventTeamMember $eventTeamMember): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $userEmail = strtolower(trim((string) ($user->email ?? '')));
        $inviteEmail = strtolower(trim((string) ($eventTeamMember->invite_email ?? '')));
        abort_if($userEmail === '' || $inviteEmail === '' || strcasecmp($userEmail, $inviteEmail) !== 0, 403);

        $redirect = DB::transaction(function () use ($eventTeamMember, $user): RedirectResponse {
            /** @var EventTeamMember $m */
            $m = EventTeamMember::query()
                ->whereKey($eventTeamMember->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($m->isRevoked()) {
                return redirect()
                    ->route('organizer.events.index')
                    ->with('toast_error', __('This invitation is no longer valid.'));
            }

            if ($m->accepted_at !== null) {
                return $this->redirectAfterJoiningEventTeam($m, $user)
                    ->with('toast_success', __('You are already on this team.'));
            }

            /** @var User|null $account */
            $account = User::query()->whereKey($user->id)->lockForUpdate()->first();
            if ($account !== null && $account->email_verified_at === null) {
                $account->email_verified_at = now();
                $account->save();
            }

            $m->user_id = $user->id;
            $m->accepted_at = now();
            $m->invite_token = null;
            $m->save();

            return $this->redirectAfterJoiningEventTeam($m, $user)
                ->with('toast_success', __('Welcome to the team.'));
        });

        return $redirect;
    }

    private function redirectAfterJoiningEventTeam(EventTeamMember $m, User $user): RedirectResponse
    {
        $event = Event::query()->find($m->event_id);
        if (! $event instanceof Event) {
            return redirect()->route('organizer.events.index');
        }

        $gate = Gate::forUser($user);

        if ($gate->allows('viewOrders', $event)) {
            return redirect()->route('organizer.events.attendees.orders', $event);
        }

        if ($gate->allows('checkInAttendees', $event)) {
            return redirect()->route('organizer.events.attendees.checkin', $event);
        }

        if ($gate->allows('addManualAttendees', $event)) {
            return redirect()->route('organizer.events.attendees.add', $event);
        }

        if ($gate->allows('browseAttendeeManagement', $event)) {
            return redirect()->route('organizer.events.attendees.management', $event);
        }

        if ($gate->allows('browseEventSetup', $event)) {
            return redirect()->route('organizer.events.edit', $event);
        }

        if ($gate->allows('browseRegistrationPromoHub', $event)) {
            return redirect()->route('organizer.events.registration.discountCodes', $event);
        }

        if ($gate->allows('browseEmailTemplates', $event)) {
            return redirect()->route('organizer.events.registration.confirmation', $event);
        }

        if ($gate->allows('viewOrganizerDashboard', $event)) {
            return redirect()->route('organizer.dashboard');
        }

        if ($gate->allows('viewEventAnalytics', $event)) {
            return redirect()->route('organizer.analytics');
        }

        return redirect()->route('organizer.events.index');
    }
}
