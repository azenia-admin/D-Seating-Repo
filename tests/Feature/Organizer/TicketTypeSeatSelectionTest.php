<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

function ticketTypeStorePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test Ticket',
        'price' => '10.00',
        'description' => null,
        'min_per_order' => '1',
        'visibility' => 'public',
        'fee_percent' => '0',
        'fee_type' => 'absorb',
        'is_active' => '0',
    ], $overrides);
}

test('ticket type store requires seat_enabled choice', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id, 'event_format' => 'in_person']);

    $payload = ticketTypeStorePayload();
    unset($payload['seat_enabled']);

    $this->actingAs($owner)
        ->post(route('events.ticket-types.store', $event), $payload)
        ->assertSessionHasErrors('seat_enabled');
});

test('reserved seat type can be created active before venue seats exist', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id, 'event_format' => 'in_person']);

    $this->actingAs($owner)
        ->post(route('events.ticket-types.store', $event), ticketTypeStorePayload([
            'seat_enabled' => '1',
            'is_active' => '1',
        ]))
        ->assertRedirect(route('organizer.events.registration.tickets', $event));

    $this->assertDatabaseHas('ticket_types', [
        'event_id' => $event->id,
        'name' => 'Test Ticket',
        'seat_enabled' => true,
        'is_active' => true,
    ]);
});

test('reserved seat type can be created inactive without mapped seats', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id, 'event_format' => 'in_person']);

    $this->actingAs($owner)
        ->post(route('events.ticket-types.store', $event), ticketTypeStorePayload([
            'seat_enabled' => '1',
            'is_active' => '0',
        ]))
        ->assertRedirect(route('organizer.events.registration.tickets', $event));

    $this->assertDatabaseHas('ticket_types', [
        'event_id' => $event->id,
        'name' => 'Test Ticket',
        'seat_enabled' => true,
        'is_active' => false,
    ]);
});

test('virtual event rejects seat_enabled on', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id, 'event_format' => 'virtual']);

    $this->actingAs($owner)
        ->post(route('events.ticket-types.store', $event), ticketTypeStorePayload([
            'seat_enabled' => '1',
            'is_active' => '1',
        ]))
        ->assertSessionHasErrors('seat_enabled');
});
