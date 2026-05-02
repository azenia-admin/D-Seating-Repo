<?php

use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

test('owner can save confirmation email templates', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $type = EmailTemplate::TYPE_ORDER_CONFIRMATION;

    $response = $this->actingAs($owner)->patch(
        route('organizer.events.registration.email-templates.update', ['event' => $event, 'type' => $type]),
        [
            "subject_{$type}" => 'Hello {{event_name}}',
            "body_html_{$type}" => '<p>Order {{order_number}} for {{event_name}}</p>',
            "is_active_{$type}" => '1',
        ],
    );

    $response->assertRedirect(route('organizer.events.registration.confirmation', $event));

    $this->assertDatabaseHas('email_templates', [
        'event_id' => $event->id,
        'type' => $type,
        'subject' => 'Hello {{event_name}}',
        'is_active' => true,
    ]);
});

test('owner can save attendee ticket template using payment_received storage type', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $type = EmailTemplate::TYPE_ATTENDEE_TICKET;

    $response = $this->actingAs($owner)->patch(
        route('organizer.events.registration.email-templates.update', ['event' => $event, 'type' => $type]),
        [
            "subject_{$type}" => 'Ticket — {{event_name}}',
            "body_html_{$type}" => '<p>{{attendee_first_name}}</p>',
            "is_active_{$type}" => '0',
        ],
    );

    $response->assertRedirect(route('organizer.events.registration.confirmation', $event));

    $this->assertDatabaseHas('email_templates', [
        'event_id' => $event->id,
        'type' => 'payment_received',
        'subject' => 'Ticket — {{event_name}}',
        'is_active' => false,
    ]);
});

test('unknown template type returns 404', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->create(['organizer_id' => $owner->id]);

    $this->actingAs($owner)
        ->patch(
            route('organizer.events.registration.email-templates.update', ['event' => $event, 'type' => 'invalid']),
            [],
        )
        ->assertNotFound();
});
