@extends('layouts.admin')

@section('title', 'Edit Organizer')
@section('page_title', 'Edit Organizer')
@section('page_subtitle', 'Update organizer account details')

@section('content')
    <div class="mx-auto max-w-4xl">
        <x-admin.card title="Organizer details" description="Update this organizer account">
            <form method="POST" action="{{ route('admin.organizers.update', $organizer->id) }}" class="space-y-6">
                @csrf
                @method('PUT')
                @include('admin.organizers._form')
                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('admin.organizers.index') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Save changes</button>
                </div>
            </form>
        </x-admin.card>
    </div>
@endsection

