@extends('layouts.organizer')

@section('title', 'Widgets')
@section('page_title', 'Settings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="wid-head">
            <div class="wid-title">Widgets</div>
        </div>

        <div class="wid-shell">
            <aside class="wid-side">
                <a class="wid-sideLink wid-sideActive" href="#">Tickets</a>
                <a class="wid-sideLink" href="#">Simple Registration</a>
                <a class="wid-sideLink" href="#">Button</a>
                <a class="wid-sideLink" href="#">Countdown</a>
                <a class="wid-sideLink" href="#">Donate</a>
                <a class="wid-sideLink" href="#">Approvals</a>
            </aside>

            <div class="wid-main">
                <div class="wid-card">
                    <div class="wid-cardTop">
                        <div>
                            <div class="wid-cardTitle">Tickets</div>
                            <div class="wid-cardSub">Allow buyers to quickly browse ticket types, overviews, and prices then checkout right from your site.</div>
                        </div>
                        <div class="wid-cardTopRight">
                            <select class="wid-select">
                                <option>Default</option>
                            </select>
                            <a href="#" class="wid-btn">+ Create Widget</a>
                        </div>
                    </div>

                    <div class="wid-form">
                        <div class="wid-row">
                            <div class="wid-label">Ticket Step Progress Layout</div>
                            <label class="gen-switch">
                                <input type="checkbox" />
                                <span class="gen-slider"></span>
                            </label>
                        </div>

                        <div class="wid-field">
                            <div class="wid-label">Button Text</div>
                            <input class="wid-input" placeholder="Continue" />
                        </div>

                        <div class="wid-grid2">
                            <div class="wid-field">
                                <div class="wid-label">Button Background Color</div>
                                <div class="wid-colorRow">
                                    <input class="wid-input" value="#406AE8" />
                                    <span class="wid-colorDot" aria-hidden="true"></span>
                                </div>
                            </div>
                            <div class="wid-field">
                                <div class="wid-label">Text Color</div>
                                <div class="wid-colorRow">
                                    <input class="wid-input" value="#FFFFFF" />
                                    <span class="wid-colorDot wid-colorDotMuted" aria-hidden="true"></span>
                                </div>
                            </div>
                        </div>

                        <div class="wid-row wid-rowText">
                            <div>
                                <div class="wid-label">Other</div>
                                <div class="wid-help">Enable limited display code</div>
                            </div>
                            <label class="gen-switch">
                                <input type="checkbox" />
                                <span class="gen-slider"></span>
                            </label>
                        </div>

                        <div class="wid-adv">Advanced Customization</div>
                    </div>
                </div>

                <div class="wid-previewCard">
                    <div class="wid-previewTop">Preview: Default</div>
                    <div class="wid-previewBody">
                        <div class="wid-previewFrame">
                            <div class="wid-previewHeader">m k's Event 5</div>
                            <div class="wid-previewTitle">Select the registration type</div>
                            <div class="wid-previewTicket">
                                <div class="wid-previewTicketLeft">
                                    <div class="wid-previewTicketName">Free Admission</div>
                                    <div class="wid-previewTicketMeta">Available until: Thursday, May 14th</div>
                                </div>
                                <div class="wid-previewTicketRight">
                                    <div class="wid-previewPrice">Free</div>
                                    <select class="wid-previewQty">
                                        <option>1</option>
                                    </select>
                                </div>
                            </div>
                            <div class="wid-previewRemain">100 Remaining</div>
                            <button class="wid-previewBtn" disabled>Continue</button>
                            <div class="wid-previewBrand">Powered by <span>accelevents</span></div>
                        </div>
                    </div>
                </div>

                <div class="wid-embedCard">
                    <div class="wid-embedTitle">Copy this code to embed the Default widget into your website.</div>
                    <div class="wid-embedRow">
                        <code class="wid-code">&lt;div style="height: 800px;" id="widgetContainer"&gt;&lt;/div&gt;</code>
                        <a href="#" class="wid-copy">Copy</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

