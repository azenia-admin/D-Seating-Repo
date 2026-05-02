@extends('layouts.organizer')

@section('title', 'Push Notifications')
@section('page_title', 'Engage')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Push Notifications</div>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-primary">+ Create New</a>
            </div>
        </div>

        <div class="reg-main">
            <div class="reg-card">
                <div class="eng-head">
                    <div class="eng-count">0 Notification</div>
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
                                <th>Title</th>
                                <th>Date &amp; Time</th>
                                <th>Devices</th>
                                <th>Audience</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="att-table-empty"> </td>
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

