@extends('layouts.admin')

@section('title', 'Create Organizer')
@section('page_title', 'Create Organizer')
@section('page_subtitle', 'Add a new organizer account')

@section('content')
    <div class="mx-auto max-w-4xl">
        <x-admin.card title="Organizer details" description="Set up an organizer account">
            <form method="POST" action="{{ route('admin.organizers.store') }}" class="space-y-6">
                @csrf
                @include('admin.organizers._form')
                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('admin.organizers.index') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Create organizer</button>
                </div>
            </form>
        </x-admin.card>
    </div>
@endsection

