@extends('layouts.organizer')

@section('title', __('Accept invitation'))

@section('content')
    <div class="reg-page">
        <div class="reg-main mx-auto max-w-lg">
            <div class="reg-card p-8">
                <h1 class="text-xl font-semibold text-slate-900">{{ __('Join :event', ['event' => $event->name]) }}</h1>
                <p class="mt-2 text-slate-600">
                    {{ __('You were invited as :role.', [
                        'role' => $eventTeamMember->role === \App\Models\EventTeamMember::ROLE_EVENT_ADMIN
                            ? __('Event admin')
                            : __('Event staff'),
                    ]) }}
                </p>
                <form method="POST" action="{{ route('event-team-invitation.accept', $eventTeamMember) }}" class="mt-6">
                    @csrf
                    <button type="submit" class="reg-btn reg-btn-primary w-full justify-center">
                        {{ __('Accept and continue') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
