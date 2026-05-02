<x-guest-layout :title="__('Sign in')">
    <div class="mx-auto w-full max-w-[26rem]">
        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Sign in') }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                    {{ __('Use your organizer account to manage events and registrations.') }}
                </p>
            </x-slot:header>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form
                id="organizer-login-form"
                class="space-y-6"
                method="POST"
                action="{{ route('login') }}"
                data-session-login-form
                data-login-url="{{ route('login') }}"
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
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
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
                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            class="text-sm font-medium text-app-accent hover:text-app-primary"
                        >
                            {{ __('Forgot password?') }}
                        </a>
                    @endif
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

        @if (Route::has('register'))
            <p class="mt-8 text-center text-sm text-app-ink-secondary">
                {{ __('No account yet?') }}
                <a href="{{ route('register') }}" class="font-semibold text-app-accent hover:text-app-primary">
                    {{ __('Create one') }}
                </a>
            </p>
        @endif
    </div>
</x-guest-layout>
