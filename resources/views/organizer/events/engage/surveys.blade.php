@extends('layouts.organizer')

@section('title', 'Surveys')
@section('page_title', 'Engage')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Surveys</div>
            </div>
        </div>

        <div class="reg-main">
            <div class="meet-upgradeCard">
                <div class="meet-upgradePill">Upgrade to unlock this feature</div>

                <div class="meet-hero">
                    <div class="meet-heroLeft">
                        <div class="meet-heroTitle">Customizable Event &amp;<br />Session Surveys</div>
                        <div class="meet-heroDesc">
                            Get feedback from your attendees through a survey form. Send it through the session, push notification, or send the link through email.
                        </div>

                        <div class="meet-actions">
                            <a href="#" class="meet-primary">Schedule a Chat</a>
                            <a href="#" class="meet-secondary">Learn More</a>
                        </div>
                    </div>

                    <div class="eng-preview eng-preview-survey" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

