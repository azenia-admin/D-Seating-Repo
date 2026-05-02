@extends('layouts.organizer')

@section('title', 'Donors')
@section('page_title', 'Fund a Need')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Donors</div>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-ghost">Views</a>
                <a href="#" class="reg-btn reg-btn-ghost">Download</a>
            </div>
        </div>

        <div class="reg-main">
            <div class="auc-subhead">
                <div class="auc-subtitle">Fund a Need</div>
                <span class="auc-pill auc-pill-test">Test Mode</span>
                <span class="auc-pill auc-pill-eye" aria-hidden="true"></span>
            </div>

            <div class="auc-kpiGrid">
                <div class="auc-kpiCard">
                    <div class="auc-kpiTitle">Ends In</div>
                    <div class="auc-timer">
                        <div class="auc-time">29</div>
                        <div class="auc-timeSep">:</div>
                        <div class="auc-time">21</div>
                        <div class="auc-timeSep">:</div>
                        <div class="auc-time">46</div>
                    </div>
                    <div class="auc-timeLabels">
                        <span>Days</span><span>Hours</span><span>Minutes</span>
                    </div>
                </div>

                <div class="auc-kpiCard">
                    <div class="auc-kpiTitle">Funds Raised</div>
                    <div class="auc-kpiSub">Total Funds</div>
                    <div class="auc-money">$0</div>
                </div>

                <div class="auc-stack">
                    <div class="auc-miniCard">
                        <div class="auc-miniTitle">Fund a Need Items</div>
                        <div class="fund-miniRow">
                            <div class="auc-miniStat"><span>Total Items</span><strong>1</strong></div>
                            <div class="auc-miniStat"><span>Items with Donations</span><strong>0</strong></div>
                        </div>
                    </div>
                    <div class="auc-miniCard">
                        <div class="auc-miniTitle">Donors</div>
                        <div class="fund-miniRow">
                            <div class="auc-miniStat"><span>Total Donors</span><strong>0</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="reg-card">
                <div class="auc-toolbar">
                    <div class="auc-count">1 Item</div>
                    <div class="auc-tools">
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
                                <th>Item Name</th>
                                <th>Item Code</th>
                                <th>Total Proceeds</th>
                                <th>Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="reg-tt-name">My Fund a Need Item</td>
                                <td>FAN</td>
                                <td>$0</td>
                                <td><span class="auc-paid">Unpaid</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

