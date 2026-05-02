@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.organizer')

@section('title', ($ticketType->exists ? 'Edit Ticket Type' : 'New Ticket Type') . ' — ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', $ticketType->exists ? 'Edit Ticket Type' : 'New Ticket Type')

@php
    $returnTo = request()->query('return_to');
    $backHref = $returnTo === 'organizer_registration_tickets'
        ? route('organizer.events.registration.tickets', $event)
        : route('events.ticket-types.index', $event);
@endphp

@section('content')
    <div class="page-stack">
        <div class="mx-auto max-w-4xl">
            <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h2 class="text-base font-semibold text-slate-900">{{ $ticketType->exists ? 'Edit Ticket Type' : 'Create Ticket Type' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Define the pricing, limits and availability for this ticket type.</p>
                </div>

                <form
                    id="ticket-type-form"
                    method="POST"
                    action="{{ $ticketType->exists ? route('events.ticket-types.update', [$event, $ticketType]) : route('events.ticket-types.store', $event) }}"
                    class="px-6 py-6"
                    novalidate
                >
                    @csrf
                    @if($ticketType->exists)
                        @method('PUT')
                    @endif
                    @if(request()->query('return_to'))
                        <input type="hidden" name="return_to" value="{{ request()->query('return_to') }}" />
                    @endif
                    @include('events.ticket-types._form', ['ticketType' => $ticketType, 'event' => $event, 'hideMinPerOrder' => true])

                    <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                        <a
                            href="{{ $backHref }}"
                            class="inline-flex h-10 items-center justify-center rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50"
                        >
                            Cancel
                        </a>
                        <button
                            id="submit-btn"
                            type="submit"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-md bg-slate-900 px-5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-800 disabled:opacity-60"
                        >
                            <span id="submit-label">{{ $ticketType->exists ? 'Update Ticket Type' : 'Create Ticket Type' }}</span>
                            <svg id="submit-spinner" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div
        data-ticket-sales-start-min="{{ $event->starts_at ? $event->starts_at->timezone($event->timezone ?? 'UTC')->copy()->subDays(20)->format('c') : '' }}"
        data-ticket-sales-start-max="{{ ($event->ends_at ?? $event->starts_at) ? ($event->ends_at ?? $event->starts_at)->timezone($event->timezone ?? 'UTC')->format('c') : '' }}"
        data-ticket-sales-end-max="{{ ($event->ends_at ?? $event->starts_at) ? ($event->ends_at ?? $event->starts_at)->timezone($event->timezone ?? 'UTC')->format('c') : '' }}"
        data-ticket-sales-min="{{ request()->query('return_to') === 'organizer_registration_tickets' ? 'none' : 'today' }}"
        style="display:none"
        aria-hidden="true"
    ></div>

    @include('events.ticket-types._sales_flatpickr')

    @include('partials.ckeditor-4-standard')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('ticket-type-form');
            const btn = document.getElementById('submit-btn');
            const spinner = document.getElementById('submit-spinner');

            if (!form || !btn) return;

            form.addEventListener('submit', function () {
                btn.disabled = true;
                if (spinner) spinner.classList.remove('hidden');
            });
        });
    </script>
@endsection
