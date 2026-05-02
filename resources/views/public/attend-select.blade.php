@extends('layouts.public')

@section('title', $event->name.' — How will you attend?')

@section('content')
<div class="public-flow-page min-h-[calc(100vh-var(--pub-nav-h)-1px)] py-10 sm:py-12">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <nav class="mb-6 text-sm">
            <a href="{{ $publicEventShowUrl ?? route('public.event.show', ['slug' => $event->slug]) }}" class="public-flow-link inline-flex items-center gap-1">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                Event details
            </a>
        </nav>

        <header class="mb-8 border-l-4 border-[var(--color-primary)] pl-4 sm:pl-5">
            <h1 class="public-flow-title">How will you attend?</h1>
            <p class="public-flow-subtitle mt-1">{{ $event->name }}</p>
        </header>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6">
            <a href="{{ $attendPickInPersonUrl ?? route('public.event.attend.pick', ['slug' => $event->slug, 'choice' => 'in-person']) }}"
               class="public-flow-card group block p-6 shadow-sm transition hover:shadow-md sm:p-7">
                <h2 class="text-lg font-semibold text-app-ink group-hover:text-[var(--color-primary)]">Attend in person</h2>
                <p class="mt-2 text-sm leading-relaxed text-app-muted">Select a seat and attend at the venue.</p>
                <span class="mt-4 inline-flex items-center text-sm font-semibold text-[var(--color-primary)]">
                    Continue
                    <svg class="ml-1 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </a>

            <a href="{{ $attendPickVirtualUrl ?? route('public.event.attend.pick', ['slug' => $event->slug, 'choice' => 'virtual']) }}"
               class="public-flow-card group block p-6 shadow-sm transition hover:shadow-md sm:p-7">
                <h2 class="text-lg font-semibold text-app-ink group-hover:text-[var(--color-primary)]">Attend online</h2>
                <p class="mt-2 text-sm leading-relaxed text-app-muted">Join the event virtually via an online link provided after registration.</p>
                <span class="mt-4 inline-flex items-center text-sm font-semibold text-[var(--color-primary)]">
                    Continue
                    <svg class="ml-1 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </a>
        </div>
    </div>
</div>
@endsection
