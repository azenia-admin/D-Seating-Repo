<section class="ed-card">
    <header class="mb-6">
        <h2 class="ed-section-title">{{ __('Profile information') }}</h2>
        <p class="ed-section-desc">{{ __("Update your account's profile information and email address.") }}</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form
        method="post"
        action="{{ route('profile.update') }}"
        class="space-y-6"
        data-profile-ajax
        data-label-processing="{{ __('Saving…') }}"
    >
        @csrf
        @method('patch')

        <div class="ed-grid-2">
            <div>
                <label class="ed-label" for="first_name">{{ __('First name') }} <span class="ed-required" aria-hidden="true">*</span></label>
                <input
                    id="first_name"
                    name="first_name"
                    type="text"
                    class="ed-input"
                    value="{{ old('first_name', $user->first_name) }}"
                    required
                    autofocus
                    autocomplete="given-name"
                />
                @php $firstNameErr = $errors->first('first_name'); @endphp
                <p data-field-error="first_name" class="ed-help-text ed-error {{ $firstNameErr ? '' : 'hidden' }}" role="alert">{{ $firstNameErr }}</p>
            </div>

            <div>
                <label class="ed-label" for="last_name">{{ __('Last name') }} <span class="ed-required" aria-hidden="true">*</span></label>
                <input
                    id="last_name"
                    name="last_name"
                    type="text"
                    class="ed-input"
                    value="{{ old('last_name', $user->last_name) }}"
                    required
                    autocomplete="family-name"
                />
                @php $lastNameErr = $errors->first('last_name'); @endphp
                <p data-field-error="last_name" class="ed-help-text ed-error {{ $lastNameErr ? '' : 'hidden' }}" role="alert">{{ $lastNameErr }}</p>
            </div>
        </div>

        <div>
            <label class="ed-label" for="email">{{ __('Email') }} <span class="ed-required" aria-hidden="true">*</span></label>
            <input
                id="email"
                name="email"
                type="email"
                class="ed-input"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
            />
            @php $emailErr = $errors->first('email'); @endphp
            <p data-field-error="email" class="ed-help-text ed-error {{ $emailErr ? '' : 'hidden' }}" role="alert">{{ $emailErr }}</p>

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="ed-space-top rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <p class="m-0">
                        {{ __('Your email address is unverified.') }}
                        <button
                            form="send-verification"
                            type="submit"
                            class="ed-link m-0 inline border-0 bg-transparent p-0 font-semibold underline decoration-[var(--color-primary)]"
                        >
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 mb-0 font-medium text-emerald-800">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="btn-primary" data-profile-submit>
                <span data-profile-submit-label>{{ __('Save changes') }}</span>
                <span data-profile-submit-loading class="hidden">{{ __('Saving…') }}</span>
            </button>
        </div>
    </form>
</section>
