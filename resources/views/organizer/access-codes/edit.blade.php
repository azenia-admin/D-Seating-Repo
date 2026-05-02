@extends('layouts.organizer')

@section('title', 'Edit access code')
@section('page_title', 'Edit access code')
@section('page_subtitle', 'Update access code settings.')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        @if ($ticketTypes->isEmpty())
            <x-admin.card title="No ticket types">
                <p class="text-sm text-slate-600">This event has no ticket types. Restore ticket types to edit access codes.</p>
                <div class="mt-4">
                    <a href="{{ route('organizer.events.registration.tickets', $event) }}" class="btn-solid">Go to tickets</a>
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

            <form method="POST" action="{{ route('organizer.events.access-codes.update', [$event, $accessCode]) }}" novalidate
                data-organizer-ajax-form data-promo-validate="access">
                @csrf
                @method('PUT')
                @include('organizer.access-codes._form', ['isEdit' => true])
            </form>
        @endif
    </div>
@endsection
