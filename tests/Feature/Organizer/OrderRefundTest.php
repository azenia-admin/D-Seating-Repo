<?php

use App\Enums\OrganizerPermission;
use App\Models\Attendee;
use App\Models\Buyer;
use App\Models\Event;
use App\Models\EventRole;
use App\Models\EventTeamMember;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Refund;
use App\Models\TicketType;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
    if (method_exists($this, 'withoutVite')) {
        $this->withoutVite();
    }
});

/**
 * @return array{event: Event, owner: User, order: Order, lineA: OrderLine, lineB: OrderLine, ticketType: TicketType}
 */
function createPaidCashOrderWithTwoGaLines(bool $eventInPast = false, int $orderDiscountCents = 0): array
{
    $owner = User::factory()->create();
    $event = Event::factory()->create([
        'organizer_id' => $owner->id,
        'starts_at' => $eventInPast ? now()->subDay() : now()->addWeek(),
        'timezone' => 'UTC',
    ]);

    $ticketType = TicketType::query()->create([
        'event_id' => $event->id,
        'name' => 'GA Test',
        'description' => null,
        'price_cents' => 1000,
        'seat_enabled' => false,
        'quantity_total' => 100,
        'quantity_sold' => 2,
        'quantity_held' => 0,
        'sales_start_at' => null,
        'sales_end_at' => null,
        'min_per_order' => 1,
        'max_per_order' => null,
        'visibility' => 'public',
        'fee_percent' => 0,
        'fee_type' => 'absorb',
        'requires_approval' => false,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $buyer = Buyer::query()->create([
        'event_id' => $event->id,
        'first_name' => 'Test',
        'last_name' => 'Buyer',
        'email' => 'buyer-refund-test@example.com',
        'phone' => null,
    ]);

    $os = app(OrderService::class);
    $subtotalCents = 2000;
    $discountCents = min(max(0, $orderDiscountCents), $subtotalCents);
    $totalCents = max(0, $subtotalCents - $discountCents);

    $order = Order::query()->create([
        'event_id' => $event->id,
        'buyer_id' => $buyer->id,
        'order_type' => 'manual',
        'status' => 'paid',
        'payment_method' => 'cash',
        'subtotal_cents' => $subtotalCents,
        'discount_cents' => $discountCents,
        'fee_cents' => 0,
        'total_cents' => $totalCents,
        'amount_paid_cents' => $totalCents,
        'order_number' => $os->generateOrderNumber(),
        'qr_code' => $os->generateQrCode(),
        'checkin_count' => 0,
        'expires_at' => null,
    ]);

    $makeLine = function (string $suffix) use ($order, $event, $ticketType): OrderLine {
        $att = Attendee::query()->create([
            'order_id' => $order->id,
            'event_id' => $event->id,
            'attendee_type' => 'in_person',
            'seat_id' => null,
            'virtual_link' => null,
            'first_name' => 'A',
            'last_name' => $suffix,
            'email' => 'a'.$suffix.'@example.com',
            'phone' => null,
            'registration_status' => 'registered',
            'form_responses' => null,
            'confirmation_sent_at' => null,
        ]);

        return OrderLine::query()->create([
            'order_id' => $order->id,
            'ticket_type_id' => $ticketType->id,
            'seat_id' => null,
            'attendee_id' => $att->id,
            'attendee_type' => 'in_person',
            'ticket_name_snapshot' => $ticketType->name,
            'seat_title_snapshot' => null,
            'unit_price_cents' => 1000,
            'fee_cents' => 0,
            'discount_cents' => 0,
            'status' => 'active',
            'checked_in_at' => null,
            'refunded_at' => null,
        ]);
    };

    $lineA = $makeLine('One');
    $lineB = $makeLine('Two');

    return [
        'event' => $event,
        'owner' => $owner,
        'order' => $order,
        'lineA' => $lineA,
        'lineB' => $lineB,
        'ticketType' => $ticketType,
    ];
}

/**
 * @return array{event: Event, owner: User, order: Order, lineA: OrderLine, ticketType: TicketType}
 */
function createPaidStripeOrderMissingPaymentIntent(): array
{
    $ctx = createPaidCashOrderWithTwoGaLines();
    $ctx['order']->forceFill([
        'order_type' => 'online',
        'payment_method' => 'stripe',
        'stripe_payment_intent_id' => null,
    ])->save();

    return [
        'event' => $ctx['event'],
        'owner' => $ctx['owner'],
        'order' => $ctx['order'],
        'lineA' => $ctx['lineA'],
        'ticketType' => $ctx['ticketType'],
    ];
}

test('stripe order without payment intent records refund for manual settlement', function () {
    $ctx = createPaidStripeOrderMissingPaymentIntent();

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'partial',
            'line_ids' => [(string) $ctx['lineA']->id],
            'reason' => 'manual payout',
        ],
    );

    $response->assertOk()->assertJson(['ok' => true]);
    expect($response->json('message'))->toContain('outside Stripe');

    $ctx['order']->refresh();
    expect($ctx['order']->status)->toBe('partially_refunded');

    $refund = Refund::query()->where('order_id', $ctx['order']->id)->latest('id')->first();
    expect($refund)->not->toBeNull();
    expect($refund->stripe_refund_id)->toBeNull();
    expect((bool) ($refund->meta['manual_stripe_settlement'] ?? false))->toBeTrue();
    expect((string) ($refund->meta['stripe_refund_skipped_reason'] ?? ''))->toBe('missing_payment_intent');
});

test('partial refund rejects checked-in line ids', function () {
    $ctx = createPaidCashOrderWithTwoGaLines();
    $ctx['lineA']->forceFill(['checked_in_at' => now()])->save();

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'partial',
            'line_ids' => [(string) $ctx['lineA']->id],
            'reason' => 'test',
        ],
    );

    $response->assertStatus(422);
    $ctx['ticketType']->refresh();
    expect($ctx['ticketType']->quantity_sold)->toBe(2);
});

test('full refund is blocked when checked in without override', function () {
    $ctx = createPaidCashOrderWithTwoGaLines();
    $ctx['lineA']->forceFill(['checked_in_at' => now()])->save();

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        ['type' => 'full', 'reason' => 'test'],
    );

    $response->assertStatus(422);
});

test('full refund with override requires reason', function () {
    $ctx = createPaidCashOrderWithTwoGaLines();
    $ctx['lineA']->forceFill(['checked_in_at' => now()])->save();

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'full',
            'admin_override' => true,
            'override_reason' => '',
            'reason' => 'customer request',
        ],
    );

    $response->assertStatus(422);
});

test('full refund with check-in override refunds all lines and reduces inventory when event not started', function () {
    $ctx = createPaidCashOrderWithTwoGaLines();
    $ctx['lineA']->forceFill(['checked_in_at' => now()])->save();

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'full',
            'admin_override' => true,
            'override_reason' => 'Customer dispute — management approved.',
            'reason' => 'goodwill',
        ],
    );

    $response->assertOk()->assertJson(['ok' => true]);

    $ctx['order']->refresh();
    $ctx['ticketType']->refresh();

    expect($ctx['order']->status)->toBe('refunded');
    expect((int) $ctx['order']->amount_paid_cents)->toBe(0);
    expect((int) $ctx['ticketType']->quantity_sold)->toBe(1);

    $uncheckedReleased = (int) OrderLine::query()
        ->whereKey($ctx['lineB']->id)
        ->where('status', 'refunded')
        ->count();
    expect($uncheckedReleased)->toBe(1);

    $checkedInRefunded = (int) OrderLine::query()
        ->whereKey($ctx['lineA']->id)
        ->where('status', 'refunded')
        ->count();
    expect($checkedInRefunded)->toBe(1);
});

test('partial refund does not release sold inventory when event has already started', function () {
    $ctx = createPaidCashOrderWithTwoGaLines(eventInPast: true);

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'partial',
            'line_ids' => [(string) $ctx['lineA']->id],
            'reason' => 'no-show',
        ],
    );

    $response->assertOk();

    $ctx['ticketType']->refresh();
    expect((int) $ctx['ticketType']->quantity_sold)->toBe(2);
});

test('staff with refund but without override permission cannot full refund checked-in order', function () {
    $ctx = createPaidCashOrderWithTwoGaLines();
    $ctx['lineA']->forceFill(['checked_in_at' => now()])->save();

    $role = EventRole::query()->create([
        'event_id' => $ctx['event']->id,
        'name' => 'Refund only',
        'description' => null,
        'permissions' => [
            OrganizerPermission::ORDERS_VIEW,
            OrganizerPermission::ORDERS_REFUND,
        ],
    ]);

    $staff = User::factory()->create();
    EventTeamMember::query()->create([
        'event_id' => $ctx['event']->id,
        'user_id' => $staff->id,
        'role' => EventTeamMember::ROLE_STAFF,
        'event_role_id' => $role->id,
        'invited_by' => $ctx['owner']->id,
        'invite_email' => $staff->email,
        'invite_first_name' => 'S',
        'invite_last_name' => 'T',
        'invite_phone' => null,
        'invite_title' => null,
        'invite_note' => null,
        'invite_token' => null,
        'invite_sent_at' => null,
        'accepted_at' => now(),
        'revoked_at' => null,
    ]);

    $response = $this->actingAs($staff)->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'full',
            'admin_override' => true,
            'override_reason' => 'Trying anyway',
            'reason' => 'x',
        ],
    );

    $response->assertForbidden();
});

test('partial refund with order-level discount refunds net line share not gross list price', function () {
    $ctx = createPaidCashOrderWithTwoGaLines(false, 500);

    $response = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'partial',
            'line_ids' => [(string) $ctx['lineA']->id],
            'reason' => 'requested',
        ],
    );

    $response->assertOk();
    expect((int) $response->json('refund_amount_cents'))->toBe(750);

    $ctx['order']->refresh();
    expect((int) $ctx['order']->amount_paid_cents)->toBe(750);
    expect((int) $ctx['order']->total_cents)->toBe(750);
    expect((int) $ctx['order']->discount_cents)->toBe(250);
    expect((int) $ctx['order']->subtotal_cents)->toBe(1000);
});

test('two sequential partial refunds exhaust discounted total accurately', function () {
    $ctx = createPaidCashOrderWithTwoGaLines(false, 500);

    $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'partial',
            'line_ids' => [(string) $ctx['lineA']->id],
            'reason' => 'first',
        ],
    )->assertOk();

    $r2 = $this->actingAs($ctx['owner'])->postJson(
        route('organizer.events.attendees.orders.refund', ['event' => $ctx['event']->id, 'order' => $ctx['order']->id]),
        [
            'type' => 'partial',
            'line_ids' => [(string) $ctx['lineB']->id],
            'reason' => 'second',
        ],
    );

    $r2->assertOk();
    expect((int) $r2->json('refund_amount_cents'))->toBe(750);

    $ctx['order']->refresh();
    expect($ctx['order']->status)->toBe('refunded');
    expect((int) $ctx['order']->amount_paid_cents)->toBe(0);
    expect((int) $ctx['order']->total_cents)->toBe(0);
    expect((int) $ctx['order']->discount_cents)->toBe(0);
});
