@extends('layouts.public')

@section('title', 'Browse events')
@section('meta_description', 'Discover upcoming events and select your seats.')

@section('content')
<section class="border-b border-gray-100 bg-gradient-to-b from-teal-50/60 to-white py-12 sm:py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center">
        <p class="text-sm font-semibold uppercase tracking-widest text-teal-600">Public events</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Find an event</h1>
        <p class="mx-auto mt-3 max-w-2xl text-base text-gray-600">
            Browse published events, read the details, then choose your seats on the interactive map when available.
        </p>
    </div>
</section>

<section class="py-10 sm:py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @php
            $hasOnSale = isset($eventsOnSale) && $eventsOnSale->isNotEmpty();
            $hasUpcoming = isset($eventsUpcoming) && $eventsUpcoming->isNotEmpty();
            $anyEvents = $hasOnSale || $hasUpcoming;

            $allEvents = collect()
                ->when($hasOnSale, fn ($c) => $c->concat($eventsOnSale))
                ->when($hasUpcoming, fn ($c) => $c->concat($eventsUpcoming));
        @endphp

        @if (! $anyEvents)
            <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50/80 px-6 py-16 text-center">
                <p class="text-base font-medium text-gray-700">No upcoming public events right now.</p>
                <p class="mt-2 text-sm text-gray-500">Check back soon or contact the organizer for a direct link.</p>
                <a href="{{ url('/') }}" class="mt-6 inline-flex items-center justify-center rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">
                    Back to home
                </a>
            </div>
        @else
            <div class="mx-auto max-w-6xl">
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($allEvents as $event)
                        @include('public.partials.event-card', ['event' => $event])
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
