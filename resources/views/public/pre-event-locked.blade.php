@extends('layouts.public')

@section('title', $event->name)

@section('content')
@php
    $tz = $event->timezone ?: 'UTC';
    $opensAt = $event->pre_event_access_at?->timezone($tz);
@endphp

<div class="bg-[#F9FAFB] min-h-[calc(100vh-var(--pub-nav-h)-1px)] py-10 sm:py-12">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl border border-gray-100/80 bg-white/90 shadow-[0_20px_60px_-35px_rgba(15,23,42,0.35)] backdrop-blur">
            <div class="p-6 sm:p-8">
                <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-500">Event</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-gray-900 sm:text-4xl">
                    {{ $event->name }}
                </h1>

                <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <p class="font-semibold">Access opens soon</p>
                    <p class="mt-1">
                        This event will be available on
                        <span class="font-semibold">
                            {{ $opensAt ? $opensAt->format('M j, Y g:i A') : 'a future date' }}
                            @if ($opensAt)
                                ({{ $tz }})
                            @endif
                        </span>.
                    </p>
                </div>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('public.events.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Browse other events
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

