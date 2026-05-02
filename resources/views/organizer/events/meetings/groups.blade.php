@extends('layouts.organizer')

@section('title', 'Groups')
@section('page_title', 'Meetings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Groups</div>
            </div>
            <div class="reg-top-right">
                <a href="#" class="reg-btn reg-btn-primary">+ Create Group</a>
            </div>
        </div>

        <div class="reg-main">
            <div class="meet-emptyCard">
                <div class="meet-emptyIcon" aria-hidden="true"></div>
                <div class="meet-emptyTitle">No groups created yet</div>
                <div class="meet-emptySub">
                    Groups your event attendees and exhibitors for targeted communications and Hosted Buyer meetings.
                </div>
                <a href="#" class="meet-emptyBtn">+ Create Group</a>
            </div>
        </div>
    </div>
@endsection

