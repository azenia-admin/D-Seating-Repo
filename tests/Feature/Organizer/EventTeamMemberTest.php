<?php

use App\Enums\OrganizerPermission;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\EventRole;
use App\Models\EventTeamMember;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
    $this->withoutVite();
});

test('owner can invite a team member', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $response = $this->actingAs($owner)->postJson(route('organizer.events.team-members.store', $event), [
        'email' => 'staff@example.com',
        'first_name' => 'Staff',
        'last_name' => 'Member',
        'role' => EventTeamMember::ROLE_STAFF,
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('event_team_members', [
        'event_id' => $event->id,
        'invite_email' => 'staff@example.com',
        'role' => EventTeamMember::ROLE_STAFF,
        'event_role_id' => null,
    ]);
});

test('owner can invite using a custom event role', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);
    $customRole = EventRole::query()->create([
        'event_id' => $event->id,
        'name' => 'Check-in only',
        'description' => null,
        'permissions' => [OrganizerPermission::ATTENDEES_CHECKIN],
    ]);

    $response = $this->actingAs($owner)->postJson(route('organizer.events.team-members.store', $event), [
        'email' => 'custom-role@example.com',
        'first_name' => 'Riley',
        'last_name' => 'Patel',
        'role' => $customRole->id,
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('event_team_members', [
        'event_id' => $event->id,
        'invite_email' => 'custom-role@example.com',
        'role' => EventTeamMember::ROLE_STAFF,
        'event_role_id' => $customRole->id,
    ]);
});

test('cannot invite the event owner email', function () {
    Mail::fake();

    $owner = User::factory()->create(['email' => 'owner@example.com']);
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $response = $this->actingAs($owner)->postJson(route('organizer.events.team-members.store', $event), [
        'email' => 'owner@example.com',
        'role' => EventTeamMember::ROLE_STAFF,
    ]);

    $response->assertUnprocessable();
});

test('staff cannot manage team settings page', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('organizer.events.settings.team', $event))
        ->assertForbidden();
});

test('staff can access attendee orders for the event', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('organizer.events.attendees.orders', $event))
        ->assertOk();
});

test('event owner sees ticket type management actions on listing', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $this->actingAs($owner)
        ->get(route('events.ticket-types.index', $event))
        ->assertOk()
        ->assertSee('+ Add Ticket Type', false);
});

test('event admin sees ticket type management actions on listing', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $admin->id,
        'role' => EventTeamMember::ROLE_EVENT_ADMIN,
        'invite_email' => strtolower($admin->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('events.ticket-types.index', $event))
        ->assertOk()
        ->assertSee('+ Add Ticket Type', false);
});

test('staff can view ticket types index read-only', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('events.ticket-types.index', $event))
        ->assertOk()
        ->assertSee(__('View-only: you can review ticket types. Someone with ticket management access can add or change them.'), false)
        ->assertDontSee('+ Add Ticket Type', false);
});

test('staff can view registration promo hub read-only', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('organizer.events.registration.discountCodes', $event))
        ->assertOk()
        ->assertSee('View-only: you can review the lists below.', false);
});

test('staff can view confirmation email templates read-only', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('organizer.events.registration.confirmation', $event))
        ->assertOk()
        ->assertSee('View-only: you can read these templates', false);
});

test('staff cannot save email templates', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $type = EmailTemplate::TYPE_ORDER_CONFIRMATION;

    $this->actingAs($staff)
        ->patch(route('organizer.events.registration.email-templates.update', ['event' => $event, 'type' => $type]), [
            "subject_{$type}" => 'Hello',
            "body_html_{$type}" => '<p>Body</p>',
            "is_active_{$type}" => 1,
        ])
        ->assertForbidden();
});

test('staff cannot open discount code create form', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('organizer.events.discount-codes.create', ['event' => $event]))
        ->assertForbidden();
});

test('staff cannot open ticket type create form', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('events.ticket-types.create', $event))
        ->assertForbidden();
});

test('event admin can open ticket type create form', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $admin->id,
        'role' => EventTeamMember::ROLE_EVENT_ADMIN,
        'invite_email' => strtolower($admin->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('events.ticket-types.create', $event))
        ->assertOk();
});

test('signed invitation link can be shown to matching user', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create(['email' => 'join@example.com']);
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $member = EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => 'join@example.com',
        'invite_token' => 'secret',
        'invite_sent_at' => now(),
    ]);

    $url = URL::temporarySignedRoute(
        'event-team-invitation.show',
        now()->addDay(),
        ['eventTeamMember' => $member->id],
    );

    $this->actingAs($invitee)->get($url)->assertOk();
});

test('signed invitation redirects existing user to login', function () {
    User::factory()->create(['email' => 'has-account@example.com']);

    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $member = EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => 'has-account@example.com',
        'invite_token' => 'secret',
        'invite_sent_at' => now(),
    ]);

    $url = URL::temporarySignedRoute(
        'event-team-invitation.show',
        now()->addDay(),
        ['eventTeamMember' => $member->id],
    );

    $this->get($url)->assertRedirect(route('login'));
});

test('setup account post skips validation when user already exists', function () {
    User::factory()->create(['email' => 'exists-setup@example.com']);

    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $member = EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => 'exists-setup@example.com',
        'invite_token' => 'secret',
        'invite_sent_at' => now(),
    ]);

    $setupUrl = URL::temporarySignedRoute(
        'event-team-invitation.setup-account',
        now()->addDay(),
        ['eventTeamMember' => $member->id],
    );

    $this->post($setupUrl, [])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');
});

test('signed invitation shows setup form for new email', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $member = EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => 'brand-new@example.com',
        'invite_token' => 'secret',
        'invite_sent_at' => now(),
        'invite_first_name' => 'Invited',
        'invite_last_name' => 'Person',
    ]);

    $url = URL::temporarySignedRoute(
        'event-team-invitation.show',
        now()->addDay(),
        ['eventTeamMember' => $member->id],
    );

    $this->get($url)
        ->assertOk()
        ->assertSee(__('Create account and join'), false);
});

test('setup account from invitation creates user and accepts membership', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $member = EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => 'setup-flow@example.com',
        'invite_token' => 'secret',
        'invite_sent_at' => now(),
    ]);

    $setupUrl = URL::temporarySignedRoute(
        'event-team-invitation.setup-account',
        now()->addDay(),
        ['eventTeamMember' => $member->id],
    );

    $this->post($setupUrl, [
        'first_name' => 'Sam',
        'last_name' => 'Taylor',
        'password' => 'GoodPass1!',
        'password_confirmation' => 'GoodPass1!',
    ])->assertRedirect(route('organizer.events.attendees.orders', $event));

    $created = User::query()->where('email', 'setup-flow@example.com')->first();
    expect($created)->not->toBeNull();
    expect($created->first_name)->toBe('Sam');
    expect($created->last_name)->toBe('Taylor');
    expect($created->email_verified_at)->not->toBeNull();

    $member->refresh();
    expect($member->accepted_at)->not->toBeNull();
    expect((string) $member->user_id)->toBe(
        (string) User::query()->where('email', 'setup-flow@example.com')->value('id'),
    );
});

test('accept invitation activates membership and verifies email', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->unverified()->create(['email' => 'join-accept@example.com']);
    expect($invitee->email_verified_at)->toBeNull();

    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $member = EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => 'join-accept@example.com',
        'invite_token' => 'secret',
        'invite_sent_at' => now(),
    ]);

    $this->actingAs($invitee)
        ->post(route('event-team-invitation.accept', $member))
        ->assertRedirect(route('organizer.events.attendees.orders', $event));

    $member->refresh();
    expect($member->accepted_at)->not->toBeNull();
    expect((string) $member->user_id)->toBe((string) $invitee->id);

    $invitee->refresh();
    expect($invitee->email_verified_at)->not->toBeNull();
});

test('staff cannot mark an order paid', function () {
    $owner = User::factory()->create();
    $staff = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'invite_email' => strtolower($staff->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    expect(Gate::forUser($staff)->allows('markOrderPaid', $event))->toBeFalse();
});

test('custom role with orders view only cannot open manual add attendees form', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $role = EventRole::query()->create([
        'event_id' => $event->id,
        'name' => 'Orders desk',
        'description' => null,
        'permissions' => [OrganizerPermission::ORDERS_VIEW],
    ]);

    EventTeamMember::query()->create([
        'event_id' => $event->id,
        'user_id' => $member->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'event_role_id' => $role->id,
        'invite_email' => strtolower($member->email),
        'invite_token' => null,
        'invite_sent_at' => now(),
        'accepted_at' => now(),
    ]);

    $this->actingAs($member)
        ->get(route('organizer.events.attendees.add', $event))
        ->assertForbidden();
});
