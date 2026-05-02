@extends('layouts.admin-guest')

@section('title', __('Admin sign in'))

@section('content')
    <div class="mx-auto w-full max-w-[26rem]">
        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Admin sign in') }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">{{ __('Use your administrator credentials to continue.') }}</p>
            </x-slot:header>

            <form
                id="admin-login-form"
                class="space-y-6"
                method="POST"
                action="{{ route('admin.login.attempt') }}"
                data-session-login-form
                data-login-url="{{ route('admin.login.attempt') }}"
                data-msg-email-required="{{ __('Please enter your email address.') }}"
                data-msg-email-invalid="{{ __('Enter a valid email address.') }}"
                data-msg-password-required="{{ __('Please enter your password.') }}"
                data-msg-password-max="{{ __('Password may not be greater than 255 characters.') }}"
                data-label-processing="{{ __('Processing...') }}"
                novalidate
            >
                @csrf
                <x-admin.field
                    label="{{ __('Email') }}"
                    name="email"
                    type="email"
                    autocomplete="username"
                    :aria-required="true"
                />
                <x-admin.field
                    label="{{ __('Password') }}"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    :aria-required="true"
                />
                <div class="flex items-center gap-2.5">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        class="h-4 w-4 rounded border-slate-300 text-app-accent focus:ring-2 focus:ring-app-focus/25"
                    />
                    <label for="remember" class="text-sm text-app-ink-secondary">{{ __('Remember me') }}</label>
                </div>
                <button
                    type="submit"
                    data-login-submit
                    class="flex h-11 w-full items-center justify-center rounded-md bg-app-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-app-primary-hover active:bg-slate-950 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span data-login-label>{{ __('Sign in') }}</span>
                    <span data-login-loading class="hidden" aria-hidden="true"></span>
                </button>
            </form>
        </x-admin.card>
        <p class="mt-8 text-center text-xs leading-relaxed text-app-muted">
            {{ __('Protected area. Unauthorized access is prohibited.') }}
        </p>
    </div>
@endsection
