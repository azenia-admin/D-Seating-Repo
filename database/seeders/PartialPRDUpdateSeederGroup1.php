<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PartialPRDUpdateSeederGroup1 extends Seeder
{
    public function run(): void
    {
        // Creates a published and a draft event with stable slugs for URL testing.
        // This is intentionally minimal and does not modify existing events.
        $slugBase = 'prd-group1-'.Str::lower(Str::random(6));

        Event::query()->firstOrCreate(
            ['slug' => $slugBase.'-published'],
            [
                'name' => 'PRD Group 1 (Published)',
                'organizer_id' => 1,
                'organizer_name' => 'Organizer',
                'event_format' => 'in_person',
                'modules' => ['registration'],
                'status' => 'published',
                'starts_at' => now()->addDays(10),
                'ends_at' => now()->addDays(11),
                'timezone' => config('app.timezone'),
            ]
        );

        Event::query()->firstOrCreate(
            ['slug' => $slugBase.'-draft'],
            [
                'name' => 'PRD Group 1 (Draft)',
                'organizer_id' => 1,
                'organizer_name' => 'Organizer',
                'event_format' => 'in_person',
                'modules' => ['registration'],
                'status' => 'draft',
                'starts_at' => now()->addDays(20),
                'ends_at' => now()->addDays(21),
                'timezone' => config('app.timezone'),
            ]
        );
    }
}

