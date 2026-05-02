@extends('layouts.organizer')

@section('title', 'Edit Speaker — ' . $event->name)
@section('page_title', $event->name)
@section('page_subtitle', 'Edit Speaker')

@section('content')
    <div class="page-stack">
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('events.dashboard', $event) }}" class="hover:text-slate-800">Dashboard</a>
            <span>/</span>
            <a href="{{ route('events.speakers.index', $event) }}" class="hover:text-slate-800">Speakers</a>
            <span>/</span>
            <span class="text-slate-800">Edit</span>
        </div>

        <form method="POST" action="{{ route('events.speakers.update', [$event, $speaker]) }}" class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            @include('events.speakers._form', ['speaker' => $speaker])

            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('events.speakers.index', $event) }}" class="btn-outline">Cancel</a>
                <button type="submit" class="btn-solid">Save changes</button>
            </div>
        </form>
    </div>
@endsection

