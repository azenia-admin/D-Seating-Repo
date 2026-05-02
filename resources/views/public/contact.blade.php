@extends('layouts.public')

@section('title', 'Contact')
@section('meta_description', 'Contact the Event Planner team for support, sales questions, or partnership inquiries.')

@section('content')
@php
    $supportEmail = config('mail.from.address') ?: 'support@example.com';
@endphp
<section class="bg-white">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Contact</h1>
        <p class="mt-4 text-lg text-gray-600">
            Questions, support requests, or partnership ideas — we would love to hear from you.
        </p>

        <div class="mt-10 rounded-xl border border-gray-200 p-6 sm:p-8">
            <div class="space-y-4 text-gray-700">
                <p><strong>Email:</strong> {{ $supportEmail }}</p>
                <p><strong>Support Hours:</strong> Monday to Friday, 9:00 AM to 6:00 PM</p>
                <p class="text-sm text-gray-500">
                    For faster response, include your event name, organizer account email, and issue details.
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
