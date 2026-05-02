<x-guest-layout :title="__('Reset password')">
    <div class="mx-auto w-full max-w-[26rem]">

        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                {{-- Icon --}}
                <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 ring-1 ring-teal-200">
                    <svg class="h-5 w-5 text-app-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                    </svg>
                </div>

                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Forgot your password?') }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                    {{ __("No problem. Enter your email address and we'll send you a reset link right away.") }}
                </p>
            </x-slot:header>

            {{-- Session status (link sent confirmation) --}}
            @if (session('status'))
                <div class="mb-5 flex items-start gap-3 rounded-lg border border-app-success-border bg-app-success-bg px-4 py-3.5"
                     style="background-color:var(--color-success-bg);border-color:var(--color-success-border);">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" style="color:var(--color-success-text);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-sm font-medium" style="color:var(--color-success-text);">
                        {{ session('status') }}
                    </p>
                </div>
            @endif

            <form class="space-y-5" method="POST" action="{{ route('password.email') }}">
                @csrf

                <x-admin.field
                    label="{{ __('Email address') }}"
                    name="email"
                    type="email"
                    autocomplete="username"
                    :aria-required="true"
                />

                <button
                    type="submit"
                    class="flex h-11 w-full items-center justify-center gap-2 rounded-md bg-app-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-app-primary-hover active:bg-slate-950 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    {{ __('Send reset link') }}
                </button>
            </form>
        </x-admin.card>

        <p class="mt-8 text-center text-sm text-app-ink-secondary">
            {{ __('Remembered your password?') }}
            <a
                href="{{ route('login') }}"
                class="font-semibold text-app-accent hover:text-app-primary-hover"
            >
                {{ __('Back to sign in') }}
            </a>
        </p>
    </div>
</x-guest-layout>
