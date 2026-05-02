@extends('layouts.organizer')

@section('title', 'All Meetings')
@section('page_title', 'Meetings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">All Meetings</div>
            </div>
        </div>

        <div class="reg-main">
            <div class="meet-upgradeCard">
                <div class="meet-upgradePill">Upgrade to unlock this feature</div>

                <div class="meet-hero">
                    <div class="meet-heroLeft">
                        <div class="meet-heroTitle">Meeting Scheduler<br />Wizard</div>
                        <div class="meet-heroDesc">
                            Boost your event's networking power! Our tool lets organizers easily arrange key meetings for attendees, ensuring they make meaningful connections.
                        </div>

                        <div class="meet-actions">
                            <a href="#" class="meet-primary">Schedule a Chat</a>
                            <a href="#" class="meet-secondary">Learn More</a>
                        </div>
                    </div>

                    <div class="meet-heroRight" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

