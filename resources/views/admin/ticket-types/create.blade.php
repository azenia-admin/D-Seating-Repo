@extends('layouts.admin')

@section('title', __('New Ticket Type'))
@section('page_title', __('New Ticket Type'))
@section('page_subtitle', __('Define pricing, visibility, and order limits.'))

@section('content')
    <div class="mx-auto max-w-5xl space-y-8">
        <x-admin.card>
            <form method="POST" action="{{ route('admin.ticket-types.store') }}" class="space-y-8">
                @csrf
                @include('admin.ticket-types._form', ['ticketType' => $ticketType, 'events' => $events])
            </form>
        </x-admin.card>
    </div>
@endsection

@push('scripts')
    @include('partials.ckeditor-4-standard')
@endpush
