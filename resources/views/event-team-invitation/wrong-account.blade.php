<x-guest-layout :title="__('Wrong account')">
    <div class="mx-auto w-full max-w-[30rem]">
        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Wrong account') }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                    {{ __('This invitation was sent to :email. Sign in with that account to continue.', ['email' => $inviteEmail]) }}
                </p>
                @if (! empty($currentEmail))
                    <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                        {!! __('You are currently signed in as <strong>:email</strong>.', ['email' => e($currentEmail)]) !!}
                    </p>
                @endif
            </x-slot:header>

            <div class="space-y-3">
                <a
                    href="{{ route('organizer.dashboard') }}"
                    class="flex h-11 w-full items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-sm font-semibold text-app-ink transition-colors hover:bg-slate-50"
                >
                    {{ __('Cancel and stay in current account') }}
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex h-11 w-full items-center justify-center rounded-md bg-app-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-app-primary-hover active:bg-slate-950"
                    >
                        {{ __('Sign out and log in with invited account') }}
                    </button>
                </form>

                <p class="text-xs leading-relaxed text-app-ink-secondary">
                    {{ __('After sign out, use the login page to sign in with :email. You will return to this invitation automatically.', ['email' => $inviteEmail]) }}
                </p>
            </div>
        </x-admin.card>
    </div>
</x-guest-layout>
