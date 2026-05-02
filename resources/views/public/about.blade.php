@extends('layouts.public')

@section('title', 'About Us')
@section('meta_description', 'Learn about Event Planner and our mission to simplify seat management for modern events.')

@section('content')
<section class="bg-white">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">About Us</h1>
        <p class="mt-4 text-lg text-gray-600 leading-relaxed">
            Event Planner is built for organizers who need an elegant, reliable way to design venue layouts,
            manage registrations, and run smooth check-ins on event day.
        </p>

        <div class="mt-10 grid gap-6 sm:grid-cols-2">
            <div class="rounded-xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900">Our Mission</h2>
                <p class="mt-2 text-gray-600">
                    Make event seating and attendee operations simple, visual, and dependable for teams of all sizes.
                </p>
            </div>
            <div class="rounded-xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900">What We Value</h2>
                <p class="mt-2 text-gray-600">
                    Clarity, speed, and trust. Every feature is designed to reduce manual work and increase confidence.
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
