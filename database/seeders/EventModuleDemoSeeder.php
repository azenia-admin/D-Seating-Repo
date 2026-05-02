<?php

namespace Database\Seeders;

use App\Models\Attendee;
use App\Models\Buyer;
use App\Models\DiscountCode;
use App\Models\Event;
use App\Models\EventCarousel;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Refund;
use App\Models\TicketType;
use App\Services\AuditLogService;
use App\Services\OrderService;
use App\Services\SeatPlannerLayoutService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EventModuleDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Use the demo event created by EventSeeder (idempotent).
        $demoName = env('DEMO_EVENT_NAME', 'Technology and Innovation Summit');
        /** @var Event|null $event */
        $event = Event::query()->where('name', $demoName)->orderByDesc('created_at')->first();
        if (! $event) {
            return;
        }

        // Event hero design: cover (single image + text) OR carousel (multiple slides) — mutually exclusive.
        $designType = strtolower((string) env('DEMO_EVENT_DESIGN_TYPE', 'cover'));
        if (! in_array($designType, ['cover', 'carousel'], true)) {
            $designType = 'cover';
        }

        if ($designType === 'cover') {
            $coverImage = (string) env(
                'DEMO_EVENT_COVER_IMAGE',
                'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1600&q=80',
            );
            $event->forceFill([
                'design_type' => 'cover',
                'cover_image' => $coverImage,
                'cover_title' => (string) env('DEMO_EVENT_COVER_TITLE', $event->name),
                'cover_description' => (string) env(
                    'DEMO_EVENT_COVER_DESCRIPTION',
                    'Seeded cover hero for the demo event. Switch to carousel via DEMO_EVENT_DESIGN_TYPE=carousel.',
                ),
                'banner_image' => $coverImage,
                'carousel_image' => null,
                'carousel_title' => null,
                'carousel_description' => null,
            ])->save();

            EventCarousel::query()->where('event_id', $event->id)->delete();
        } else {
            $event->forceFill([
                'design_type' => 'carousel',
                'cover_image' => null,
                'cover_title' => null,
                'cover_description' => null,
                'banner_image' => null,
                'carousel_image' => null,
                'carousel_title' => null,
                'carousel_description' => null,
            ])->save();

            EventCarousel::query()->where('event_id', $event->id)->delete();

            $slides = [
                [
                    'image' => (string) env(
                        'DEMO_EVENT_CAROUSEL_IMAGE_1',
                        'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=1600&q=80',
                    ),
                    'title' => (string) env('DEMO_EVENT_CAROUSEL_TITLE_1', 'Welcome'),
                    'description' => (string) env(
                        'DEMO_EVENT_CAROUSEL_DESC_1',
                        'First seeded carousel slide for the demo event.',
                    ),
                ],
                [
                    'image' => (string) env(
                        'DEMO_EVENT_CAROUSEL_IMAGE_2',
                        'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?w=1600&q=80',
                    ),
                    'title' => (string) env('DEMO_EVENT_CAROUSEL_TITLE_2', 'Agenda highlights'),
                    'description' => (string) env(
                        'DEMO_EVENT_CAROUSEL_DESC_2',
                        'Second slide — titles and descriptions are stored per slide.',
                    ),
                ],
                [
                    'image' => (string) env(
                        'DEMO_EVENT_CAROUSEL_IMAGE_3',
                        'https://images.unsplash.com/photo-1511578314322-379afb476865?w=1600&q=80',
                    ),
                    'title' => (string) env('DEMO_EVENT_CAROUSEL_TITLE_3', 'See you there'),
                    'description' => (string) env(
                        'DEMO_EVENT_CAROUSEL_DESC_3',
                        'Third slide completes the seeded carousel.',
                    ),
                ],
            ];

            foreach ($slides as $slide) {
                EventCarousel::query()->create([
                    'event_id' => $event->id,
                    'image' => $slide['image'],
                    'title' => $slide['title'],
                    'description' => $slide['description'],
                ]);
            }
        }

        // Ticket types (GA + reserved)
        /** @var TicketType $ga */
        $ga = TicketType::query()->updateOrCreate(
            ['event_id' => $event->id, 'name' => 'General Admission'],
            [
                'description' => 'Seeded GA ticket type for end-to-end testing.',
                'price_cents' => 2500,
                'seat_enabled' => false,
                'quantity_total' => 200,
                'sales_start_at' => Carbon::now()->subDays(1),
                'sales_end_at' => Carbon::now()->addDays(30),
                'visibility' => 'public',
                'fee_percent' => 3.50,
                'fee_type' => 'pass_through',
                'min_per_order' => 1,
                'max_per_order' => 10,
                'sort_order' => 10,
                'is_active' => true,
            ],
        );

        /** @var TicketType $vip */
        $vip = TicketType::query()->updateOrCreate(
            ['event_id' => $event->id, 'name' => 'VIP Reserved'],
            [
                'description' => 'Seeded reserved seating ticket type for seat-map testing.',
                'price_cents' => 7500,
                'seat_enabled' => true,
                'quantity_total' => 30,
                'sales_start_at' => Carbon::now()->subDays(1),
                'sales_end_at' => Carbon::now()->addDays(30),
                'visibility' => 'public',
                'fee_percent' => 0,
                'fee_type' => 'absorb',
                'min_per_order' => 1,
                'max_per_order' => 6,
                'sort_order' => 20,
                'is_active' => true,
            ],
        );

        // Create a minimal published seat layout (Konva-like JSON) so:
        // - Event publish validation passes for seat-enabled tickets
        // - Public seat-map viewer has something to render
        $layout = [
                'roomWidth' => 90,
                'roomHeight' => 90,
                'children' => [
                    [
                        'attrs' => [
                            'objectType' => 'row',
                            'id' => 'VIPROW',
                            'x' => 80,
                            'y' => 120,
                            'ticket_type' => (string) $vip->id,
                            'seatFill' => '#D97706',
                        ],
                        'children' => array_map(function (int $i): array {
                            return [
                                'attrs' => [
                                    'name' => 'seat-unit',
                                    'x' => $i * 28,
                                    'y' => 0,
                                    'fill' => '#D97706',
                                ],
                            ];
                        }, range(0, 9)),
                    ],
                ],
        ];

        $seatLayouts = app(SeatPlannerLayoutService::class);
        $seatLayouts->saveDraft($event, $layout);
        $seatLayouts->publishDraft($event, $event->organizer);

        // Discount codes (order % + ticket-specific fixed)
        DiscountCode::query()->updateOrCreate(
            ['event_id' => $event->id, 'code' => 'WELCOME10'],
            [
                'discount_type' => 'percent',
                'discount_value' => 10,
                'scope' => 'order',
                'applicable_ticket_type_ids' => null,
                'max_uses' => 500,
                'valid_from' => Carbon::now()->subDays(2),
                'valid_until' => Carbon::now()->addDays(60),
                'is_active' => true,
            ],
        );

        DiscountCode::query()->updateOrCreate(
            ['event_id' => $event->id, 'code' => 'VIP500'],
            [
                'discount_type' => 'fixed_cents',
                'discount_value' => 500, // $5.00 off eligible subtotal
                'scope' => 'ticket_specific',
                'applicable_ticket_type_ids' => [$vip->id],
                'max_uses' => 200,
                'valid_from' => Carbon::now()->subDays(2),
                'valid_until' => Carbon::now()->addDays(60),
                'is_active' => true,
            ],
        );

        // Sample buyers + orders + attendees (paid + pending payment) + a partial refund.
        /** @var Buyer $buyer */
        $buyer = Buyer::query()->updateOrCreate(
            ['event_id' => $event->id, 'email' => 'seed.buyer@example.com'],
            ['first_name' => 'Seed', 'last_name' => 'Buyer', 'phone' => '+1 555 0101'],
        );

        $orders = app(OrderService::class);

        // order_number is globally unique, so seed/update by that key only.
        /** @var Order $paidOrder */
        $paidOrder = Order::query()->firstOrNew(['order_number' => 'DEMO-PAID']);
        if (! $paidOrder->exists) {
            $paidOrder->forceFill([
                'event_id' => $event->id,
                'buyer_id' => $buyer->id,
                'order_type' => 'manual',
                'status' => 'paid',
                'payment_method' => 'cash',
                'subtotal_cents' => 0,
                'discount_cents' => 0,
                'fee_cents' => 0,
                'total_cents' => 0,
                'amount_paid_cents' => 0,
                'qr_code' => $orders->generateQrCode(),
                'checkin_count' => 0,
                'expires_at' => null,
            ])->save();
        } else {
            // If it already exists, keep order_number stable and just ensure it points at this demo event/buyer.
            $paidOrder->forceFill([
                'event_id' => $event->id,
                'buyer_id' => $buyer->id,
            ])->save();
        }

        // Seed a Stripe-paid order with a PaymentIntent id (for refund testing).
        /** @var Order $stripeOrder */
        $stripeOrder = Order::query()->firstOrNew(['order_number' => 'DEMO-STRIPE']);
        if (! $stripeOrder->exists) {
            $stripeOrder->forceFill([
                'event_id' => $event->id,
                'buyer_id' => $buyer->id,
                'order_type' => 'online',
                'status' => 'paid',
                'payment_method' => 'stripe',
                'subtotal_cents' => 0,
                'discount_cents' => 0,
                'fee_cents' => 0,
                'total_cents' => 0,
                'amount_paid_cents' => 0,
                'stripe_payment_intent_id' => 'pi_seeded_demo_12345',
                'qr_code' => $orders->generateQrCode(),
                'checkin_count' => 0,
                'expires_at' => null,
            ])->save();
        } else {
            $stripeOrder->forceFill([
                'event_id' => $event->id,
                'buyer_id' => $buyer->id,
                'payment_method' => 'stripe',
                'status' => 'paid',
                'stripe_payment_intent_id' => $stripeOrder->stripe_payment_intent_id ?: 'pi_seeded_demo_12345',
            ])->save();
        }

        // Ensure lines exist (2 GA + 1 VIP)
        DB::transaction(function () use ($event, $paidOrder, $buyer, $ga, $vip): void {
            $existing = OrderLine::query()->where('order_id', $paidOrder->id)->count();
            if ($existing > 0) {
                return;
            }

            $lines = [
                ['tt' => $ga, 'seat_id' => null],
                ['tt' => $ga, 'seat_id' => null],
                ['tt' => $vip, 'seat_id' => null],
            ];

            $subtotal = 0;
            foreach ($lines as $row) {
                $tt = $row['tt'];
                $subtotal += (int) ($tt->price_cents ?? 0);
            }

            $paidOrder->forceFill([
                'subtotal_cents' => $subtotal,
                'total_cents' => $subtotal,
                'amount_paid_cents' => $subtotal,
            ])->save();

            $demoVirtual = (($event->event_format ?? 'in_person') === 'virtual');

            foreach ($lines as $idx => $row) {
                $tt = $row['tt'];
                $att = Attendee::create([
                    'order_id' => $paidOrder->id,
                    'event_id' => $event->id,
                    'attendee_type' => $demoVirtual ? 'virtual' : 'in_person',
                    'seat_id' => null,
                    'virtual_link' => null,
                    'first_name' => $buyer->first_name,
                    'last_name' => $buyer->last_name,
                    'email' => $buyer->email,
                    'phone' => $buyer->phone,
                    'registration_status' => $demoVirtual ? 'pending_link' : 'registered',
                    'form_responses' => null,
                    'confirmation_sent_at' => null,
                ]);

                OrderLine::create([
                    'order_id' => $paidOrder->id,
                    'ticket_type_id' => $tt->id,
                    'seat_id' => null,
                    'attendee_id' => $att->id,
                    'ticket_name_snapshot' => $tt->name,
                    'unit_price_cents' => (int) ($tt->price_cents ?? 0),
                    'fee_cents' => 0,
                    'discount_cents' => 0,
                    'status' => 'active',
                ]);
            }

            // Inventory snapshots for demo correctness
            TicketType::query()->whereKey($ga->id)->increment('quantity_sold', 2);
            TicketType::query()->whereKey($vip->id)->increment('quantity_sold', 1);
        });

        // Stripe order lines (1 GA) so it has a refundable amount.
        DB::transaction(function () use ($event, $stripeOrder, $buyer, $ga): void {
            $existing = OrderLine::query()->where('order_id', $stripeOrder->id)->count();
            if ($existing > 0) {
                return;
            }

            $subtotal = (int) ($ga->price_cents ?? 0);
            $stripeOrder->forceFill([
                'subtotal_cents' => $subtotal,
                'total_cents' => $subtotal,
                'amount_paid_cents' => $subtotal,
            ])->save();

            $demoVirtual = (($event->event_format ?? 'in_person') === 'virtual');
            $att = Attendee::create([
                'order_id' => $stripeOrder->id,
                'event_id' => $event->id,
                'attendee_type' => $demoVirtual ? 'virtual' : 'in_person',
                'seat_id' => null,
                'virtual_link' => null,
                'first_name' => $buyer->first_name,
                'last_name' => $buyer->last_name,
                'email' => $buyer->email,
                'phone' => $buyer->phone,
                'address_line1' => $buyer->address_line1 ?? null,
                'address_city' => $buyer->address_city ?? null,
                'address_country' => $buyer->address_country ?? null,
                'registration_status' => $demoVirtual ? 'pending_link' : 'registered',
                'form_responses' => null,
                'confirmation_sent_at' => null,
            ]);

            OrderLine::create([
                'order_id' => $stripeOrder->id,
                'ticket_type_id' => $ga->id,
                'seat_id' => null,
                'attendee_id' => $att->id,
                'ticket_name_snapshot' => $ga->name,
                'unit_price_cents' => (int) ($ga->price_cents ?? 0),
                'fee_cents' => 0,
                'discount_cents' => 0,
                'status' => 'active',
            ]);

            TicketType::query()->whereKey($ga->id)->increment('quantity_sold', 1);
        });

        // Seed a partial refund record (ledger only)
        Refund::query()->firstOrCreate(
            ['order_id' => $paidOrder->id, 'type' => 'partial', 'amount_cents' => 2500],
            [
                'event_id' => $event->id,
                'created_by_user_id' => $event->organizer_id,
                'reason' => 'Seeded partial refund for testing.',
                'meta' => ['seed' => true],
            ],
        );

        // Seed an audit log entry (best-effort)
        try {
            Auth::loginUsingId($event->organizer_id);
            app(AuditLogService::class)->log(
                (string) $event->id,
                'seed_event_module_demo',
                'Event',
                (string) $event->id,
                null,
                ['seeded' => true, 'slug' => $event->slug],
                null,
            );
        } catch (\Throwable) {
            // ignore
        }
    }
}
