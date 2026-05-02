<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventDisplayLink;
use App\Models\TicketType;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PublicEventDisplayLinkService
{
    private const SESSION_KEY_PREFIX = 'buyer_display_link_token:';

    public function sessionKey(Event $event): string
    {
        return self::SESSION_KEY_PREFIX.(string) $event->id;
    }

    /**
     * Resolve limited display link from ?dl= and/or session, persist valid token in session.
     *
     * @return array{
     *     link: ?EventDisplayLink,
     *     token: ?string,
     *     notice: ?string,
     *     cleared_session: bool
     * }
     */
    public function applyToRequest(Request $request, Event $event): array
    {
        $sessionKey = $this->sessionKey($event);
        $queryRaw = $request->query('dl');

        if ($queryRaw !== null && trim((string) $queryRaw) === '') {
            $request->session()->forget($sessionKey);

            return ['link' => null, 'token' => null, 'notice' => null, 'cleared_session' => true];
        }

        $fromQuery = $queryRaw !== null ? trim((string) $queryRaw) : '';
        if ($fromQuery !== '') {
            $link = $this->resolveActiveLink($event, $fromQuery);
            if ($link === null) {
                $request->session()->forget($sessionKey);

                return [
                    'link' => null,
                    'token' => null,
                    'notice' => __('This registration link is invalid, expired, or no longer active.'),
                    'cleared_session' => true,
                ];
            }
            $request->session()->put($sessionKey, $link->token);

            return ['link' => $link, 'token' => $link->token, 'notice' => null, 'cleared_session' => false];
        }

        $fromSession = $request->session()->get($sessionKey);
        $fromSession = is_string($fromSession) ? trim($fromSession) : '';
        if ($fromSession === '') {
            return ['link' => null, 'token' => null, 'notice' => null, 'cleared_session' => false];
        }

        $link = $this->resolveActiveLink($event, $fromSession);
        if ($link === null) {
            $request->session()->forget($sessionKey);

            return ['link' => null, 'token' => null, 'notice' => null, 'cleared_session' => true];
        }

        return ['link' => $link, 'token' => $link->token, 'notice' => null, 'cleared_session' => false];
    }

    /**
     * @return list<string>
     */
    public function normalizedAllowedTypeIds(EventDisplayLink $link): array
    {
        $raw = $link->allowed_ticket_type_ids;
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter($raw, static fn ($id) => is_string($id) && $id !== ''));
    }

    /**
     * @param  Collection<int, TicketType>  $allTypes
     * @return Collection<int, TicketType>
     */
    public function filterTicketTypes(Collection $allTypes, EventDisplayLink $link): Collection
    {
        $allowed = $this->normalizedAllowedTypeIds($link);
        if ($allowed === []) {
            return $allTypes->take(0);
        }

        return $allTypes->filter(fn (TicketType $t) => in_array((string) $t->id, $allowed, true))->values();
    }

    /**
     * @return array{
     *     allowed_type_ids: ?list<string>,
     *     require_public_visibility: bool,
     *     token: ?string
     * }
     */
    public function checkoutContext(Request $request, Event $event): array
    {
        $sessionKey = $this->sessionKey($event);
        $token = $request->session()->get($sessionKey);
        $token = is_string($token) ? trim($token) : '';
        if ($token === '') {
            return [
                'allowed_type_ids' => null,
                'require_public_visibility' => true,
                'token' => null,
            ];
        }

        $link = $this->resolveActiveLink($event, $token);
        if ($link === null) {
            $request->session()->forget($sessionKey);

            return [
                'allowed_type_ids' => null,
                'require_public_visibility' => true,
                'token' => null,
            ];
        }

        return [
            'allowed_type_ids' => $this->normalizedAllowedTypeIds($link),
            'require_public_visibility' => false,
            'token' => $link->token,
        ];
    }

    /**
     * @param  array<string, int>  $countsByType
     */
    public function assertHoldTicketTypesAllowed(?array $allowedIds, array $countsByType): ?string
    {
        if ($allowedIds === null || $allowedIds === []) {
            return null;
        }

        $allowedSet = array_fill_keys(array_map('strval', $allowedIds), true);
        foreach (array_keys($countsByType) as $ttId) {
            if (! isset($allowedSet[(string) $ttId])) {
                return __('One or more selected tickets are not available with your registration link.');
            }
        }

        return null;
    }

    public function appendDlQuery(?string $url, ?string $token): ?string
    {
        if ($url === null || $url === '' || $token === null || $token === '') {
            return $url;
        }

        $sep = str_contains($url, '?') ? '&' : '?';

        return $url.$sep.'dl='.rawurlencode($token);
    }

    public function resolveActiveLink(Event $event, string $token): ?EventDisplayLink
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 64) {
            return null;
        }

        /** @var EventDisplayLink|null $link */
        $link = EventDisplayLink::query()
            ->where('event_id', $event->id)
            ->where('token', $token)
            ->first();

        if (! $link) {
            return null;
        }

        if (! $link->is_active) {
            return null;
        }

        if ($link->expires_at instanceof CarbonInterface && $link->expires_at->lt(now())) {
            return null;
        }

        if ($link->max_uses !== null && (int) $link->times_used >= (int) $link->max_uses) {
            return null;
        }

        if ($this->normalizedAllowedTypeIds($link) === []) {
            return null;
        }

        return $link;
    }
}
