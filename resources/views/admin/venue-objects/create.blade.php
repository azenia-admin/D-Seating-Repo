@extends('layouts.admin')

@section('title', __('New Venue Object'))
@section('page_title', __('New Venue Object'))
@section('page_subtitle', __('Add a row, table, or shape to a venue layout.'))

@section('content')
    <div class="mx-auto max-w-6xl space-y-8">
        <x-admin.card>
            <form method="POST" action="{{ route('admin.venue-objects.store') }}" class="space-y-8">
                @csrf
                @include('admin.venue-objects._form', ['venueObject' => $venueObject])
            </form>
        </x-admin.card>
    </div>
@endsection
