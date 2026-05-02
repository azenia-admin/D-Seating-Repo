<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SquareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SquareController extends Controller
{
    public function __construct(
        private SquareService $square,
    ) {}

    /**
     * Start Square OAuth for the logged-in organizer (vendor). Stores tokens on the user after callback.
     */
    public function connect(): RedirectResponse
    {
        if (! config('services.square.app_id')) {
            return redirect()->route('organizer.dashboard')
                ->with('toast_error', 'Square is not configured on this platform.');
        }

        /** @var User $user */
        $user = Auth::user();

        $state = Str::random(40);
        session([
            'vendor_square_oauth' => [
                'state' => $state,
                'user_id' => $user->id,
            ],
        ]);

        return redirect()->away($this->square->oauthAuthorizeUrl($state));
    }

    /**
     * OAuth callback handler for vendor connect (invoked from PaymentConnectController when session matches).
     */
    public function completeVendorOAuth(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->query('error')) {
            return redirect()->route('organizer.dashboard')
                ->with('toast_error', $request->query('error_description', 'Square connection was cancelled.'));
        }

        $code = $request->query('code');
        if (! is_string($code) || $code === '') {
            return redirect()->route('organizer.dashboard')
                ->with('toast_error', 'No authorization code received from Square.');
        }

        $redirectUri = $this->square->oauthRedirectUri();
        $result = $this->square->exchangeAuthorizationCode($code, $redirectUri);

        if (! $result['ok']) {
            Log::warning('Square vendor OAuth token exchange failed', [
                'user_id' => $user->id,
                'status' => $result['status'] ?? null,
                'body' => $result['body'] ?? null,
            ]);

            return redirect()->route('organizer.dashboard')
                ->with('toast_error', $result['error'] ?? 'Failed to connect Square account.');
        }

        $data = $result['data'];
        $merchantId = $data['merchant_id'] ?? null;
        $accessToken = $data['access_token'] ?? null;

        if (! is_string($merchantId) || $merchantId === '' || ! is_string($accessToken) || $accessToken === '') {
            return redirect()->route('organizer.dashboard')
                ->with('toast_error', 'Invalid token response from Square.');
        }

        $refreshToken = isset($data['refresh_token']) && is_string($data['refresh_token']) ? $data['refresh_token'] : null;

        $locationsResult = $this->square->getLocations($accessToken);
        $locationId = null;
        if ($locationsResult['ok']) {
            $locations = $locationsResult['data']['locations'] ?? [];
            $locations = is_array($locations) ? $locations : [];
            $locationId = $this->square->pickDefaultLocationId($locations);
        }

        $user->forceFill([
            'square_access_token' => $accessToken,
            'square_refresh_token' => $refreshToken,
            'square_merchant_id' => $merchantId,
            'square_location_id' => $locationId,
        ])->save();

        return redirect()->route('organizer.dashboard')
            ->with('toast_success', 'Square account connected to your organizer profile.');
    }

    /**
     * Store sandbox seller access token + merchant id on the authenticated user (dev / manual token only).
     */
    public function saveTestToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'access_token' => ['required', 'string'],
            'merchant_id' => ['required', 'string', 'max:191'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill([
            'square_access_token' => $validated['access_token'],
            'square_merchant_id' => $validated['merchant_id'],
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Square credentials saved.',
        ]);
    }

    /**
     * Fetch locations and persist the default location_id on the user.
     */
    public function fetchLocation(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $token = $user->square_access_token;
        if (! is_string($token) || trim($token) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'No Square access token saved. Call POST /square/save-token first.',
            ], 422);
        }

        $result = $this->square->getLocations($token);
        if (! $result['ok']) {
            $http = $result['status'] ?? null;

            return response()->json([
                'ok' => false,
                'error' => $result['error'],
                'status' => $http,
                'body' => $result['body'] ?? null,
            ], is_int($http) && $http >= 400 && $http < 600 ? $http : 502);
        }

        $locations = $result['data']['locations'] ?? [];
        $locations = is_array($locations) ? $locations : [];
        $first = $locations[0] ?? null;
        $locationId = is_array($first) && isset($first['id']) ? (string) $first['id'] : null;

        $user->forceFill(['square_location_id' => $locationId])->save();

        return response()->json([
            'ok' => true,
            'location_id' => $locationId,
            'locations' => $locations,
        ]);
    }

    /**
     * Create a sandbox payment using stored token + location (defaults to Square test card nonce).
     */
    public function createPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['nullable', 'string', 'size:3'],
            'note' => ['nullable', 'string', 'max:500'],
            'source_id' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $token = $user->square_access_token;
        $locationId = $user->square_location_id;

        if (! is_string($token) || trim($token) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'No Square access token. Save token first.',
            ], 422);
        }
        if (! is_string($locationId) || trim($locationId) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'No square_location_id. Call GET /square/location first.',
            ], 422);
        }

        $currency = strtoupper((string) ($validated['currency'] ?? config('services.square.currency', 'USD')));
        $sourceId = isset($validated['source_id']) && is_string($validated['source_id']) && $validated['source_id'] !== ''
            ? $validated['source_id']
            : null;

        $result = $this->square->createPayment(
            $token,
            $locationId,
            (int) $validated['amount'],
            $currency,
            $sourceId,
            $validated['note'] ?? null,
        );
        if (! $result['ok']) {
            $http = $result['status'] ?? null;

            return response()->json([
                'ok' => false,
                'error' => $result['error'],
                'status' => $http,
                'body' => $result['body'] ?? null,
            ], is_int($http) && $http >= 400 && $http < 600 ? $http : 502);
        }

        return response()->json([
            'ok' => true,
            'payment' => $result['data']['payment'] ?? $result['data'],
        ]);
    }

    /**
     * Create a Square Online Checkout payment link (quick pay).
     */
    public function createCheckoutLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'integer', 'min:1'],
            'name' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'size:3'],
            'redirect_url' => ['nullable', 'url'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $token = $user->square_access_token;
        $locationId = $user->square_location_id;

        if (! is_string($token) || trim($token) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'No Square access token. Save token first.',
            ], 422);
        }
        if (! is_string($locationId) || trim($locationId) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'No square_location_id. Call GET /square/location first.',
            ], 422);
        }

        $amount = (int) ($validated['amount'] ?? 100);
        $currency = strtoupper((string) ($validated['currency'] ?? config('services.square.currency', 'USD')));
        $name = (string) ($validated['name'] ?? 'Payment');
        $redirectUrl = isset($validated['redirect_url']) && is_string($validated['redirect_url']) && $validated['redirect_url'] !== ''
            ? $validated['redirect_url']
            : null;

        $result = $this->square->createCheckoutLink(
            $token,
            $locationId,
            $amount,
            $currency,
            $name,
            $redirectUrl,
        );
        if (! $result['ok']) {
            $http = $result['status'] ?? null;

            return response()->json([
                'ok' => false,
                'error' => $result['error'],
                'status' => $http,
                'body' => $result['body'] ?? null,
            ], is_int($http) && $http >= 400 && $http < 600 ? $http : 502);
        }

        $link = $result['data']['payment_link'] ?? $result['data'];

        return response()->json([
            'ok' => true,
            'payment_link' => $link,
            'url' => is_array($link) ? ($link['url'] ?? $link['long_url'] ?? null) : null,
        ]);
    }
}
