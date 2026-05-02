@extends('layouts.organizer')

@section('title', 'Taxes')
@section('page_title', 'Settings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="pay-head">
            <div class="pay-title">Payment Processing</div>
            @include('organizer.events.settings._payment-tabs', ['event' => $event, 'paymentTab' => $paymentTab ?? 'taxes'])
        </div>

        <div class="reg-main">
            <div class="pay-card">
                <div class="pay-info mb-6">
                    <p class="text-sm text-slate-700">
                        {{ __('Add your organisation tax identifier (e.g. VAT, EIN, ABN). When set, it appears on booking confirmation emails so buyers have it for their records.') }}
                    </p>
                </div>

                <form method="post" action="{{ route('organizer.events.settings.payment.taxes.update', ['event' => $event]) }}" class="space-y-4">
                    @csrf
                    <div class="oam-field-block">
                        <label class="oam-field-label" for="tax_id">{{ __('Tax ID number (optional)') }}</label>
                        <p class="oam-field-help">{{ __('Shown on order confirmation emails when provided.') }}</p>
                        <input
                            id="tax_id"
                            name="tax_id"
                            class="oam-field-input @error('tax_id') border-red-500 @enderror"
                            type="text"
                            value="{{ old('tax_id', $settings->tax_id) }}"
                            maxlength="120"
                            autocomplete="organization"
                            placeholder="{{ __('e.g. GB123456789, 12-3456789') }}"
                        />
                        @error('tax_id')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="oam-field-actions">
                        <button type="submit" class="reg-btn reg-btn-primary">{{ __('Save tax settings') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
