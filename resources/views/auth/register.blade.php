<x-guest-layout :title="__('Create account')">
    <div class="mx-auto w-full max-w-[28rem]">
        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Create your account') }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                    {{ __('Start organizing events on the platform.') }}
                </p>
            </x-slot:header>

            <form
                id="organizer-register-form"
                class="space-y-5"
                method="POST"
                action="{{ route('register') }}"
                data-session-register-form
                data-register-url="{{ route('register') }}"
                data-msg-first-name-required="{{ __('Please enter your first name.') }}"
                data-msg-first-name-max="{{ __('First name may not be longer than 100 characters.') }}"
                data-msg-last-name-required="{{ __('Please enter your last name.') }}"
                data-msg-last-name-max="{{ __('Last name may not be longer than 100 characters.') }}"
                data-msg-email-required="{{ __('Please enter your email address.') }}"
                data-msg-email-invalid="{{ __('Enter a valid email address.') }}"
                data-msg-password-required="{{ __('Please enter a password.') }}"
                data-msg-password-min="{{ __('Password must be at least 8 characters.') }}"
                data-msg-password-max="{{ __('Password may not be greater than 255 characters.') }}"
                data-msg-confirm-required="{{ __('Please confirm your password.') }}"
                data-msg-confirm-mismatch="{{ __('Passwords do not match.') }}"
                data-label-processing="{{ __('Creating account...') }}"
                novalidate
            >
                @csrf

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field
                        label="{{ __('First name') }}"
                        name="first_name"
                        autocomplete="given-name"
                        :aria-required="true"
                    />
                    <x-admin.field
                        label="{{ __('Last name') }}"
                        name="last_name"
                        autocomplete="family-name"
                        :aria-required="true"
                    />
                </div>

                <x-admin.field
                    label="{{ __('Email address') }}"
                    name="email"
                    type="email"
                    autocomplete="username"
                    :aria-required="true"
                />

                <x-admin.field
                    label="{{ __('Password') }}"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    hint="{{ __('Minimum 8 characters.') }}"
                    :aria-required="true"
                />

                <x-admin.field
                    label="{{ __('Confirm password') }}"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    :aria-required="true"
                />

                <button
                    type="submit"
                    data-login-submit
                    class="flex h-11 w-full items-center justify-center rounded-md bg-app-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-app-primary-hover active:bg-slate-950 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span data-login-label>{{ __('Create account') }}</span>
                    <span data-login-loading class="hidden" aria-hidden="true"></span>
                </button>
            </form>
        </x-admin.card>

        <p class="mt-8 text-center text-sm text-app-ink-secondary">
            {{ __('Already have an account?') }}
            <a href="{{ route('login') }}" class="font-semibold text-app-accent hover:text-app-primary-hover">
                {{ __('Sign in') }}
            </a>
        </p>
    </div>
</x-guest-layout>
