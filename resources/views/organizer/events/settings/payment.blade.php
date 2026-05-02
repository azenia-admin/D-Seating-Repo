@extends('layouts.organizer')

@section('title', 'Payment Processing')
@section('page_title', 'Settings')
@section('page_subtitle', '')

@section('content')
    <div class="reg-page">
        <div class="pay-head">
            <div class="pay-title">Payment Processing</div>
            @include('organizer.events.settings._payment-tabs', ['event' => $event, 'paymentTab' => $paymentTab ?? 'payment'])
        </div>

        <div class="reg-main">
            <div class="pay-card">

                {{-- Info banner --}}
                <div class="pay-info">
                    <ul>
                        <li>Connect your <strong>Stripe</strong> (Stripe Connect) and/or <strong>Square</strong> account for this event. Card payments on the public checkout page are processed into <strong>your</strong> connected account—not the platform’s.</li>
                        <li>If you connect <strong>both</strong>, buyers can choose Stripe or Square at checkout (when both are ready). You can disconnect either anytime; completed orders stay as they were.</li>
                        @if (config('services.square.environment') === 'sandbox')
                            <li>For <strong>Square sandbox</strong>, use the form in the Square card below (access token + merchant ID). No OAuth popup. <strong>Stripe</strong> still uses Connect as usual.</li>
                        @else
                            <li><strong>Disable your browser's popup blocker</strong> if you do not see the OAuth window after clicking Connect.</li>
                        @endif
                    </ul>
                </div>

                {{-- Provider connect cards --}}
                <div class="pay-providers" id="pay-providers">

                    {{-- ── Stripe card ── --}}
                    <div class="pay-provider-card" id="pc-stripe">
                        {{-- Loading skeleton --}}
                        <div class="pc-skeleton" id="pc-stripe-skeleton">
                            <div class="pc-skeleton-logo"></div>
                            <div class="pc-skeleton-body">
                                <div class="pc-skeleton-line pc-skeleton-line--wide"></div>
                                <div class="pc-skeleton-line"></div>
                            </div>
                            <div class="pc-skeleton-btn"></div>
                        </div>

                        {{-- Loaded content --}}
                        <div class="pc-content" id="pc-stripe-content" hidden>
                            <div class="pc-left">
                                {{-- Stripe wordmark SVG --}}
                                <svg class="pc-logo" viewBox="0 0 60 25" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Stripe">
                                    <path d="M5.418 9.8c0-.77.637-1.07 1.69-1.07 1.51 0 3.415.457 4.925 1.273V5.55C10.49 4.88 9.044 4.6 7.108 4.6 3.032 4.6.6 6.738.6 9.964c0 5.192 7.145 4.364 7.145 6.606 0 .912-.794 1.208-1.903 1.208-1.645 0-3.75-.676-5.414-1.586v4.504C1.858 21.33 3.514 21.6 5.17 21.6c4.176 0 6.755-2.064 6.755-5.326-.016-5.604-7.507-4.61-7.507-6.474ZM18.71 1.6l-4.56 1.028-.016 15.99 4.576-.002V1.6ZM23.68 6.54l-4.512 1.01v12.048l4.512-.002V6.54Zm-2.25-4.14c-1.44 0-2.26.96-2.26 2.16 0 1.18.82 2.12 2.26 2.12 1.46 0 2.26-.94 2.26-2.12 0-1.2-.8-2.16-2.26-2.16ZM32.57 6.28c-1.71 0-2.81.8-3.43 1.36l-.228-1.08h-3.87v17.84l4.396-1V19.7c.636.46 1.572.9 3.132.9 3.168 0 6.055-2.54 6.055-7.18C38.625 8.92 35.737 6.28 32.57 6.28Zm-1.064 11.06c-1.044 0-1.664-.38-2.094-.84v-5.7c.464-.52 1.1-.88 2.094-.88 1.6 0 2.704 1.8 2.704 3.7 0 1.94-1.104 3.72-2.704 3.72ZM47.97 6.28c-4.128 0-6.6 2.72-6.6 7.14 0 4.7 2.664 7.18 6.9 7.18 1.98 0 3.48-.44 4.68-1.18V15.6c-1.056.62-2.28.96-3.816.96-1.52 0-2.852-.56-3.032-2.44h7.636c.02-.26.04-.74.04-1.02C53.778 8.74 51.642 6.28 47.97 6.28Zm-1.908 5.72c.14-1.74.988-2.58 2.048-2.58 1.096 0 1.872.84 1.872 2.58h-3.92ZM59.4 7.06c-.52-.2-2.08-.78-3.3-.78-2.304 0-3.636 1.22-3.636 2.98 0 1.62 1 2.48 3.04 3.34 1.44.6 1.82.96 1.82 1.58 0 .58-.48.9-1.38.9-1.16 0-2.54-.52-3.64-1.14v3.76c.98.5 2.48.9 3.96.9 2.6 0 4.14-1.28 4.14-3.18 0-1.72-1.04-2.64-3.2-3.54-1.4-.58-1.76-.9-1.76-1.46 0-.48.4-.76 1.18-.76.98 0 2.14.42 3.04.88L59.4 7.06Z" fill="#635BFF"/>
                                </svg>
                                <div>
                                    <div class="pc-name">Stripe</div>
                                    <div class="pc-help">Accept cards, Apple Pay, Google Pay, and more. Funds go directly to your Stripe account.</div>
                                    <div class="pc-account-detail" id="pc-stripe-detail"></div>
                                </div>
                            </div>
                            <div class="pc-right">
                                <span class="pc-badge" id="pc-stripe-badge"></span>
                                <div class="pc-actions" id="pc-stripe-actions"></div>
                            </div>
                        </div>

                        {{-- Stripe setup guide (shown when not connected) --}}
                        <div class="pc-setup-guide" id="pc-stripe-guide" hidden>
                            <button type="button" class="pc-guide-toggle" id="pc-stripe-guide-toggle" aria-expanded="false" aria-controls="pc-stripe-guide-body">
                                <svg class="pc-guide-chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                How to set up Stripe Connect
                            </button>
                            <div class="pc-guide-body" id="pc-stripe-guide-body" hidden>
                                <ol class="pc-guide-steps">
                                    <li>
                                        <strong>Create or log into your Stripe account</strong><br>
                                        Go to <a href="https://stripe.com" target="_blank" rel="noopener noreferrer">stripe.com</a> and sign up or log in. Stripe is free to create — you only pay per transaction.
                                    </li>
                                    <li>
                                        <strong>Get your Stripe Connect Client ID</strong><br>
                                        In your Stripe Dashboard, navigate to <em>Connect → Settings</em>. Copy the <strong>Client ID</strong> — it starts with <code>ca_</code>.
                                        <a href="https://dashboard.stripe.com/settings/connect" target="_blank" rel="noopener noreferrer">Open Connect Settings →</a>
                                    </li>
                                    <li>
                                        <strong>Register the redirect (callback) URL</strong><br>
                                        In the same Connect Settings page, under <em>OAuth settings</em>, add this exact URL to your allowed redirect URIs:
                                        <div class="pc-guide-code">
                                            <code id="pc-stripe-callback-url">{{ rtrim(config('app.url'), '/') }}/organizer/stripe/callback</code>
                                            <button type="button" class="pc-copy-btn" data-copy="pc-stripe-callback-url" title="Copy URL">
                                                <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14">
                                                    <rect x="5" y="5" width="9" height="9" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                                                    <path d="M3 11H2.5A1.5 1.5 0 0 1 1 9.5v-7A1.5 1.5 0 0 1 2.5 1h7A1.5 1.5 0 0 1 11 2.5V3" stroke="currentColor" stroke-width="1.5"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </li>
                                    <li>
                                        <strong>Add credentials to your server environment</strong><br>
                                        Set the following variables in your <code>.env</code> file (or server environment config), then restart the server:
                                        <div class="pc-guide-code pc-guide-code--block">
                                            <code>STRIPE_KEY=pk_live_…&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="pc-guide-comment"># Publishable key</span>
STRIPE_SECRET=sk_live_…&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="pc-guide-comment"># Secret key</span>
STRIPE_CONNECT_CLIENT_ID=ca_…&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="pc-guide-comment"># Connect Client ID</span></code>
                                        </div>
                                    </li>
                                    <li>
                                        <strong>Click "Connect with Stripe" above</strong><br>
                                        You'll be redirected to Stripe's secure authorization page. Log in (or create an account) and approve the connection. You'll return here automatically once done.
                                    </li>
                                </ol>
                                <div class="pc-guide-note">
                                    <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14" style="flex-shrink:0;margin-top:2px">
                                        <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M8 7v4M8 5v.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                    <span>Stripe does not charge to connect — standard Stripe processing fees apply per transaction. Funds land in <em>your</em> Stripe account directly.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ── Square card ── --}}
                    <div class="pay-provider-card" id="pc-square">
                        @if (config('services.square.environment') === 'sandbox')
                            <div id="pc-square-sandbox" class="pc-sandbox-toolkit" aria-labelledby="pc-square-sandbox-title">
                                <div id="pc-square-sandbox-title" class="pc-sandbox-toolkit-title">Connect Square (sandbox) for this event</div>
                                <p class="pc-sandbox-toolkit-help">
                                    Paste the <strong>Sandbox access token</strong> and <strong>Merchant ID</strong> from
                                    <a href="https://developer.squareup.com/apps" target="_blank" rel="noopener noreferrer">Square Developer</a>
                                    → your application → <strong>Sandbox</strong> → Default Test Account. Click <strong>Save credentials</strong>, then <strong>Load location</strong>.
                                    Your token is stored only on the server; this event is marked as using Square for checkout testing.
                                </p>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="pay-label" for="sq-sbx-merchant">Merchant ID</label>
                                        <input id="sq-sbx-merchant" class="pay-input" type="text" autocomplete="off" placeholder="Sandbox merchant id" />
                                    </div>
                                    <div>
                                        <label class="pay-label" for="sq-sbx-token">Sandbox access token</label>
                                        <input id="sq-sbx-token" class="pay-input" type="password" autocomplete="off" placeholder="EAAA…" />
                                    </div>
                                </div>
                                <div class="pc-sandbox-toolkit-actions">
                                    <button type="button" class="reg-btn reg-btn-primary" id="sq-sbx-save">Save credentials</button>
                                    <button type="button" class="reg-btn reg-btn-outline" id="sq-sbx-location">Load location</button>
                                </div>
                                <div class="mt-4 flex flex-wrap items-end gap-2">
                                    <div class="min-w-[8rem]">
                                        <label class="pay-label" for="sq-sbx-amount">Amount (cents)</label>
                                        <input id="sq-sbx-amount" class="pay-input" type="number" min="1" step="1" value="100" />
                                    </div>
                                    <button type="button" class="reg-btn reg-btn-primary" id="sq-sbx-pay">Charge test card</button>
                                    <button type="button" class="reg-btn reg-btn-outline" id="sq-sbx-checkout">Create checkout link</button>
                                </div>
                                <p id="sq-sbx-checkout-wrap" class="mt-2 hidden text-sm text-gray-700">
                                    <span class="pay-label">Checkout URL</span><br />
                                    <a id="sq-sbx-checkout-url" class="pc-sandbox-toolkit-link" href="#" target="_blank" rel="noopener noreferrer"></a>
                                </p>
                                <div id="sq-sbx-msg" class="pc-sandbox-toolkit-msg hidden" role="status" aria-live="polite"></div>
                            </div>
                        @endif

                        {{-- Loading skeleton --}}
                        <div class="pc-skeleton" id="pc-square-skeleton">
                            <div class="pc-skeleton-logo"></div>
                            <div class="pc-skeleton-body">
                                <div class="pc-skeleton-line pc-skeleton-line--wide"></div>
                                <div class="pc-skeleton-line"></div>
                            </div>
                            <div class="pc-skeleton-btn"></div>
                        </div>

                        {{-- Loaded content --}}
                        <div class="pc-content" id="pc-square-content" hidden>
                            <div class="pc-left">
                                {{-- Square wordmark SVG --}}
                                <svg class="pc-logo" viewBox="0 0 60 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Square">
                                    <rect width="20" height="20" rx="4" fill="#3E4348"/>
                                    <rect x="5" y="5" width="10" height="10" rx="2" fill="white"/>
                                    <path d="M27.36 15.12c-2.64 0-4.32-1.56-4.32-4.32V4.8h2.16v5.88c0 1.56.72 2.4 2.16 2.4s2.16-.84 2.16-2.4V4.8h2.16v6c0 2.76-1.68 4.32-4.32 4.32ZM35.04 15c-1.92 0-3.36-.84-3.96-2.28l1.68-.96c.36.84 1.08 1.32 2.28 1.32 1.08 0 1.56-.36 1.56-.96 0-.72-.72-.96-2.04-1.32-1.56-.42-3-.96-3-2.64 0-1.56 1.32-2.64 3.36-2.64 1.68 0 2.88.72 3.6 1.92l-1.68.96c-.36-.72-.96-1.08-1.92-1.08-.84 0-1.32.36-1.32.84 0 .6.6.84 1.8 1.2 1.68.48 3.24 1.08 3.24 2.76C38.64 13.92 37.2 15 35.04 15ZM45.84 14.88V14.04c-.6.6-1.44.96-2.52.96-2.04 0-3.6-1.56-3.6-4.2s1.56-4.2 3.6-4.2c1.08 0 1.92.36 2.52.96V6.72h2.04v8.16h-2.04Zm-2.04-1.56c1.08 0 2.04-.84 2.04-2.52s-.96-2.52-2.04-2.52-2.04.84-2.04 2.52.96 2.52 2.04 2.52ZM51.84 14.88H49.8V6.72h2.04v1.08c.48-.84 1.32-1.2 2.28-1.2v2.04c-1.32-.12-2.28.48-2.28 1.8v4.44ZM60 14.88h-2.28l-3.36-8.16h2.28l2.16 5.64 2.16-5.64H60v8.16Z" fill="#3E4348"/>
                                </svg>
                                <div>
                                    <div class="pc-name">Square</div>
                                    <div class="pc-help">Accept cards and in-person payments. Funds go directly to your Square account.</div>
                                    <div class="pc-account-detail" id="pc-square-detail"></div>
                                </div>
                            </div>
                            <div class="pc-right">
                                <span class="pc-badge" id="pc-square-badge"></span>
                                <div class="pc-actions" id="pc-square-actions"></div>
                            </div>
                        </div>

                        {{-- Square setup guide (shown when not connected) --}}
                        <div class="pc-setup-guide" id="pc-square-guide" hidden>
                            <button type="button" class="pc-guide-toggle" id="pc-square-guide-toggle" aria-expanded="false" aria-controls="pc-square-guide-body">
                                <svg class="pc-guide-chevron" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                How to set up Square Connect
                            </button>
                            <div class="pc-guide-body" id="pc-square-guide-body" hidden>
                                <ol class="pc-guide-steps">
                                    <li>
                                        <strong>Create or log into your Square account</strong><br>
                                        Go to <a href="https://squareup.com" target="_blank" rel="noopener noreferrer">squareup.com</a> and sign up or log in. Square is free to create — you only pay per transaction.
                                    </li>
                                    <li>
                                        <strong>Create a Square Developer application</strong><br>
                                        Go to the <a href="https://developer.squareup.com/apps" target="_blank" rel="noopener noreferrer">Square Developer Console</a>, click <em>New Application</em>, give it a name, and open it. Under the <em>OAuth</em> tab you'll find your <strong>Application ID</strong> and <strong>Application Secret</strong>.
                                    </li>
                                    <li>
                                        <strong>Register the redirect (callback) URL</strong><br>
                                        Still on the OAuth tab, add this exact URL to <em>Redirect URL</em>:
                                        <div class="pc-guide-code">
                                            <code id="pc-square-callback-url">{{ rtrim(config('app.url'), '/') }}/organizer/square/callback</code>
                                            <button type="button" class="pc-copy-btn" data-copy="pc-square-callback-url" title="Copy URL">
                                                <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14">
                                                    <rect x="5" y="5" width="9" height="9" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
                                                    <path d="M3 11H2.5A1.5 1.5 0 0 1 1 9.5v-7A1.5 1.5 0 0 1 2.5 1h7A1.5 1.5 0 0 1 11 2.5V3" stroke="currentColor" stroke-width="1.5"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </li>
                                    <li>
                                        <strong>Add credentials to your server environment</strong><br>
                                        Set the following variables in your <code>.env</code> file (or server environment config), then restart the server:
                                        <div class="pc-guide-code pc-guide-code--block">
                                            <code>SQUARE_APP_ID=sq0idp-…&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="pc-guide-comment"># Application ID</span>
SQUARE_APP_SECRET=sq0csp-…&nbsp;&nbsp;&nbsp;&nbsp;<span class="pc-guide-comment"># Application Secret</span>
SQUARE_ENVIRONMENT=production&nbsp;<span class="pc-guide-comment"># or "sandbox" for testing</span></code>
                                        </div>
                                    </li>
                                    <li>
                                        <strong>Click "Connect with Square" above</strong><br>
                                        You'll be redirected to Square's secure authorization page. Log in and approve the requested permissions. You'll return here automatically once done.
                                    </li>
                                </ol>
                                <div class="pc-guide-note">
                                    <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14" style="flex-shrink:0;margin-top:2px">
                                        <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M8 7v4M8 5v.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                    <span>Square does not charge to connect — standard Square processing fees apply per transaction. Funds land in <em>your</em> Square account directly.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Payment Settings --}}
                <div class="pay-subCard" id="pay-checkin-settings">
                    <div class="pay-subTitle">Payment Settings</div>
                    <div class="pay-subRow">
                        <div class="pay-subLeft">
                            <div class="pay-subLabel">Enable offline payments (cash/check)</div>
                            <div class="pay-subHelp">When enabled, buyers can choose Cash/Check at checkout. Orders remain pending payment until you mark them paid.</div>
                            <p id="pay-offline-err" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                        </div>
                        <label class="gen-switch">
                            <input type="checkbox" id="allow_offline_payments" name="allow_offline_payments" value="1" @checked(old('allow_offline_payments', $settings->allow_offline_payments ?? false)) />
                            <span class="gen-slider"></span>
                        </label>
                    </div>
                    <div class="oam-field-block" style="margin-top:0.75rem;">
                        @php
                            $methods = (array) ($settings->offline_payment_methods ?? []);
                            $methods = array_values(array_filter(array_map('strval', $methods)));
                        @endphp
                        <label class="oam-field-label">Offline payment methods</label>
                        <p class="oam-field-help">Choose which offline methods to offer at checkout.</p>
                        <div class="flex flex-col gap-2">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" class="offline-method" value="cash" @checked(in_array('cash', $methods, true)) />
                                <span>Cash</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" class="offline-method" value="check" @checked(in_array('check', $methods, true)) />
                                <span>Check</span>
                            </label>
                        </div>
                    </div>
                    <div class="pay-subRow">
                        <div class="pay-subLeft">
                            <div class="pay-subLabel">Allow attendees with UNPAID tickets to check in</div>
                            <div class="pay-subHelp">When enabled, staff can check in orders that are still pending payment (e.g. pay-at-door or invoice flows).</div>
                            <p id="pay-unpaid-err" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                        </div>
                        <label class="gen-switch">
                            <input type="checkbox" id="allow_unpaid_checkin" name="allow_unpaid_checkin" value="1" @checked(old('allow_unpaid_checkin', $settings->allow_unpaid_checkin ?? false)) />
                            <span class="gen-slider"></span>
                        </label>
                    </div>
                    <div class="oam-field-actions">
                        <button type="button" class="reg-btn reg-btn-primary" id="pay-save-unpaid">
                            <span id="pay-save-unpaid-label">Save payment settings</span>
                        </button>
                        <span id="pay-save-unpaid-status" class="oam-field-help" aria-live="polite"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Disconnect confirmation modal --}}
    <div class="pc-modal-backdrop" id="pc-modal-backdrop" style="display:none" aria-modal="true" role="dialog" aria-labelledby="pc-modal-title">
        <div class="pc-modal">
            <div class="pc-modal-header">
                <h3 class="pc-modal-title" id="pc-modal-title">Disconnect payment account?</h3>
            </div>
            <p class="pc-modal-body" id="pc-modal-body">This will remove the connection. Existing orders and payments are not affected.</p>
            <div class="pc-modal-footer">
                <button type="button" class="reg-btn reg-btn-outline" id="pc-modal-cancel">Cancel</button>
                <button type="button" class="reg-btn reg-btn-danger" id="pc-modal-confirm">Disconnect</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const csrf     = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const eventId  = @json($event->id);
    const isSquareSandbox = @json(config('services.square.environment') === 'sandbox');
    const statusUrl    = @json(route('organizer.events.settings.payment.connect.status',  ['event' => $event->id]));
    const stripeConnectUrl    = @json(route('organizer.events.settings.payment.stripe.connect',    ['event' => $event->id]));
    const stripeDisconnectUrl = @json(route('organizer.events.settings.payment.stripe.disconnect', ['event' => $event->id]));
    const squareConnectUrl    = @json(route('organizer.events.settings.payment.square.connect',    ['event' => $event->id]));
    const squareDisconnectUrl = @json(route('organizer.events.settings.payment.square.disconnect', ['event' => $event->id]));
    const squareSandboxSyncUrl = @json(route('organizer.events.settings.payment.square.sandbox-sync', ['event' => $event->id]));
    const settingsUpdateUrl   = @json(route('organizer.events.settings.payment.update', ['event' => $event->id]));
    const squareSandboxSaveUrl     = @json(route('square.save-token'));
    const squareSandboxLocationUrl = @json(route('square.location'));
    const squareSandboxPayUrl      = @json(route('square.pay'));
    const squareSandboxCheckoutUrl = @json(route('square.checkout-link'));

    // ── Provider UI helpers ──────────────────────────────────────────────────

    function setBadge(el, type, label) {
        el.textContent = label;
        el.className = 'pc-badge pc-badge--' + type; // connected | pending | disconnected
    }

    function buildStripeActions(data, actionsEl) {
        actionsEl.innerHTML = '';

        if (data.connected) {
            const dashBtn = document.createElement('a');
            dashBtn.href = 'https://dashboard.stripe.com/';
            dashBtn.target = '_blank';
            dashBtn.rel = 'noopener noreferrer';
            dashBtn.className = 'pay-btn pay-btn-outline';
            dashBtn.textContent = 'View Dashboard';
            actionsEl.appendChild(dashBtn);

            const discBtn = document.createElement('button');
            discBtn.type = 'button';
            discBtn.className = 'pay-btn pay-btn-danger';
            discBtn.textContent = 'Disconnect';
            discBtn.addEventListener('click', () => openDisconnectModal('stripe', 'Stripe', stripeDisconnectUrl));
            actionsEl.appendChild(discBtn);
        } else {
            const connectBtn = document.createElement('a');
            connectBtn.href = stripeConnectUrl;
            connectBtn.className = 'pay-btn pay-btn-stripe';
            connectBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 60 25" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0"><path d="M5.418 9.8c0-.77.637-1.07 1.69-1.07 1.51 0 3.415.457 4.925 1.273V5.55C10.49 4.88 9.044 4.6 7.108 4.6 3.032 4.6.6 6.738.6 9.964c0 5.192 7.145 4.364 7.145 6.606 0 .912-.794 1.208-1.903 1.208-1.645 0-3.75-.676-5.414-1.586v4.504C1.858 21.33 3.514 21.6 5.17 21.6c4.176 0 6.755-2.064 6.755-5.326-.016-5.604-7.507-4.61-7.507-6.474ZM18.71 1.6l-4.56 1.028-.016 15.99 4.576-.002V1.6ZM23.68 6.54l-4.512 1.01v12.048l4.512-.002V6.54Zm-2.25-4.14c-1.44 0-2.26.96-2.26 2.16 0 1.18.82 2.12 2.26 2.12 1.46 0 2.26-.94 2.26-2.12 0-1.2-.8-2.16-2.26-2.16ZM32.57 6.28c-1.71 0-2.81.8-3.43 1.36l-.228-1.08h-3.87v17.84l4.396-1V19.7c.636.46 1.572.9 3.132.9 3.168 0 6.055-2.54 6.055-7.18C38.625 8.92 35.737 6.28 32.57 6.28Zm-1.064 11.06c-1.044 0-1.664-.38-2.094-.84v-5.7c.464-.52 1.1-.88 2.094-.88 1.6 0 2.704 1.8 2.704 3.7 0 1.94-1.104 3.72-2.704 3.72ZM47.97 6.28c-4.128 0-6.6 2.72-6.6 7.14 0 4.7 2.664 7.18 6.9 7.18 1.98 0 3.48-.44 4.68-1.18V15.6c-1.056.62-2.28.96-3.816.96-1.52 0-2.852-.56-3.032-2.44h7.636c.02-.26.04-.74.04-1.02C53.778 8.74 51.642 6.28 47.97 6.28Zm-1.908 5.72c.14-1.74.988-2.58 2.048-2.58 1.096 0 1.872.84 1.872 2.58h-3.92ZM59.4 7.06c-.52-.2-2.08-.78-3.3-.78-2.304 0-3.636 1.22-3.636 2.98 0 1.62 1 2.48 3.04 3.34 1.44.6 1.82.96 1.82 1.58 0 .58-.48.9-1.38.9-1.16 0-2.54-.52-3.64-1.14v3.76c.98.5 2.48.9 3.96.9 2.6 0 4.14-1.28 4.14-3.18 0-1.72-1.04-2.64-3.2-3.54-1.4-.58-1.76-.9-1.76-1.46 0-.48.4-.76 1.18-.76.98 0 2.14.42 3.04.88L59.4 7.06Z" fill="white"/></svg> Connect with Stripe';
            actionsEl.appendChild(connectBtn);

            const helpLink = document.createElement('a');
            helpLink.href = 'https://stripe.com/docs/connect';
            helpLink.target = '_blank';
            helpLink.rel = 'noopener noreferrer';
            helpLink.className = 'pay-btn pay-btn-outline';
            helpLink.textContent = 'How it works';
            actionsEl.appendChild(helpLink);
        }
    }

    function buildSquareActions(data, actionsEl) {
        actionsEl.innerHTML = '';

        if (data.connected) {
            const dashBtn = document.createElement('a');
            dashBtn.href = 'https://squareup.com/dashboard';
            dashBtn.target = '_blank';
            dashBtn.rel = 'noopener noreferrer';
            dashBtn.className = 'pay-btn pay-btn-outline';
            dashBtn.textContent = 'View Dashboard';
            actionsEl.appendChild(dashBtn);

            const discBtn = document.createElement('button');
            discBtn.type = 'button';
            discBtn.className = 'pay-btn pay-btn-danger';
            discBtn.textContent = 'Disconnect';
            discBtn.addEventListener('click', () => openDisconnectModal('square', 'Square', squareDisconnectUrl));
            actionsEl.appendChild(discBtn);
        } else if (isSquareSandbox) {
            const hint = document.createElement('p');
            hint.className = 'pc-sandbox-connect-hint';
            hint.textContent = 'Use the sandbox form at the top of this card — OAuth is not used for Square in sandbox.';
            actionsEl.appendChild(hint);
        } else {
            const connectBtn = document.createElement('a');
            connectBtn.href = squareConnectUrl;
            connectBtn.className = 'pay-btn pay-btn-square';
            connectBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0"><rect width="20" height="20" rx="4" fill="white"/><rect x="5" y="5" width="10" height="10" rx="2" fill="#3E4348"/></svg> Connect with Square';
            actionsEl.appendChild(connectBtn);

            const helpLink = document.createElement('a');
            helpLink.href = 'https://developer.squareup.com/docs/oauth-api/overview';
            helpLink.target = '_blank';
            helpLink.rel = 'noopener noreferrer';
            helpLink.className = 'pay-btn pay-btn-outline';
            helpLink.textContent = 'How it works';
            actionsEl.appendChild(helpLink);
        }
    }

    function renderProvider(provider, data) {
        const skeletonEl = document.getElementById('pc-' + provider + '-skeleton');
        const contentEl  = document.getElementById('pc-' + provider + '-content');
        const badgeEl    = document.getElementById('pc-' + provider + '-badge');
        const detailEl   = document.getElementById('pc-' + provider + '-detail');
        const actionsEl  = document.getElementById('pc-' + provider + '-actions');
        const guideEl    = document.getElementById('pc-' + provider + '-guide');

        if (data.connected) {
            setBadge(badgeEl, 'connected', '✓ Connected');
        } else {
            setBadge(badgeEl, 'disconnected', 'Not connected');
        }

        // Detail line
        if (provider === 'stripe' && data.connected) {
            detailEl.textContent = 'Account: ' + data.account_id;
        } else if (provider === 'square' && data.connected) {
            const parts = ['Merchant: ' + data.merchant_id];
            if (data.location_id) parts.push('Location: ' + data.location_id);
            detailEl.textContent = parts.join('  ·  ');
        } else {
            detailEl.textContent = '';
        }

        if (provider === 'stripe') {
            buildStripeActions(data, actionsEl);
        } else {
            buildSquareActions(data, actionsEl);
        }

        skeletonEl.hidden = true;
        contentEl.hidden = false;

        // Show Square OAuth guide only when not connected and not sandbox (sandbox uses token form above)
        if (guideEl) {
            guideEl.hidden = data.connected || (provider === 'square' && isSquareSandbox);
        }
    }

    // ── Setup guide toggles ──────────────────────────────────────────────────

    function initGuideToggles() {
        document.querySelectorAll('.pc-guide-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const bodyId = btn.getAttribute('aria-controls');
                const body = document.getElementById(bodyId);
                const expanded = btn.getAttribute('aria-expanded') === 'true';
                btn.setAttribute('aria-expanded', String(!expanded));
                btn.classList.toggle('pc-guide-toggle--open', !expanded);
                if (body) body.hidden = expanded;
            });
        });
    }

    // ── Copy-to-clipboard buttons ────────────────────────────────────────────

    function initCopyButtons() {
        document.querySelectorAll('.pc-copy-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-copy');
                const el = document.getElementById(targetId);
                if (!el) return;
                navigator.clipboard.writeText(el.textContent.trim()).then(function () {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14"><path d="M3 8l3.5 3.5L13 4" stroke="#10b981" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    setTimeout(function () { btn.innerHTML = orig; }, 1800);
                }).catch(function () {
                    // Fallback for older browsers
                    const range = document.createRange();
                    range.selectNode(el);
                    window.getSelection()?.removeAllRanges();
                    window.getSelection()?.addRange(range);
                    document.execCommand('copy');
                    window.getSelection()?.removeAllRanges();
                });
            });
        });
    }

    // ── Load status on page load ─────────────────────────────────────────────

    async function loadStatus() {
        try {
            const res = await fetch(statusUrl, {
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            if (!res.ok) throw new Error('Status fetch failed');
            const data = await res.json();
            renderProvider('stripe', data.stripe);
            renderProvider('square', data.square);
        } catch (e) {
            // Show error state in both cards
            ['stripe', 'square'].forEach(p => {
                const skeletonEl = document.getElementById('pc-' + p + '-skeleton');
                const contentEl  = document.getElementById('pc-' + p + '-content');
                const badgeEl    = document.getElementById('pc-' + p + '-badge');
                const actionsEl  = document.getElementById('pc-' + p + '-actions');
                setBadge(badgeEl, 'disconnected', 'Not connected');
                if (p === 'stripe') buildStripeActions({ connected: false }, actionsEl);
                else buildSquareActions({ connected: false }, actionsEl);
                skeletonEl.hidden = true;
                contentEl.hidden = false;
            });
        }
    }

    // ── Disconnect modal ─────────────────────────────────────────────────────

    let pendingDisconnect = null;

    function openDisconnectModal(provider, label, url) {
        pendingDisconnect = { provider, url };
        document.getElementById('pc-modal-title').textContent = 'Disconnect ' + label + '?';
        document.getElementById('pc-modal-body').textContent =
            'This will remove your ' + label + ' connection from this event. Existing orders and payments are not affected.';
        document.getElementById('pc-modal-backdrop').style.display = 'flex';
        document.getElementById('pc-modal-cancel').focus();
    }

    function closeModal() {
        document.getElementById('pc-modal-backdrop').style.display = 'none';
        pendingDisconnect = null;
    }

    document.getElementById('pc-modal-cancel').addEventListener('click', closeModal);
    document.getElementById('pc-modal-backdrop').addEventListener('click', function (e) {
        if (e.target === this) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    document.getElementById('pc-modal-confirm').addEventListener('click', async function () {
        if (!pendingDisconnect) return;
        const { provider, url } = pendingDisconnect;
        closeModal();

        // Show skeleton while disconnecting
        document.getElementById('pc-' + provider + '-skeleton').hidden = false;
        document.getElementById('pc-' + provider + '-content').hidden = true;

        try {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                window.showToast?.(data?.message || 'Could not disconnect. Please try again.', 'error');
            } else {
                window.showToast?.(data?.message || 'Account disconnected.', 'success');
            }
        } catch {
            window.showToast?.('Network error. Please try again.', 'error');
        }

        // Reload status
        await loadStatus();
    });

    // ── Payment settings save ────────────────────────────────────────────────

    (function () {
        const chk = document.getElementById('allow_unpaid_checkin');
        const offlineChk = document.getElementById('allow_offline_payments');
        const offlineMethodEls = Array.from(document.querySelectorAll('.offline-method'));
        const btn = document.getElementById('pay-save-unpaid');
        const err = document.getElementById('pay-unpaid-err');
        const offlineErr = document.getElementById('pay-offline-err');
        const status = document.getElementById('pay-save-unpaid-status');

        function setErr(el, msg) {
            if (!el) return;
            el.textContent = msg || '';
            el.classList.toggle('oam-field-msg--hidden', !msg);
        }

        async function save() {
            if (!btn || !chk) return;
            setErr(err, '');
            setErr(offlineErr, '');
            status.textContent = '';
            btn.disabled = true;
            try {
                const offlineMethods = offlineMethodEls
                    .filter(el => el instanceof HTMLInputElement && el.checked)
                    .map(el => el.value);
                const res = await fetch(settingsUpdateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        allow_unpaid_checkin: chk.checked,
                        allow_offline_payments: !!offlineChk?.checked,
                        offline_payment_methods: offlineMethods,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = data?.message || (data?.errors ? Object.values(data.errors).flat().join(' ') : 'Could not save settings.');
                    setErr(err, msg);
                    window.showToast?.(msg, 'error');
                    return;
                }
                status.textContent = 'Saved';
                window.showToast?.(data?.message || 'Payment settings saved.', 'success');
            } catch {
                setErr(err, 'Network error. Please try again.');
                window.showToast?.('Could not save settings.', 'error');
            } finally {
                btn.disabled = false;
            }
        }

        btn?.addEventListener('click', save);
    })();

    // ── Square sandbox toolkit (token on page → user + this event) ─────────

    function setSbxMsg(text, isError) {
        const el = document.getElementById('sq-sbx-msg');
        if (!el) return;
        el.textContent = text || '';
        el.classList.toggle('hidden', !text);
        el.classList.toggle('pc-sandbox-toolkit-msg--error', !!isError);
    }

    async function syncSquareSandboxToEvent() {
        const res = await fetch(squareSandboxSyncUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(data.message || data.error || 'Could not apply credentials to this event.');
            err.status = res.status;
            throw err;
        }
        return data;
    }

    function initSquareSandboxToolkit() {
        if (!isSquareSandbox) return;

        document.getElementById('sq-sbx-save')?.addEventListener('click', async function () {
            const merchantEl = document.getElementById('sq-sbx-merchant');
            const tokenEl = document.getElementById('sq-sbx-token');
            const merchant = (merchantEl?.value || '').trim();
            const token = (tokenEl?.value || '').trim();
            if (!merchant || !token) {
                setSbxMsg('Enter both Merchant ID and Sandbox access token.', true);
                return;
            }
            setSbxMsg('');
            this.disabled = true;
            try {
                const res = await fetch(squareSandboxSaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ access_token: token, merchant_id: merchant }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || data.error || 'Save failed');
                }
                await syncSquareSandboxToEvent();
                setSbxMsg('Saved and applied to this event. Load location if you have not yet.');
                window.showToast?.('Square sandbox credentials saved for this event.', 'success');
                await loadStatus();
            } catch (e) {
                setSbxMsg(e.message || 'Something went wrong.', true);
                window.showToast?.(e.message || 'Save failed', 'error');
            } finally {
                this.disabled = false;
            }
        });

        document.getElementById('sq-sbx-location')?.addEventListener('click', async function () {
            setSbxMsg('');
            this.disabled = true;
            try {
                const res = await fetch(squareSandboxLocationUrl, {
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.error || data.message || 'Location request failed');
                }
                await syncSquareSandboxToEvent();
                setSbxMsg('Location loaded and applied to this event.');
                window.showToast?.('Square location saved for this event.', 'success');
                await loadStatus();
            } catch (e) {
                setSbxMsg(e.message || 'Something went wrong.', true);
                window.showToast?.(e.message || 'Location failed', 'error');
            } finally {
                this.disabled = false;
            }
        });

        document.getElementById('sq-sbx-pay')?.addEventListener('click', async function () {
            const amountEl = document.getElementById('sq-sbx-amount');
            const amount = parseInt(String(amountEl?.value || '0'), 10);
            if (!amount || amount < 1) {
                setSbxMsg('Enter a valid amount in cents (e.g. 100).', true);
                return;
            }
            setSbxMsg('');
            this.disabled = true;
            try {
                const res = await fetch(squareSandboxPayUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ amount: amount }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.error || data.message || 'Payment failed');
                }
                setSbxMsg('Test charge succeeded. Check the JSON in Network tab for full payment details.', false);
                window.showToast?.('Sandbox test charge succeeded.', 'success');
            } catch (e) {
                setSbxMsg(e.message || 'Something went wrong.', true);
                window.showToast?.(e.message || 'Payment failed', 'error');
            } finally {
                this.disabled = false;
            }
        });

        document.getElementById('sq-sbx-checkout')?.addEventListener('click', async function () {
            const amountEl = document.getElementById('sq-sbx-amount');
            const amount = parseInt(String(amountEl?.value || '100'), 10) || 100;
            const wrap = document.getElementById('sq-sbx-checkout-wrap');
            const linkA = document.getElementById('sq-sbx-checkout-url');
            setSbxMsg('');
            this.disabled = true;
            try {
                const url = squareSandboxCheckoutUrl + '?amount=' + encodeURIComponent(String(amount)) + '&name=' + encodeURIComponent('Test checkout');
                const res = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.error || data.message || 'Checkout link failed');
                }
                const checkoutUrl = data.url || (data.payment_link && (data.payment_link.url || data.payment_link.long_url));
                if (checkoutUrl && linkA && wrap) {
                    linkA.href = checkoutUrl;
                    linkA.textContent = checkoutUrl;
                    wrap.classList.remove('hidden');
                }
                setSbxMsg('Checkout link created.', false);
                window.showToast?.('Checkout link ready.', 'success');
            } catch (e) {
                if (wrap) wrap.classList.add('hidden');
                setSbxMsg(e.message || 'Something went wrong.', true);
                window.showToast?.(e.message || 'Checkout failed', 'error');
            } finally {
                this.disabled = false;
            }
        });
    }

    // ── Bootstrap ────────────────────────────────────────────────────────────
    initGuideToggles();
    initCopyButtons();
    initSquareSandboxToolkit();
    loadStatus();

})();
</script>
@endpush
