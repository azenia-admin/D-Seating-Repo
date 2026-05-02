@extends('layouts.organizer')

@section('title', 'Create Event • Step 1')
@section('page_title', 'Create Event')
@section('page_subtitle')
    @php
        $fundraisingSelected = in_array('fundraising', old('modules', $selected ?? []), true);
    @endphp
    <span data-wizard-subtitle-2 class="{{ $fundraisingSelected ? 'hidden' : '' }}">{{ __('Step 1 of 2 — select which modules your event needs.') }}</span>
    <span data-wizard-subtitle-3 class="{{ ! $fundraisingSelected ? 'hidden' : '' }}">{{ __('Step 1 of 3 — select which modules your event needs.') }}</span>
@endsection

@section('content')
    @php
        $fundraisingSelected = in_array('fundraising', old('modules', $selected ?? []), true);
    @endphp
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <div data-wizard-step1-rails>
            <div data-wizard-rail-mode="2" class="{{ $fundraisingSelected ? 'hidden' : '' }}">
                @include('events.wizard._steps', ['displayStep' => 1, 'totalSteps' => 2])
            </div>
            <div data-wizard-rail-mode="3" class="{{ ! $fundraisingSelected ? 'hidden' : '' }}">
                @include('events.wizard._steps', ['displayStep' => 1, 'totalSteps' => 3])
            </div>
        </div>

        <form method="POST" action="{{ route('events.wizard.step1.store') }}" class="form-wrap mx-auto w-full" data-wizard-step1>
            @csrf

            <div class="form-card">
                <section>
                    <h2 class="section-title">Select event elements</h2>
                    <p class="section-desc">These choices enable related sections in your dashboard.</p>

                    @php
                        $options = [
                            'registration' => 'Registration',
                            'fundraising' => 'Fundraising',
                            'expo' => 'Expo',
                            'sessions' => 'Sessions',
                            'networking' => 'Networking',
                            'main_stage' => 'Main Stage Sessions',
                        ];
                    @endphp

                    <div class="option-grid">
                        @foreach ($options as $key => $label)
                            @php
                                $checked = in_array($key, old('modules', $selected ?? []), true);
                            @endphp
                            <label class="option-card {{ $checked ? 'option-card-on' : 'option-card-off' }}">
                                <input type="checkbox" name="modules[]" value="{{ $key }}" class="checkbox" @checked($checked) />
                                <span>
                                    <span class="option-title">{{ $label }}</span>
                                    <span class="option-desc">Enable {{ $label }} features.</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('modules')
                        <p class="help-text help-text-error mt-3">{{ $message }}</p>
                    @enderror
                    @if ($errors->has('modules.*'))
                        <p class="help-text help-text-error mt-3">{{ $errors->first('modules.*') }}</p>
                    @endif
                </section>

                <div class="form-actions">
                    <a href="{{ route('organizer.events.index') }}" class="btn-ghost">Cancel</a>
                    <button type="submit" class="btn-solid" disabled data-wizard-step1-next>Continue</button>
                </div>
            </div>
        </form>
    </div>
@endsection

