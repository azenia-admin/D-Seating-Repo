<x-guest-layout :title="__('Accept invitation')">
    <div class="mx-auto w-full max-w-[28rem]">
        <x-admin.card
            class="shadow-[0_4px_24px_-4px_rgb(15_23_42_/_0.1),0_2px_8px_-2px_rgb(15_23_42_/_0.05)] ring-1 ring-slate-900/[0.035]"
        >
            <x-slot:header>
                <h1 class="text-xl font-semibold tracking-tight text-app-ink">{{ __('Join :event', ['event' => $event->name]) }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-app-ink-secondary">
                    {{ __('Create your password to finish joining this event team as :role.', [
                        'role' => $eventTeamMember->role === \App\Models\EventTeamMember::ROLE_EVENT_ADMIN
                            ? __('Event admin')
                            : __('Event staff'),
                    ]) }}
                </p>
            </x-slot:header>

            <form method="POST" action="{{ $setupActionUrl }}" class="space-y-5" novalidate>
                @csrf

                <div class="space-y-2">
                    <p class="block text-sm font-medium text-app-ink-secondary">{{ __('Email') }}</p>
                    <p class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-app-ink">{{ $eventTeamMember->invite_email }}</p>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field
                        label="{{ __('First name') }}"
                        name="first_name"
                        autocomplete="given-name"
                        :input-value="$eventTeamMember->invite_first_name"
                        :aria-required="true"
                    />
                    <x-admin.field
                        label="{{ __('Last name') }}"
                        name="last_name"
                        autocomplete="family-name"
                        :input-value="$eventTeamMember->invite_last_name"
                        :aria-required="true"
                    />
                </div>

                <x-admin.field
                    label="{{ __('Password') }}"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    :aria-required="true"
                />
                <x-admin.field
                    label="{{ __('Confirm password') }}"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    :aria-required="true"
                />

                <div class="pt-1">
                    <button
                        type="submit"
                        class="flex h-11 w-full items-center justify-center rounded-md bg-app-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-app-primary-hover active:bg-slate-950 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ __('Create account and join') }}
                    </button>
                </div>
            </form>
        </x-admin.card>
    </div>
</x-guest-layout>
