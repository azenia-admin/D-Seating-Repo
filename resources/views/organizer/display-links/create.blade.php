@extends('layouts.organizer')

@section('title', 'New display link')
@section('page_title', 'New limited display link')
@section('page_subtitle', 'Share a URL that only shows selected ticket types.')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        @if ($ticketTypes->isEmpty())
            <x-admin.card title="Add a ticket type first">
                <p class="text-sm text-slate-600">Display links filter which ticket types appear on your public page. Create at least one ticket type first.</p>
                <div class="mt-4">
                    <a href="{{ route('organizer.events.registration.tickets', $event) }}" class="btn-solid">Go to tickets</a>
                    <a href="{{ route('organizer.events.registration.discountCodes', ['event' => $event, 'tab' => 'display']) }}"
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

            <form method="POST" action="{{ route('organizer.events.display-links.store', $event) }}" novalidate
                data-organizer-ajax-form data-promo-validate="display">
                @csrf
                @include('organizer.display-links._form', ['isEdit' => false])
            </form>
        @endif
    </div>
@endsection
