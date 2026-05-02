<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Controllers\SquareController;
use App\Models\Event;
use App\Models\EventSetting;
use App\Models\User;
use App\Services\SquareService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentConnectController extends Controller
{
    use AuthorizesOrganizerEvent;

    // -------------------------------------------------------------------------
    // Status
    // -------------------------------------------------------------------------

    /**
     * Return JSON status for both Stripe Connect and Square.
     * Called on page load via fetch() to populate the UI without a full reload.
     */
    public function status(Event $event): JsonResponse
    {
        $this->authorizeEventOwner($event);

        $settings = $this->getOrCreateSettings($event);

        return response()->json([
            'stripe' => [
                'connected' => $settings->stripeConnected(),
                'account_id' => $settings->stripe_connect_account_id,
                'status' => $settings->stripe_connect_status,   // active | restricted | pending | null
            ],
            'square' => [
                'connected' => $settings->squareConnected(),
                'merchant_id' => $settings->square_merchant_id,
                'location_id' => $settings->square_location_id,
                'token_expires_at' => $settings->square_token_expires_at?->toIso8601String(),
            ],
            'active_provider' => $settings->active_payment_provider,
        ]);
    }

    // -------------------------------------------------------------------------
    // Stripe Connect — Standard OAuth
    // -------------------------------------------------------------------------

    /**
     * Initiate the Stripe Connect OAuth flow.
     */
    public function stripeConnect(Event $event): RedirectResponse
    {
        $this->authorizeEventOwner($event);

        $clientId = trim((string) config('services.stripe.connect_client_id'));
        if ($clientId === '') {
            return $this->backWithError($event, 'Stripe Connect is not configured on this platform. Please contact support.');
        }

        // Standard Connect OAuth expects the platform "Client ID" from Dashboard → Connect → Settings (prefix ca_).
        // acct_… is a Stripe account id; pk_/sk_ are API keys — none of those work as OAuth client_id.
        if (! preg_match('/^ca_[A-Za-z0-9]+$/', $clientId)) {
            return $this->backWithError(
                $event,
                'STRIPE_CONNECT_CLIENT_ID must be your Stripe Connect OAuth Client ID (starts with "ca_"). '
                .'Find it in Stripe Dashboard → Settings → Connect → Connect settings. Do not use an account id (acct_…) or your publishable/secret keys.',
            );
        }

        $state = Str::random(40);
        session(['payment_oauth' => [
            'state' => $state,
            'event_id' => $event->id,
            'provider' => 'stripe',
        ]]);

        $params = http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'scope' => 'read_write',
            'redirect_uri' => route('organizer.payment.stripe.callback'),
            'state' => $state,
        ]);

        return redirect()->away('https://connect.stripe.com/oauth/authorize?'.$params);
    }

    /**
     * Handle the Stripe Connect OAuth callback.
     */
    public function stripeCallback(Request $request): RedirectResponse
    {
        [$event, $redirectBack] = $this->resolveOAuthSession($request, 'stripe');
        if ($redirectBack !== null) {
            return $redirectBack;
        }

        // User cancelled
        if ($request->query('error')) {
            $msg = $request->query('error_description', 'Stripe connection was cancelled.');

            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', $msg);
        }

        $code = $request->query('code');
        if (! $code) {
            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', 'No authorization code received from Stripe.');
        }

        // Exchange code for account credentials
        $response = Http::asForm()->post('https://connect.stripe.com/oauth/token', [
            'client_secret' => config('services.stripe.secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
        ]);

        if (! $response->successful()) {
            Log::error('Stripe Connect token exchange failed', [
                'event_id' => $event->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', 'Failed to connect Stripe account. Please try again.');
        }

        $data = $response->json();
        $accountId = $data['stripe_user_id'] ?? null;

        if (! $accountId) {
            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', 'Invalid response from Stripe. Please try again.');
        }

        $settings = $this->getOrCreateSettings($event);
        $settings->forceFill([
            'stripe_connect_account_id' => $accountId,
            'stripe_connect_status' => 'active',
            'active_payment_provider' => $settings->active_payment_provider ?? 'stripe',
        ])->save();

        return redirect()->route('organizer.events.settings.payment', $event)
            ->with('toast_success', 'Stripe account connected successfully!');
    }

    /**
     * Disconnect (deauthorize) the Stripe Connect account.
     */
    public function stripeDisconnect(Event $event): JsonResponse
    {
        $this->authorizeEventOwner($event);

        $settings = $this->getOrCreateSettings($event);
        $accountId = $settings->stripe_connect_account_id;

        if ($accountId) {
            // Attempt Stripe deauthorization — best-effort, don't fail if Stripe is unreachable
            try {
                Http::asForm()->post('https://connect.stripe.com/oauth/deauthorize', [
                    'client_id' => config('services.stripe.connect_client_id'),
                    'stripe_user_id' => $accountId,
                ], [
                    'Authorization' => 'Bearer '.config('services.stripe.secret'),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Stripe deauthorize call failed (ignoring)', ['error' => $e->getMessage()]);
            }
        }

        $settings->forceFill([
            'stripe_connect_account_id' => null,
            'stripe_connect_status' => null,
            'active_payment_provider' => $settings->active_payment_provider === 'stripe'
                ? ($settings->squareConnected() ? 'square' : null)
                : $settings->active_payment_provider,
        ])->save();

        return response()->json(['ok' => true, 'message' => 'Stripe account disconnected.']);
    }

    // -------------------------------------------------------------------------
    // Square OAuth
    // -------------------------------------------------------------------------

    /**
     * Initiate the Square OAuth flow.
     */
    public function squareConnect(Event $event): RedirectResponse
    {
        $this->authorizeEventOwner($event);

        $appId = config('services.square.app_id');
        if (empty($appId)) {
            return $this->backWithError($event, 'Square is not configured on this platform. Please contact support.');
        }

        $state = Str::random(40);
        session(['payment_oauth' => [
            'state' => $state,
            'event_id' => $event->id,
            'provider' => 'square',
        ]]);

        $square = app(SquareService::class);

        return redirect()->away($square->oauthAuthorizeUrl($state));
    }

    /**
     * Handle the Square OAuth callback.
     */
    public function squareCallback(Request $request): RedirectResponse
    {
        // Organizer (user) OAuth: same redirect URI as event OAuth; distinguished by session + state.
        $vendorOAuth = session('vendor_square_oauth');
        $state = $request->query('state');
        if (is_array($vendorOAuth)
            && ($vendorOAuth['state'] ?? '') === $state
            && Auth::check()
            && (string) ($vendorOAuth['user_id'] ?? '') === (string) Auth::id()
        ) {
            session()->forget('vendor_square_oauth');

            return app(SquareController::class)->completeVendorOAuth($request);
        }

        [$event, $redirectBack] = $this->resolveOAuthSession($request, 'square');
        if ($redirectBack !== null) {
            return $redirectBack;
        }

        if ($request->query('error')) {
            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', $request->query('error_description', 'Square connection was cancelled.'));
        }

        $code = $request->query('code');
        if (! $code) {
            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', 'No authorization code received from Square.');
        }

        $baseUrl = $this->squarePlatformBaseUrl();

        $square = app(SquareService::class);
        $result = $square->exchangeAuthorizationCode($code, $square->oauthRedirectUri());

        if (! $result['ok']) {
            Log::error('Square OAuth token exchange failed', [
                'event_id' => $event->id,
                'status' => $result['status'] ?? null,
                'body' => $result['body'] ?? null,
            ]);

            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', 'Failed to connect Square account. Please try again.');
        }

        $data = $result['data'];
        $merchantId = $data['merchant_id'] ?? null;
        $accessToken = $data['access_token'] ?? null;

        if (! $merchantId || ! $accessToken) {
            return redirect()->route('organizer.events.settings.payment', $event)
                ->with('toast_error', 'Invalid response from Square. Please try again.');
        }

        // Retrieve default location
        $locationId = $this->fetchSquareDefaultLocation($accessToken, $baseUrl);

        $settings = $this->getOrCreateSettings($event);
        $settings->forceFill([
            'square_merchant_id' => $merchantId,
            'square_location_id' => $locationId,
            'square_access_token' => $accessToken,
            'square_refresh_token' => $data['refresh_token'] ?? null,
            'square_token_expires_at' => isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
            'active_payment_provider' => $settings->active_payment_provider ?? 'square',
        ])->save();

        return redirect()->route('organizer.events.settings.payment', $event)
            ->with('toast_success', 'Square account connected successfully!');
    }

    /**
     * Copy the logged-in organizer's sandbox Square credentials (users table) onto this event's settings.
     * Only when SQUARE_ENVIRONMENT=sandbox — mimics "connected" for this event without OAuth.
     */
    public function syncSquareSandboxToEvent(Event $event): JsonResponse
    {
        $this->authorizeEventOwner($event);

        if (config('services.square.environment') !== 'sandbox') {
            return response()->json([
                'ok' => false,
                'message' => 'Sandbox sync is only available when SQUARE_ENVIRONMENT is sandbox.',
            ], 403);
        }

        /** @var User $user */
        $user = Auth::user();
        $token = $user->square_access_token;
        $merchantId = $user->square_merchant_id;

        if (! is_string($token) || trim($token) === '' || ! is_string($merchantId) || trim($merchantId) === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Save your sandbox access token and merchant ID first.',
            ], 422);
        }

        $settings = $this->getOrCreateSettings($event);
        $settings->forceFill([
            'square_access_token' => $token,
            'square_merchant_id' => $merchantId,
            'square_location_id' => $user->square_location_id,
            'square_refresh_token' => $user->square_refresh_token,
            'square_token_expires_at' => null,
            'active_payment_provider' => 'square',
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Square sandbox credentials applied to this event.',
        ]);
    }

    /**
     * Disconnect the Square account.
     */
    public function squareDisconnect(Event $event): JsonResponse
    {
        $this->authorizeEventOwner($event);

        $settings = $this->getOrCreateSettings($event);
        $accessToken = $settings->square_access_token;

        if ($accessToken) {
            try {
                $baseUrl = $this->squarePlatformBaseUrl();

                Http::withToken(config('services.square.app_secret'))
                    ->withHeaders(['Square-Version' => '2024-01-17'])
                    ->post("{$baseUrl}/oauth2/revoke", [
                        'client_id' => config('services.square.app_id'),
                        'access_token' => $accessToken,
                    ]);
            } catch (\Throwable $e) {
                Log::warning('Square revoke call failed (ignoring)', ['error' => $e->getMessage()]);
            }
        }

        $settings->forceFill([
            'square_merchant_id' => null,
            'square_location_id' => null,
            'square_access_token' => null,
            'square_refresh_token' => null,
            'square_token_expires_at' => null,
            'active_payment_provider' => $settings->active_payment_provider === 'square'
                ? ($settings->stripeConnected() ? 'stripe' : null)
                : $settings->active_payment_provider,
        ])->save();

        return response()->json(['ok' => true, 'message' => 'Square account disconnected.']);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve the stored OAuth session, verify state, and return the event.
     *
     * @return array{0: Event, 1: null}|array{0: null, 1: RedirectResponse}
     */
    private function resolveOAuthSession(Request $request, string $provider): array
    {
        $stored = session('payment_oauth');
        session()->forget('payment_oauth');

        $incomingState = $request->query('state');

        if (! $stored
            || ! is_array($stored)
            || ($stored['state'] ?? '') !== $incomingState
            || ($stored['provider'] ?? '') !== $provider
        ) {
            // Invalid state — redirect to dashboard with error
            $redirect = redirect()->route('organizer.dashboard')
                ->with('toast_error', 'Invalid OAuth session. Please try again from the payment settings page.');

            return [null, $redirect];
        }

        $event = Event::find($stored['event_id']);
        if (! $event) {
            $redirect = redirect()->route('organizer.dashboard')
                ->with('toast_error', 'Event not found.');

            return [null, $redirect];
        }

        // Authorize — this will throw if unauthorized
        $this->authorizeEventOwner($event);

        return [$event, null];
    }

    private function getOrCreateSettings(Event $event): EventSetting
    {
        return EventSetting::query()->firstOrCreate(
            ['event_id' => $event->id],
            [
                'is_published' => $event->status === 'published',
                'is_private' => (bool) $event->is_private,
                'allow_offline_payments' => true,
                'offline_payment_methods' => ['cash', 'check'],
                'allow_unpaid_checkin' => false,
            ],
        );
    }

    private function backWithError(Event $event, string $message): RedirectResponse
    {
        return redirect()->route('organizer.events.settings.payment', $event)
            ->with('toast_error', $message);
    }

    /**
     * OAuth + token + REST base for Square (must use the `connect.*` host).
     * Some docs mistakenly use squareupsandbox.com without `connect.` — normalize that.
     */
    private function squarePlatformBaseUrl(): string
    {
        $explicit = config('services.square.oauth_base_url');
        if (is_string($explicit) && trim($explicit) !== '') {
            $base = rtrim(trim($explicit), '/');
        } else {
            $base = config('services.square.environment') === 'sandbox'
                ? 'https://connect.squareupsandbox.com'
                : 'https://connect.squareup.com';
        }

        if (preg_match('#^https?://(www\.)?squareupsandbox\.com#i', $base)) {
            return 'https://connect.squareupsandbox.com';
        }

        return $base;
    }

    /**
     * Fetch the default (or first) Square location ID for the connected merchant.
     */
    private function fetchSquareDefaultLocation(string $accessToken, string $baseUrl): ?string
    {
        try {
            $response = Http::withToken($accessToken)
                ->withHeaders(['Square-Version' => '2024-01-17'])
                ->get("{$baseUrl}/v2/locations");

            if ($response->successful()) {
                $locations = $response->json('locations', []);
                foreach ($locations as $loc) {
                    if (($loc['status'] ?? '') === 'ACTIVE') {
                        return $loc['id'] ?? null;
                    }
                }

                return $locations[0]['id'] ?? null;
            }
        } catch (\Throwable) {
            // Non-critical — location can be set later
        }

        return null;
    }
}
