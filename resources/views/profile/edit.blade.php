@extends('layouts.organizer')

@section('title', __('Profile'))
@section('page_title', __('Profile'))
@section('page_subtitle', __('Update your name, email, password, and account security.'))

@section('content')
    <div class="page-container-tight">
        <div class="ed-page ed-event-form-shell space-y-6">
            @include('profile.partials.update-profile-information-form')
            @include('profile.partials.update-password-form')
            @include('profile.partials.delete-user-form')
        </div>
    </div>
@endsection
