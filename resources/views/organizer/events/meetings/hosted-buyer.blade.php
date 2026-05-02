@extends('layouts.organizer')

@section('title', 'Hosted Buyer')
@section('page_title', 'Meetings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Hosted Buyer</div>
            </div>
        </div>

        <div class="reg-main">
            <div class="hb-banner">
                <div class="hb-left">
                    <div class="hb-title">Connect the right people<br />with intelligent<br />matchmaking</div>
                    <div class="hb-desc">
                        Streamline your Hosted Buyer program. Build curated selection pages, collect participant preferences, and automatically generate optimized meeting schedules for everyone based on their preferences.
                    </div>
                    <a href="#" class="hb-btn">Schedule a Chat</a>
                </div>
                <div class="hb-right" aria-hidden="true"></div>
            </div>

            <div class="hb-how">
                <div class="hb-howTitle">How does it work?</div>
                <div class="hb-howSub">Launch a successful hosted buyer program in three simple steps.</div>

                <div class="hb-steps">
                    <div class="hb-step">
                        <div class="hb-ico" aria-hidden="true"></div>
                        <div class="hb-stepTitle">Create Selection Pages</div>
                        <div class="hb-stepDesc">Define which groups can participate and set the timeline for meeting selections.</div>
                    </div>
                    <div class="hb-step">
                        <div class="hb-ico hb-ico-2" aria-hidden="true"></div>
                        <div class="hb-stepTitle">Collect Participant Preferences</div>
                        <div class="hb-stepDesc">Participants browse profiles and select who they want to meet.</div>
                    </div>
                    <div class="hb-step">
                        <div class="hb-ico hb-ico-3" aria-hidden="true"></div>
                        <div class="hb-stepTitle">Generate Meeting Schedules</div>
                        <div class="hb-stepDesc">Use our algorithm to generate meetings based on mutual preferences and availability.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

