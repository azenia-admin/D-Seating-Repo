@extends('layouts.organizer')

@section('title', 'Bidders & Winners')
@section('page_title', 'Bidders & Winners')
@section('page_subtitle', '')

@section('page_actions_before_back')
    <a href="#" class="btn-secondary">Views</a>
    <a href="#" class="btn-secondary">Download</a>
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="auc-subhead">
                <div class="auc-subtitle">Auction</div>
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
                        <div class="auc-time">54</div>
                    </div>
                    <div class="auc-timeLabels">
                        <span>Days</span><span>Hours</span><span>Minutes</span>
                    </div>
                </div>

                <div class="auc-kpiCard">
                    <div class="auc-kpiTitle">Total Bid Value</div>
                    <div class="auc-kpiSub">Total Value</div>
                    <div class="auc-money">$0</div>
                </div>

                <div class="auc-stack">
                    <div class="auc-miniCard">
                        <div class="auc-miniTitle">Auction Items</div>
                        <div class="auc-miniRow">
                            <div class="auc-miniStat"><span>Total Items</span><strong>1</strong></div>
                            <div class="auc-miniStat"><span>Items with Bids</span><strong>0</strong></div>
                            <div class="auc-miniStat"><span>Items Paid for</span><strong>0</strong></div>
                        </div>
                    </div>
                    <div class="auc-miniCard">
                        <div class="auc-miniTitle">Bids</div>
                        <div class="auc-miniRow">
                            <div class="auc-miniStat"><span>Total Bidders</span><strong>0</strong></div>
                            <div class="auc-miniStat"><span>Total Bids</span><strong>0</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="auc-tabs">
                <a href="#" class="auc-tab auc-tab-active">Items</a>
                <a href="#" class="auc-tab">Winners</a>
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
                                <th>Highest Bidder</th>
                                <th>Current Bid</th>
                                <th>Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="reg-tt-name">My First Auction Item</td>
                                <td>AUC</td>
                                <td>–</td>
                                <td>–</td>
                                <td><span class="auc-paid">Unpaid</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

