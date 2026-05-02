<section class="ed-card">
    <header class="mb-6">
        <h2 class="ed-section-title">{{ __('Update password') }}</h2>
        <p class="ed-section-desc">{{ __('Ensure your account is using a long, random password to stay secure.') }}</p>
    </header>

    <form
        method="post"
        action="{{ route('password.update') }}"
        class="space-y-6"
        data-profile-ajax
        data-label-processing="{{ __('Saving…') }}"
    >
        @csrf
        @method('put')

        <div>
            <label class="ed-label" for="update_password_current_password">{{ __('Current password') }}</label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                class="ed-input"
                autocomplete="current-password"
            />
            @php $curErr = $errors->updatePassword->first('current_password'); @endphp
            <p data-field-error="current_password" class="ed-help-text ed-error {{ $curErr ? '' : 'hidden' }}" role="alert">{{ $curErr }}</p>
        </div>

        <div>
            <label class="ed-label" for="update_password_password">{{ __('New password') }}</label>
            <input
                id="update_password_password"
                name="password"
                type="password"
                class="ed-input"
                autocomplete="new-password"
            />
            @php $pwErr = $errors->updatePassword->first('password'); @endphp
            <p data-field-error="password" class="ed-help-text ed-error {{ $pwErr ? '' : 'hidden' }}" role="alert">{{ $pwErr }}</p>
        </div>

        <div>
            <label class="ed-label" for="update_password_password_confirmation">{{ __('Confirm password') }}</label>
            <input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                class="ed-input"
                autocomplete="new-password"
            />
            @php $pwConfErr = $errors->updatePassword->first('password_confirmation'); @endphp
            <p data-field-error="password_confirmation" class="ed-help-text ed-error {{ $pwConfErr ? '' : 'hidden' }}" role="alert">{{ $pwConfErr }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="btn-primary" data-profile-submit>
                <span data-profile-submit-label>{{ __('Save password') }}</span>
                <span data-profile-submit-loading class="hidden">{{ __('Saving…') }}</span>
            </button>
        </div>
    </form>
</section>
