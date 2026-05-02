@extends('layouts.organizer')

@section('title', 'Create Event • Step 2')
@section('page_title', 'Create Event')
@section('page_subtitle', 'Step 2 of 3 — select fundraising tools.')

@section('content')
    @include('events.wizard._steps', ['displayStep' => 2, 'totalSteps' => 3])

    <form method="POST" action="{{ route('events.wizard.step2.store') }}" class="form-wrap" data-wizard-step2>
        @csrf

        <div class="form-card">
            <section>
                <h2 class="section-title">Fundraising tools</h2>
                <p class="section-desc">
                    @if (in_array('fundraising', $modules ?? [], true))
                        Fundraising is enabled. Select at least one tool to continue.
                    @else
                        Fundraising is not selected in Step 1. You can continue without choosing tools.
                    @endif
                </p>

                @php
                    $options = [
                        'donation_page' => 'Donation Page',
                        'auction' => 'Auction',
                        'fund_a_need' => 'Fund a Need',
                        'raffle' => 'Raffle',
                        'text_to_give' => 'Text to Give',
                    ];
                @endphp

                <div class="option-grid">
                    @foreach ($options as $key => $label)
                        @php
                            $checked = in_array($key, old('fundraising_tools', $selected ?? []), true);
                        @endphp
                        <label class="option-card {{ $checked ? 'option-card-on' : 'option-card-off' }}">
                            <input type="checkbox" name="fundraising_tools[]" value="{{ $key }}" class="checkbox" @checked($checked) />
                            <span>
                                <span class="option-title">{{ $label }}</span>
                                <span class="option-desc">Enable {{ $label }} features.</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            <div class="form-actions">
                <a href="{{ route('events.wizard.step1') }}" class="btn-ghost">Back</a>
                <button type="submit" class="btn-solid">Continue</button>
            </div>
        </div>
    </form>
@endsection

