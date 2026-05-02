@extends('layouts.organizer')

@section('title', 'Contact Lists')
@section('page_title', 'Engage')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Contact Lists</div>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-ghost">Manage Properties</a>
                <a href="#" class="reg-btn reg-btn-primary">+ Create List</a>
            </div>
        </div>

        <div class="reg-main">
            <div class="reg-card">
                <div class="eng-head">
                    <div class="eng-count">0 List</div>
                    <div class="reg-search">
                        <span class="reg-searchIcon" aria-hidden="true"></span>
                        <input class="reg-searchInput" type="text" placeholder="Search" />
                    </div>
                </div>

                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="att-table-empty"> </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

