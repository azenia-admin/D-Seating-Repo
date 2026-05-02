@extends('layouts.public')

@section('title', 'Contact Us')
@section('meta_description', 'Get in touch with the Event Planner team for support, product questions, or partnerships.')

@section('content')
@php
    $supportEmail = config('mail.from.address') ?: 'support@example.com';
@endphp
<section class="bg-white">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Contact Us</h1>
        <p class="mt-4 text-lg text-gray-600">
            We are here to help with onboarding, technical support, and event setup guidance.
        </p>

        <div class="mt-10 grid gap-6 md:grid-cols-2">
            <div class="rounded-xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900">Support</h2>
                <p class="mt-3 text-gray-700"><strong>Email:</strong> {{ $supportEmail }}</p>
                <p class="mt-2 text-gray-700"><strong>Hours:</strong> Monday to Friday, 9:00 AM to 6:00 PM</p>
            </div>
            <div class="rounded-xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900">What to include</h2>
                <ul class="mt-3 list-disc pl-5 text-gray-700 space-y-1">
                    <li>Organizer account email</li>
                    <li>Event name or event link</li>
                    <li>Screenshots and exact issue steps</li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
