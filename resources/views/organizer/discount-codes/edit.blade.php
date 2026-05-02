@extends('layouts.organizer')

@section('title', 'Edit Discount Code')
@section('page_title', 'Edit Discount Code')
@section('page_subtitle', 'Update promo code settings.')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        @if ($errors->any())
            <x-admin.card title="Please fix the errors">
                <ul class="list-disc space-y-1 pl-5 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-admin.card>
        @endif

        <form method="POST" action="{{ route('organizer.events.discount-codes.update', [$event, $code]) }}" novalidate data-organizer-ajax-form data-promo-validate="discount">
            @csrf
            @method('PUT')
            @include('organizer.discount-codes._form', ['isEdit' => true])
        </form>
    </div>
@endsection

