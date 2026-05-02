@extends('layouts.organizer')

@section('title', 'New access code')
@section('page_title', 'New access code')
@section('page_subtitle', 'Create a code that unlocks a ticket type.')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        @if ($ticketTypes->isEmpty() && ($hasAnyTicketTypes ?? false))
            <x-admin.card title="Use a hidden or invite-only ticket">
                <p class="text-sm text-slate-600">Access codes are meant to unlock ticket types that are not shown on the public page. Set at least one ticket type to <strong>Hidden</strong> or <strong>Invite only</strong>, then return here.</p>
                <div class="mt-4">
                    <a href="{{ route('organizer.events.registration.tickets', $event) }}" class="btn-solid">Go to tickets</a>
                    <a href="{{ route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'access']) }}"
                        class="btn-ghost ml-2">Back to promo hub</a>
                </div>
            </x-admin.card>
        @elseif ($ticketTypes->isEmpty())
            <x-admin.card title="Add a ticket type first">
                <p class="text-sm text-slate-600">Access codes unlock an existing ticket type. Create at least one ticket type, then return here.</p>
                <div class="mt-4">
                    <a href="{{ route('organizer.events.registration.tickets', $event) }}" class="btn-solid">Go to tickets</a>
                    <a href="{{ route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'access']) }}"
                        class="btn-ghost ml-2">Back to promo hub</a>
                </div>
            </x-admin.card>
        @else
            @if ($errors->any())
                <x-admin.card title="Please fix the errors">
                    <ul class="list-disc space-y-1 pl-5 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif

            <form method="POST" action="{{ route('organizer.events.access-codes.store', $event) }}" novalidate
                data-organizer-ajax-form data-promo-validate="access">
                @csrf
                @include('organizer.access-codes._form', ['isEdit' => false])
            </form>
        @endif
    </div>
@endsection
