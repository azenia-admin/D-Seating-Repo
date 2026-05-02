<?php

declare(strict_types=1);
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/** @var ConnectionInterface $conn */
$conn = DB::connection();

$user = $conn->table('users')->select('id')->orderBy('created_at')->first();

if (! $user) {
    $uid = $conn->selectOne('SELECT UUID() AS u')->u;

    $conn->table('users')->insert([
        'id' => $uid,
        'first_name' => 'Test',
        'last_name' => 'Organizer',
        'email' => 'organizer+'.time().'@example.com',
        'password' => null,
        'timezone' => 'UTC',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = (object) ['id' => $uid];
}

$eventId = $conn->selectOne('SELECT UUID() AS u')->u;
$slug = 'm-ks-event-1-'.substr((string) $eventId, 0, 8);

$conn->table('events')->insert([
    'id' => $eventId,
    'organizer_id' => $user->id,
    'event_format' => null,
    'modules' => null,
    'fundraising_tools' => null,
    'name' => 'Test Event 1',
    'slug' => $slug,
    'starts_at' => null,
    'ends_at' => null,
    'timezone' => 'UTC',
    'location_type' => 'venue',
    'location_name' => null,
    'location_address' => null,
    'location_lat' => null,
    'location_lng' => null,
    'location_place_id' => null,
    'location_formatted_address' => null,
    'status' => 'draft',
    'pre_event_access_at' => null,
    'event_type' => null,
    'is_private' => 0,
    'capacity' => null,
    'wizard_step' => 1,
    'wizard_completed' => 0,
    'published_at' => null,
    'created_at' => now(),
    'updated_at' => now(),
]);

echo 'EVENT_ID='.$eventId.PHP_EOL;
echo 'ORGANIZER_ID='.$user->id.PHP_EOL;
echo 'SLUG='.$slug.PHP_EOL;
