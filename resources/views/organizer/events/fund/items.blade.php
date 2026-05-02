@extends('layouts.organizer')

@section('title', 'Add Fund a Need Items')
@section('page_title', 'Fund a Need')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Add Fund a Need Items</div>
                <span class="auc-badge">Show</span>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-ghost">Submit Demo Bid</a>
                <a href="#" class="reg-btn reg-btn-ghost">Actions</a>
                <a href="#" class="reg-btn reg-btn-primary">+ Add Item</a>
            </div>
        </div>

        <div class="reg-main">
            <div class="reg-card">
                <div class="auc-toolbar">
                    <div class="auc-count">1 Item</div>
                    <div class="reg-search">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input class="reg-searchInput" type="text" placeholder="Search" />
                    </div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Item Code</th>
                                <th>Amount ($)</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="auc-dragRow">
                                    <span class="auc-drag" aria-hidden="true"></span>
                                    <span class="reg-tt-name">My Fund a Need Item</span>
                                </td>
                                <td>FAN</td>
                                <td>300</td>
                                <td class="reg-td-actions">
                                    <button type="button" class="fund-more" aria-label="More"></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="reg-pagination">
                    <div class="reg-pageSize">25 per page</div>
                    <div class="reg-pages">
                        <span class="reg-pageNum reg-pageNum-active">1</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

