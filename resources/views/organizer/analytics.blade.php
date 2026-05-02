@extends('layouts.organizer')

@section('title', 'Event Analytics')
@section('page_title', 'Event Ticketing')
@section('page_subtitle', 'Analytics overview (UI preview).')

@section('content')
    <div class="analytics-page">
        {{-- SECTION 1 --}}
        <div class="analytics-grid-2">
            <div class="analytics-card">
                <div class="analytics-card-head">
                    <div class="analytics-card-title">Trailing 7 days traffic</div>
                    <button type="button" class="analytics-dropdown">
                        <span>Last week</span>
                        <span class="analytics-caret" aria-hidden="true"></span>
                    </button>
                </div>
                <div class="analytics-chart">
                    <div class="analytics-chart-grid" aria-hidden="true"></div>
                </div>
            </div>

            <div class="analytics-card">
                <div class="analytics-card-head">
                    <div class="analytics-card-title">Net Sales <span class="analytics-money">$0.00</span></div>
                    <div class="analytics-tabs" role="tablist" aria-label="Net sales range">
                        <button type="button" class="analytics-tab" role="tab" aria-selected="false">Hourly</button>
                        <button type="button" class="analytics-tab analytics-tab-active" role="tab" aria-selected="true">Day</button>
                        <button type="button" class="analytics-tab" role="tab" aria-selected="false">Week</button>
                        <button type="button" class="analytics-tab" role="tab" aria-selected="false">Month</button>
                    </div>
                </div>
                <div class="analytics-chart">
                    <div class="analytics-chart-grid" aria-hidden="true"></div>
                </div>
            </div>
        </div>

        {{-- SECTION 2 --}}
        <div class="analytics-card">
            <div class="analytics-card-head">
                <div class="analytics-card-title">Sales by Ticket Type</div>
            </div>
            <div class="analytics-ticket-row">
                <div class="analytics-ticket-meta">
                    <div class="analytics-ticket-name">Free Admission</div>
                    <div class="analytics-ticket-sub">0 / 100</div>
                </div>
                <div class="analytics-progress">
                    <div class="analytics-progress-bar analytics-progress-0"></div>
                </div>
            </div>
        </div>

        {{-- SECTION 3 --}}
        <div class="analytics-card">
            <div class="analytics-card-head">
                <div class="analytics-card-title">Attendee Analysis</div>
                <div class="analytics-filters">
                    <button type="button" class="analytics-dropdown">
                        <span>Select Ticket Type</span>
                        <span class="analytics-caret" aria-hidden="true"></span>
                    </button>
                    <button type="button" class="analytics-dropdown">
                        <span>Select Date</span>
                        <span class="analytics-caret" aria-hidden="true"></span>
                    </button>
                </div>
            </div>
            <div class="analytics-empty">
                <div class="analytics-empty-text">No Data Available</div>
            </div>
        </div>

        {{-- SECTION 4 --}}
        <div class="analytics-card">
            <div class="analytics-card-head">
                <div class="analytics-card-title">UTM Data Analysis</div>
                <div class="analytics-filters">
                    <button type="button" class="analytics-dropdown">
                        <span>UTM Term</span>
                        <span class="analytics-caret" aria-hidden="true"></span>
                    </button>
                </div>
            </div>
            <div class="analytics-empty">
                <div class="analytics-empty-text">No Data Available</div>
            </div>
        </div>

        {{-- SECTION 5 --}}
        <div class="analytics-section-head">
            <div class="analytics-section-title">Recent Orders</div>
            <div class="analytics-search">
                <input type="text" class="analytics-search-input" placeholder="Search" />
            </div>
        </div>

        <div class="analytics-card">
            <div class="analytics-table-wrap">
                <table class="analytics-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Buyer</th>
                            <th>QTY</th>
                            <th>Price</th>
                            <th>Refunded</th>
                            <th>Date &amp; Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="6">
                                <div class="analytics-orders-empty">
                                    <div class="analytics-orders-count">0 Order</div>
                                    <div class="analytics-spinner" aria-label="Loading"></div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

