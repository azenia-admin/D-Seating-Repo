@extends('layouts.organizer')

@section('title', 'Donations')
@section('page_title', 'Donations')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Donations</div>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-ghost">Submit Demo Bid</a>
                <a href="#" class="reg-btn reg-btn-ghost">Views</a>
                <a href="#" class="reg-btn reg-btn-ghost">Download</a>
            </div>
        </div>

        <div class="reg-main">
            <div class="don-subhead">
                <span class="auc-pill auc-pill-test">Test Mode</span>
            </div>

            <div class="don-kpis">
                <div class="don-kpi">
                    <div class="don-kpiTitle">Funds Raised</div>
                    <div class="don-kpiValue">$0</div>
                </div>
                <div class="don-kpi">
                    <div class="don-kpiTitle">Number of Donors</div>
                    <div class="don-kpiValue">0</div>
                </div>
            </div>

            <div class="reg-card">
                <div class="don-sectionHead">
                    <div class="don-count">0 Donor</div>
                    <div class="reg-search">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input class="reg-searchInput" type="text" placeholder="Search" />
                    </div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email Address</th>
                                <th>Date &amp; Time</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="att-table-empty">—</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

