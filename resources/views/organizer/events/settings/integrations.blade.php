@extends('layouts.organizer')

@section('title', 'Integrations')
@section('page_title', 'Settings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="int-head">
            <div class="int-title">Integration Settings</div>
        </div>

        <div class="reg-main">
            <div class="int-hero">
                <div>
                    <div class="int-heroTitle">Boost your team's workflow</div>
                    <div class="int-heroCopy">Access the Accelevents Integrations Ecosystem and learn how to take your event's management to the next level</div>
                    <a href="#" class="int-heroBtn">Explore integrations</a>
                </div>
                <div class="int-heroArt" aria-hidden="true"></div>
            </div>

            <div class="int-section">
                <div class="int-sectionTitle">CRM &amp; Marketing Automation</div>
                <div class="int-grid">
                    <div class="int-card"><div class="int-cardName">HubSpot</div><div class="int-pill">Not Connected</div></div>
                    <div class="int-card"><div class="int-cardName">Marketo</div><div class="int-pill">Not Connected</div></div>
                    <div class="int-card"><div class="int-cardName">Salesforce</div><div class="int-pill">Not Connected</div></div>
                    <div class="int-card"><div class="int-cardName">Pardot</div><div class="int-pill">Not Connected</div></div>
                    <div class="int-card"><div class="int-cardName">Google Sheet</div><div class="int-pill">Not Connected</div></div>
                    <div class="int-card"><div class="int-cardName">Oracle Eloqua</div><div class="int-pill">Not Connected</div></div>
                </div>
            </div>

            <div class="int-section">
                <div class="int-sectionTitle">Analytics, Integration &amp; Ticketing Platforms</div>
                <div class="int-grid">
                    <div class="int-card"><div class="int-cardName">Google Analytics</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Facebook Pixel</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Zapier</div><div class="int-pill">Not Connected</div></div>
                    <div class="int-card"><div class="int-cardName">LinkedIn Tracking Partner</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Cvent</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Tray</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Sched</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Sessionboard</div><a href="#" class="int-config">Configure</a></div>
                    <div class="int-card"><div class="int-cardName">Zoom</div><div class="int-pill">Configure</div></div>
                    <div class="int-card"><div class="int-cardName">EdgeReg by Cadmium</div><div class="int-pill">Configure</div></div>
                    <div class="int-card"><div class="int-cardName">Swapcard</div><div class="int-pill">Configure</div></div>
                </div>
            </div>

            <div class="int-custom">
                <div class="int-customTop">
                    <div>
                        <div class="int-customTitle">Custom Scripts <span class="int-badge">Upgrade</span></div>
                        <div class="int-customCopy">Add custom scripts to the Event Hub</div>
                    </div>
                    <a href="#" class="int-customBtn">Add Custom Script</a>
                </div>
            </div>
        </div>
    </div>
@endsection

