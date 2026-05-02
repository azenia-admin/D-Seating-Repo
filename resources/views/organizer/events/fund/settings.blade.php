@extends('layouts.organizer')

@section('title', 'Fund a Need Settings')
@section('page_title', 'Fund a Need')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="reg-top">
            <div class="reg-top-left">
                <div class="reg-icon" aria-hidden="true"></div>
                <div class="reg-title">Fund a Need Settings</div>
            </div>
        </div>

        <div class="reg-main">
            <div class="auc-settingsCard">
                <div class="auc-sectionTitle">Fund a Need Details</div>

                <div class="auc-detailsGrid">
                    <div class="auc-field">
                        <div class="auc-label">End Time</div>
                        <div class="auc-dtRow">
                            <div class="auc-input">08/05/2026</div>
                            <div class="auc-input auc-input-sm">02</div>
                            <div class="auc-dtSep">:</div>
                            <div class="auc-input auc-input-sm">56</div>
                            <div class="auc-input auc-input-sm">PM</div>
                        </div>
                    </div>

                    <div class="auc-field">
                        <div class="auc-label">Timezone</div>
                        <div class="auc-input">GMT+05:00: Pakistan Time</div>
                    </div>

                    <div class="auc-field">
                        <div class="auc-label">Pledge Button Text</div>
                        <div class="auc-input">Pledge Now</div>
                    </div>
                </div>
            </div>

            <div class="auc-settingsCard">
                <div class="auc-sectionTitle">Fund a Need Preferences</div>

                <div class="auc-prefGrid">
                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Enable Item Categories</div>
                            <div class="auc-toggleDesc">Allow your bidders to browse items by category</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>
                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Show the Fund a Need Tab</div>
                            <div class="auc-toggleDesc">Turn this OFF until you are ready to begin accepting pledges.</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>

                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Include Unpaid Pledge In Total</div>
                            <div class="auc-toggleDesc">Enabling this option will include unpaid pledges through text in the total pledges count.</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>
                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Show item totals</div>
                            <div class="auc-toggleDesc">Turn this OFF to hide the amount raised for each need on the Fund a Need tab</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>

                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Collect fundraising participant mailing addresses</div>
                        </div>
                        <div class="reg-switch" aria-hidden="true"></div>
                    </div>
                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Show text message instructions</div>
                            <div class="auc-toggleDesc">for fund a need</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>

                    <div class="auc-toggleRow">
                        <div>
                            <div class="auc-toggleTitle">Show Fund a Need countdown timer</div>
                        </div>
                        <div class="reg-switch reg-switch-on" aria-hidden="true"></div>
                    </div>
                </div>

                <div class="auc-reset">Reset</div>
            </div>

            <div class="auc-catHead">
                <div class="auc-catTitle">Category Management</div>
                <a href="#" class="reg-btn reg-btn-primary">+ Add Category</a>
            </div>

            <div class="auc-settingsCard">
                <div class="reg-tableWrap">
                    <table class="reg-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Category Preview</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (['Travel', 'Experiences', 'Memorabilia', 'Music'] as $name)
                                <tr>
                                    <td class="auc-dragRow">
                                        <span class="auc-drag" aria-hidden="true"></span>
                                        <span class="reg-tt-name">{{ $name }}</span>
                                    </td>
                                    <td><span class="auc-preview">{{ $name }}</span></td>
                                    <td class="reg-td-actions">
                                        <button type="button" class="reg-iconBtn" aria-label="Edit"></button>
                                        <button type="button" class="reg-iconBtn reg-iconBtn-gear" aria-label="Delete"></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

