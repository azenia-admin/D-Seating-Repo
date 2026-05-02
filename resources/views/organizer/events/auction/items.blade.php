@extends('layouts.organizer')

@section('title', 'Add Auction Items')
@section('page_title', 'Add Auction Items')
@section('page_subtitle', '')

@section('page_actions_before_back')
    <a href="#" class="btn-secondary">Submit Demo Bid</a>
    <a href="#" class="btn-secondary">Actions</a>
    <a href="#" class="btn-primary">+ Add Item</a>
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="mb-3">
                <span class="auc-badge">Show</span>
            </div>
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
                                <th>Starting Bid ($)</th>
                                <th>Buy It Now Price ($)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="auc-dragRow">
                                    <span class="auc-drag" aria-hidden="true"></span>
                                    <span class="reg-tt-name">My First Auction Item</span>
                                </td>
                                <td>AUC</td>
                                <td>300</td>
                                <td>–</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

