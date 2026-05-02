@extends('layouts.guest')

@section('title', __('Invalid invitation'))

@section('content')
    <div class="mx-auto max-w-md px-4 py-16 text-center">
        <h1 class="text-xl font-semibold text-slate-900">{{ __('Invitation not valid') }}</h1>
        <p class="mt-2 text-slate-600">{{ __('This invitation link is no longer valid or has been revoked.') }}</p>
        <a href="{{ url('/') }}" class="mt-6 inline-block text-indigo-600 hover:underline">{{ __('Back to home') }}</a>
    </div>
@endsection
