<x-guest-layout :title="__('Verify your email')">
    <div class="mx-auto w-full max-w-[28rem]">
        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Verify your email') }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                    {{ __('Check your inbox for a message from us and click the link to activate your account.') }}
                </p>
            </x-slot:header>

            <div class="space-y-6">
                <p class="text-sm leading-relaxed text-app-ink-secondary">
                    {{ __("Didn't get the email? Check spam, or resend the verification link below.") }}
                </p>

                @if (session('status') == 'verification-link-sent')
                    <div
                        class="rounded-xl border border-emerald-200/80 bg-emerald-50 px-4 py-3 text-sm leading-relaxed text-emerald-900"
                        role="status"
                    >
                        {{ __('A new verification link has been sent to the email address you provided during registration.') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}" class="space-y-4">
                    @csrf
                    <button
                        type="submit"
                        class="flex h-11 w-full items-center justify-center rounded-md bg-app-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-app-primary-hover active:bg-slate-950"
                    >
                        {{ __('Resend verification email') }}
                    </button>
                </form>

                <div class="border-t border-app-border pt-6 text-center">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="text-sm font-medium text-app-accent transition-colors hover:text-app-primary-hover"
                        >
                            {{ __('Log out') }}
                        </button>
                    </form>
                    <p class="mt-2 text-xs text-app-ink-secondary">
                        {{ __('Use another account? Sign out and sign in with a different email.') }}
                    </p>
                </div>
            </div>
        </x-admin.card>
    </div>
</x-guest-layout>
