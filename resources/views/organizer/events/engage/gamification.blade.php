@extends('layouts.organizer')

@section('title', 'Gamification')
@section('page_title', 'Engage')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Gamification</div>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-ghost">Download</a>
                <a href="#" class="reg-btn reg-btn-ghost eng-lockedBtn">
                    <span>Create New</span>
                    <span class="reg-subnav-lock" aria-hidden="true"></span>
                </a>
            </div>
        </div>

        <div class="reg-main">
            <div class="reg-card">
                <div class="eng-tabs">
                    <a href="#" class="eng-tab eng-tab-active">Challenges</a>
                    <a href="#" class="eng-tab">Tiers</a>
                </div>

                <div class="eng-head eng-head-top">
                    <div class="eng-count">1 Challenge</div>
                    <div class="eng-tools">
                        <div class="reg-search">
                            <span class="reg-searchIcon" aria-hidden="true"></span>
                            <input class="reg-searchInput" type="text" placeholder="Search" />
                        </div>
                        <a href="#" class="reg-btn reg-btn-ghost">Filter</a>
                    </div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Start Date &amp; Time</th>
                                <th>End Date &amp; Time</th>
                                <th>Area</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="reg-tt-name">Default Challenge</td>
                                <td>Standard…</td>
                                <td>May 08 2026 at 9:00 AM</td>
                                <td>May 14 2026 at 11:59 PM</td>
                                <td>Expo</td>
                                <td class="reg-td-actions">
                                    <button type="button" class="fund-more" aria-label="More"></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

