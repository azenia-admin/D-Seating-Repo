<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Event;
use App\Models\EventWebsite;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('DEMO_ORGANIZER_EMAIL', env('ORGANIZER_EMAIL', 'organizer@example.com'));
        $password = env('DEMO_ORGANIZER_PASSWORD', env('ORGANIZER_PASSWORD', 'password'));

        /** @var User $user */
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'first_name' => env('DEMO_ORGANIZER_FIRST_NAME', 'Demo'),
                'last_name' => env('DEMO_ORGANIZER_LAST_NAME', 'Organizer'),
                'password' => Hash::make($password),
                'timezone' => env('DEMO_ORGANIZER_TIMEZONE', 'UTC'),
            ],
        );

        $name = env('DEMO_EVENT_NAME', 'Technology and Innovation Summit');
        $demoTheme = strtolower(trim((string) env('DEMO_EVENT_THEME', 'classic')));
        if (! in_array($demoTheme, ['classic', 'modern', 'minimal'], true)) {
            $demoTheme = 'classic';
        }
        $baseSlug = Str::slug($name) ?: 'demo-event';
        $slug = $baseSlug;
        $i = 2;
        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = Str::limit($baseSlug, 50 - (strlen((string) $i) + 1), '').'-'.$i;
            $i++;
        }

        $start = Carbon::now()->addDays(7)->setTime(9, 0);
        $end = (clone $start)->addHours(8);

        /** @var Event $event */
        $event = Event::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'organizer_id' => $user->id,
                // New PRD fields (seed defaults)
                'organizer_name' => $user->first_name.' '.$user->last_name,
                'organizer_support_email' => $user->email,
                'name' => $name,
                'starts_at' => $start,
                'ends_at' => $end,
                'timezone' => $user->timezone ?? 'UTC',
                'event_format' => 'virtual',
                'modules' => ['registration', 'fundraising'],
                'fundraising_tools' => ['donation_page', 'auction'],
                'location_type' => 'online',
                'location_name' => 'Online',
                'description' => '<p><strong>Welcome!</strong> This is a seeded demo description (HTML) for testing the Event Website page preview.</p><p>You can add <em>rich text</em>, links, and more via CKEditor.</p>',
                'status' => 'draft',
                'is_private' => false,
                'allow_post_event_access' => true,
                'wizard_step' => 3,
                'wizard_completed' => true,
                // Design settings used by organizer Event Design / Website preview
                'primary_color' => '#0d9488',
                'page_background_color' => '#F7F7FA',
                'event_name_color' => '#111827',
                'tabs_text_color' => '#64748b',
                'selected_tab_text_color' => '#0d9488',
            ],
        );

        EventWebsite::query()->updateOrCreate(
            ['event_id' => $event->id],
            [
                'theme' => $demoTheme,
                'theme_name' => $demoTheme,
                'about_content' => "Welcome to {$name}.\n\nThis is a demo event seeded for testing the dashboard flow.",
                'visible_tabs' => ['about', 'agenda'],
                'primary_color' => '#0d9488',
                'contact_name' => $user->first_name.' '.$user->last_name,
                'contact_email' => $user->email,
            ],
        );

        // Seed one contact message (for the organizer "Contact" modal flow)
        DB::table('event_contact_messages')->updateOrInsert(
            ['event_id' => $event->id, 'email' => 'demo.attendee@example.com'],
            [
                'id' => (string) Str::uuid(),
                'event_id' => $event->id,
                'organizer_id' => $user->id,
                'name' => 'Demo Attendee',
                'email' => 'demo.attendee@example.com',
                'message' => 'Hello! This is a seeded contact message for testing.',
                'ip' => null,
                'user_agent' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Seed one buyer + free manual order + attendee, so "already registered" can be tested quickly.
        $buyer = Buyer::query()->firstOrCreate(
            ['event_id' => $event->id, 'email' => 'demo.buyer@example.com'],
            ['first_name' => 'Demo', 'last_name' => 'Buyer']
        );

        $order = Order::query()->firstOrCreate(
            ['event_id' => $event->id, 'buyer_id' => $buyer->id, 'status' => 'free', 'order_type' => 'manual'],
            [
                'order_number' => strtoupper(Str::random(3)).'-'.random_int(100000, 999999),
                'qr_code' => (string) Str::uuid(),
                'subtotal_cents' => 0,
                'discount_cents' => 0,
                'fee_cents' => 0,
                'total_cents' => 0,
                'amount_paid_cents' => 0,
                'checkin_count' => 0,
            ]
        );

        DB::table('attendees')->updateOrInsert(
            ['event_id' => $event->id, 'email' => 'demo.holder@example.com'],
            [
                'id' => (string) Str::uuid(),
                'order_id' => $order->id,
                'event_id' => $event->id,
                'attendee_type' => 'virtual',
                'seat_id' => null,
                'virtual_link' => null,
                'first_name' => 'Demo',
                'last_name' => 'Holder',
                'email' => 'demo.holder@example.com',
                'phone' => '+1 555 000 0000',
                'address_line1' => '123 Main St',
                'address_city' => 'New York',
                'address_country' => 'US',
                'registration_status' => 'pending_link',
                'approved_at' => null,
                'denied_at' => null,
                'form_responses' => null,
                'confirmation_sent_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
