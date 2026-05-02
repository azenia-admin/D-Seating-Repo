<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrganizerSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ORGANIZER_EMAIL', 'organizer@example.com');
        $password = env('ORGANIZER_PASSWORD', 'password');

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'first_name' => env('ORGANIZER_FIRST_NAME', 'Event'),
                'last_name' => env('ORGANIZER_LAST_NAME', 'Organizer'),
                'password' => Hash::make($password),
                'timezone' => env('ORGANIZER_TIMEZONE', 'UTC'),
                'email_verified_at' => now(),
            ],
        );
    }
}
