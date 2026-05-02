@extends('layouts.organizer')

@section('title', 'Donation Settings')
@section('page_title', 'Donations')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Donation Settings</div>
            </div>
        </div>

        <div class="reg-main">
            <div class="don-card">
                <div class="don-cardTitle">Donation</div>

                <div class="don-fieldRow">
                    <div class="don-label">Default Donation Amount</div>
                    <div class="don-amounts">
                        <div class="don-amount">$5</div>
                        <div class="don-amount">$15</div>
                        <div class="don-amount">$30</div>
                        <div class="don-amount">$50</div>
                    </div>
                </div>

                <div class="don-grid">
                    <div class="don-field">
                        <div class="don-label">Donation Goal Amount</div>
                        <div class="don-input">$</div>
                    </div>
                    <div class="don-field don-field-toggle">
                        <div>
                            <div class="don-toggleTitle">Show goal amount</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>
                </div>

                <div class="don-editors">
                    <div class="don-editor">
                        <div class="don-label">Donation Page Description</div>
                        <div class="don-editorBox">
                            <div class="don-editorToolbar"></div>
                            <div class="don-editorArea"></div>
                        </div>
                    </div>
                    <div class="don-editor">
                        <div class="don-label">Donation Email Message</div>
                        <div class="don-editorBox">
                            <div class="don-editorToolbar"></div>
                            <div class="don-editorArea"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="don-card">
                <div class="don-cardTitle">Text to Give Preferences</div>

                <div class="don-prefGrid">
                    @foreach ([
                        'Enable recurring donations',
                        'Enable scroll on goal page',
                        'Show donor name',
                        'Show text message instructions',
                        'Collect mailing addresses',
                    ] as $label)
                        <div class="don-prefRow">
                            <div class="don-prefLabel">{{ $label }}</div>
                            <div class="reg-switch" aria-hidden="true"></div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="don-card">
                <div class="don-cardTitle">IMAGE SETTINGS</div>

                <div class="don-image">
                    <div class="don-imageLabel">Donation Goal View Page Background Image</div>
                    <div class="don-imagePreview" aria-hidden="true"></div>
                    <a href="#" class="don-changeImage">Change Image</a>
                </div>

                <div class="don-mainImageToggle">
                    <div class="don-prefLabel">Main Donation Page Image</div>
                    <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

