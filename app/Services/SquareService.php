<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Square REST API (sandbox or production) using a seller access token.
 */
class SquareService
{
    private const SQUARE_API_VERSION = '2024-01-17';

    /** Sandbox Web Payments SDK test nonce (never use in production card flows). */
    public const SANDBOX_CARD_NONCE_OK = 'cnon:card-nonce-ok';

    /** @var list<string> */
    private const OAUTH_SCOPES = [
        'PAYMENTS_WRITE',
        'PAYMENTS_READ',
        'MERCHANT_PROFILE_READ',
        'ORDERS_WRITE',
        'ORDERS_READ',
    ];

    public function baseUrl(): string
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
     * Redirect URI registered in Square Developer — must match authorize + token exchange exactly.
     */
    public function oauthRedirectUri(): string
    {
        $fromEnv = config('services.square.redirect_url');
        if (is_string($fromEnv) && trim($fromEnv) !== '') {
            return trim($fromEnv);
        }

        return route('organizer.payment.square.callback', [], true);
    }

    /**
     * Space-delimited OAuth scope string (must be passed through {@see oauthAuthorizeUrl} for requests).
     */
    public function defaultOAuthScopeString(): string
    {
        return implode(' ', self::OAUTH_SCOPES);
    }

    /**
     * Full browser redirect URL for GET /oauth2/authorize on the connect.* host.
     * Uses RFC3986 query encoding so scope spaces are %20 (not +). Square’s hop to squareupsandbox.com
     * can 400 if the query is built with unencoded spaces or mishandled + encoding.
     */
    public function oauthAuthorizeUrl(string $state): string
    {
        $query = http_build_query(
            [
                'client_id' => (string) config('services.square.app_id'),
                'scope' => $this->defaultOAuthScopeString(),
                'redirect_uri' => $this->oauthRedirectUri(),
                'state' => $state,
                'session' => 'false',
            ],
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        return $this->baseUrl().'/oauth2/authorize?'.$query;
    }

    /**
     * OAuth token exchange (authorization code → tokens).
     *
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, error: string, status: int|null, body: mixed}
     */
    public function exchangeAuthorizationCode(string $code, string $redirectUri): array
    {
        $response = Http::withHeaders(['Square-Version' => self::SQUARE_API_VERSION])
            ->asForm()
            ->post("{$this->baseUrl()}/oauth2/token", [
                'client_id' => config('services.square.app_id'),
                'client_secret' => config('services.square.app_secret'),
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirectUri,
            ]);

        return $this->unwrap($response);
    }

    /**
     * GET /v2/locations
     *
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, error: string, status: int|null, body: mixed}
     */
    public function getLocations(string $accessToken): array
    {
        $response = $this->client($accessToken)->get("{$this->baseUrl()}/v2/locations");

        return $this->unwrap($response);
    }

    /**
     * POST /v2/payments (CreatePayment).
     *
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, error: string, status: int|null, body: mixed}
     */
    public function createPayment(
        string $accessToken,
        string $locationId,
        int $amountCents,
        string $currency = 'USD',
        ?string $sourceId = null,
        ?string $note = null,
        ?string $idempotencyKey = null,
    ): array {
        $sourceId = $sourceId ?? self::SANDBOX_CARD_NONCE_OK;

        $body = [
            'idempotency_key' => $idempotencyKey ?? $this->newIdempotencyKey(),
            'location_id' => $locationId,
            'source_id' => $sourceId,
            'amount_money' => [
                'amount' => $amountCents,
                'currency' => strtoupper($currency),
            ],
        ];
        if ($note !== null && $note !== '') {
            $body['note'] = $note;
        }

        $response = $this->client($accessToken)
            ->post("{$this->baseUrl()}/v2/payments", $body);

        return $this->unwrap($response);
    }

    /**
     * POST /v2/online-checkout/payment-links (Quick Pay checkout link).
     *
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, error: string, status: int|null, body: mixed}
     */
    public function createCheckoutLink(
        string $accessToken,
        string $locationId,
        int $amountCents,
        string $currency = 'USD',
        string $name = 'Payment',
        ?string $redirectUrl = null,
    ): array {
        $body = [
            'idempotency_key' => $this->newIdempotencyKey(),
            'quick_pay' => [
                'name' => $name,
                'price_money' => [
                    'amount' => $amountCents,
                    'currency' => strtoupper($currency),
                ],
                'location_id' => $locationId,
            ],
        ];
        if ($redirectUrl !== null && $redirectUrl !== '') {
            $body['checkout_options'] = [
                'redirect_url' => $redirectUrl,
            ];
        }

        $response = $this->client($accessToken)
            ->post("{$this->baseUrl()}/v2/online-checkout/payment-links", $body);

        return $this->unwrap($response);
    }

    /**
     * Pick first ACTIVE location id, else first location id.
     *
     * @param  array<int, array<string, mixed>>  $locations
     */
    public function pickDefaultLocationId(array $locations): ?string
    {
        foreach ($locations as $loc) {
            if (($loc['status'] ?? '') === 'ACTIVE' && isset($loc['id'])) {
                return (string) $loc['id'];
            }
        }

        $first = $locations[0] ?? null;

        return isset($first['id']) ? (string) $first['id'] : null;
    }

    public function newIdempotencyKey(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @return PendingRequest
     */
    private function client(string $accessToken)
    {
        return Http::withToken($accessToken)
            ->acceptJson()
            ->asJson()
            ->withHeaders(['Square-Version' => self::SQUARE_API_VERSION]);
    }

    /**
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, error: string, status: int|null, body: mixed}
     */
    private function unwrap(Response $response): array
    {
        if ($response->successful()) {
            $data = $response->json();

            return ['ok' => true, 'data' => is_array($data) ? $data : []];
        }

        $json = $response->json();
        $message = 'Square API error';
        if (is_array($json)) {
            $errors = $json['errors'] ?? null;
            if (is_array($errors) && isset($errors[0]['detail'])) {
                $message = (string) $errors[0]['detail'];
            } elseif (isset($json['message'])) {
                $message = (string) $json['message'];
            }
        }

        return [
            'ok' => false,
            'error' => $message,
            'status' => $response->status(),
            'body' => $json ?? $response->body(),
        ];
    }
}
