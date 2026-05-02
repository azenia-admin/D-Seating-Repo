<?php

use App\Enums\OrganizerPermission;
use App\Models\Event;
use App\Models\EventRole;
use App\Models\EventTeamMember;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('promo hub redirects away from a tab the user cannot access', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $role = EventRole::query()->create([
        'event_id' => $event->id,
        'name' => 'Discounts read',
        'description' => null,
        'permissions' => [OrganizerPermission::DISCOUNT_CODES_VIEW],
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
        ->get(route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'access']))
        ->assertRedirect(route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'discount']));
});

test('promo hub hides tabs the user cannot access', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $role = EventRole::query()->create([
        'event_id' => $event->id,
        'name' => 'Discounts read',
        'description' => null,
        'permissions' => [OrganizerPermission::DISCOUNT_CODES_VIEW],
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
        ->get(route('organizer.events.registration.discountCodes', ['event' => $event]))
        ->assertOk()
        ->assertSee('Discount codes', false)
        ->assertDontSee('>'.__('Access codes').'</a>', false)
        ->assertDontSee('>'.__('Limited display links').'</a>', false);
});

test('promo hub exposes discount tab when custom role stores manage only without view', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $role = EventRole::query()->create([
        'event_id' => $event->id,
        'name' => 'Discounts editor',
        'description' => null,
        'permissions' => [OrganizerPermission::DISCOUNT_CODES_MANAGE],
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
        ->get(route('organizer.events.registration.discountCodes', ['event' => $event]))
        ->assertOk()
        ->assertSee('Discount codes', false)
        ->assertDontSee('>'.__('Access codes').'</a>', false)
        ->assertDontSee('>'.__('Limited display links').'</a>', false);
});

test('staff sees all three promo hub tabs', function () {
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
        ->get(route('organizer.events.registration.discountCodes', ['event' => $event]))
        ->assertOk()
        ->assertSee('Discount codes', false)
        ->assertSee('Access codes', false)
        ->assertSee('Limited display links', false);
});
