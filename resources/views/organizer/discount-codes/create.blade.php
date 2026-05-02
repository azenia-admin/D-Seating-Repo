@extends('layouts.organizer')

@section('title', 'New Discount Code')
@section('page_title', 'New Discount Code')
@section('page_subtitle', 'Create a new promo code for this event.')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <form method="POST" action="{{ route('organizer.events.discount-codes.store', $event) }}" novalidate data-organizer-ajax-form data-promo-validate="discount">
            @csrf
            @include('organizer.discount-codes._form', ['isEdit' => false])
        </form>
    </div>
@endsection

