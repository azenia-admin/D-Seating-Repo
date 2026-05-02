<section class="ed-card border-red-200/80 bg-red-50/30">
    <header class="mb-6">
        <h2 class="ed-section-title text-red-900">{{ __('Delete account') }}</h2>
        <p class="ed-section-desc text-red-900/80">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <button
        type="button"
        class="btn-secondary border-red-200 text-sm font-semibold text-red-700 hover:bg-red-50"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >
        {{ __('Delete account') }}
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form
            method="post"
            action="{{ route('profile.destroy') }}"
            class="p-6"
            data-profile-ajax
            data-label-processing="{{ __('Deleting…') }}"
        >
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <label for="password" class="sr-only">{{ __('Password') }}</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="ed-input max-w-md"
                    placeholder="{{ __('Password') }}"
                    autocomplete="current-password"
                />
                @php $delPwErr = $errors->userDeletion->first('password'); @endphp
                <p data-field-error="password" class="ed-help-text ed-error {{ $delPwErr ? '' : 'hidden' }} mt-2" role="alert">{{ $delPwErr }}</p>
            </div>

            <div class="mt-8 flex flex-wrap justify-end gap-3">
                <x-secondary-button type="button" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <button
                    type="submit"
                    class="btn-secondary border-red-300 bg-white text-sm font-semibold text-red-700 hover:bg-red-50"
                    data-profile-submit
                >
                    <span data-profile-submit-label>{{ __('Delete account') }}</span>
                    <span data-profile-submit-loading class="hidden">{{ __('Deleting…') }}</span>
                </button>
            </div>
        </form>
    </x-modal>
</section>
