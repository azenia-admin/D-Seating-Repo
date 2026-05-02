<?php

namespace App\Services;

use App\Models\AccessCode;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

class PublicAccessCodeService
{
    private const SESSION_KEY_PREFIX = 'buyer_access_code_id:';

    public function sessionKey(Event $event): string
    {
        return self::SESSION_KEY_PREFIX.(string) $event->id;
    }

    public function normalizeCodeInput(string $raw): string
    {
        $code = strtoupper(trim($raw));

        return preg_replace('/\s+/', '', $code) ?: $code;
    }

    public function forget(Request $request, Event $event): void
    {
        $request->session()->forget($this->sessionKey($event));
    }

    /**
     * @param  list<string>|null  $displayLinkAllowedTypeIds  When a limited display link is active, at least one unlocked type must be in this list.
     * @return array{success: bool, message?: string, access_code?: AccessCode}
     */
    public function apply(
        Request $request,
        Event $event,
        string $codeInput,
        ?array $displayLinkAllowedTypeIds = null,
    ): array {
        $norm = $this->normalizeCodeInput($codeInput);
        if ($norm === '') {
            return ['success' => false, 'message' => __('Please enter an access code.')];
        }

        $ac = $this->resolveActiveAccessCode($event, $norm);
        if ($ac === null) {
            return ['success' => false, 'message' => __('That access code is not valid for this event.')];
        }

        $unlockIds = array_map('strval', (array) ($ac->unlocks_ticket_type_ids ?? []));
        if ($displayLinkAllowedTypeIds !== null && $displayLinkAllowedTypeIds !== []) {
            $allowed = array_map('strval', $displayLinkAllowedTypeIds);
            $overlap = array_intersect($unlockIds, $allowed);
            if (empty($overlap)) {
                return [
                    'success' => false,
                    'message' => __('This code unlocks a ticket type that is not available on this page.'),
                ];
            }
        }

        $request->session()->put($this->sessionKey($event), (string) $ac->id);

        return ['success' => true, 'access_code' => $ac];
    }

    public function resolveFromSession(Request $request, Event $event): ?AccessCode
    {
        $id = $request->session()->get($this->sessionKey($event));
        if (! is_string($id) || $id === '') {
            return null;
        }

        /** @var AccessCode|null $row */
        $row = AccessCode::query()->where('event_id', $event->id)->whereKey($id)->first();
        if ($row === null) {
            $this->forget($request, $event);

            return null;
        }

        $fresh = $this->resolveActiveAccessCode($event, (string) $row->code);
        if ($fresh === null || (string) $fresh->id !== (string) $row->id) {
            $this->forget($request, $event);

            return null;
        }

        return $fresh;
    }

    public function resolveActiveAccessCode(Event $event, string $normalizedCode): ?AccessCode
    {
        if ($normalizedCode === '') {
            return null;
        }

        /** @var AccessCode|null $row */
        $row = AccessCode::query()
            ->where('event_id', $event->id)
            ->where('code', $normalizedCode)
            ->first();

        if ($row === null || ! $row->is_active) {
            return null;
        }

        $now = now();
        if ($row->valid_from instanceof CarbonInterface && $now->lt($row->valid_from)) {
            return null;
        }

        if ($row->valid_until instanceof CarbonInterface && $now->gt($row->valid_until)) {
            return null;
        }

        if ($row->max_uses !== null && (int) $row->times_used >= (int) $row->max_uses) {
            return null;
        }

        $unlockIds = array_filter(array_map('strval', (array) ($row->unlocks_ticket_type_ids ?? [])));
        if (empty($unlockIds)) {
            return null;
        }

        $existsCount = TicketType::query()
            ->forEvent((string) $event->id)
            ->whereIn('id', $unlockIds)
            ->count();

        if ($existsCount === 0) {
            return null;
        }

        $unlockIdsUnique = array_values(array_unique($unlockIds));
        $hiddenCount = TicketType::query()
            ->forEvent((string) $event->id)
            ->whereIn('id', $unlockIdsUnique)
            ->where('visibility', 'hidden')
            ->count();

        if ($hiddenCount !== count($unlockIdsUnique)) {
            return null;
        }

        return $row;
    }

    /**
     * @return array{access_code: ?AccessCode, unlocked_ticket_type_ids: list<string>}
     */
    public function checkoutContext(Request $request, Event $event): array
    {
        $ac = $this->resolveFromSession($request, $event);
        $ids = $ac ? array_values(array_filter(array_map('strval', (array) ($ac->unlocks_ticket_type_ids ?? [])))) : [];

        return [
            'access_code' => $ac,
            'unlocked_ticket_type_ids' => $ids,
        ];
    }

    /**
     * @param  array<string, int>  $countsByType
     */
    public function assertHoldTicketTypesAllowedForAccessCode(?AccessCode $ac, array $countsByType, string $eventId): ?string
    {
        if ($ac === null) {
            return null;
        }

        $unlockIds = array_map('strval', (array) ($ac->unlocks_ticket_type_ids ?? []));

        foreach (array_keys($countsByType) as $ttId) {
            $tt = TicketType::query()
                ->forEvent($eventId)
                ->whereKey($ttId)
                ->first(['id', 'visibility']);
            if (! $tt) {
                return __('One or more ticket types are invalid.');
            }
            if (in_array((string) $tt->id, $unlockIds, true)) {
                continue;
            }
            if ((string) ($tt->visibility ?? 'public') !== 'public') {
                return __('One or more ticket types require a valid access code.');
            }
        }

        return null;
    }

    public function isAccessCodeStillValid(AccessCode $ac): bool
    {
        $event = $ac->event;
        if (! $event) {
            return false;
        }

        return $this->resolveActiveAccessCode($event, (string) $ac->code) !== null;
    }

    /**
     * Count one use when an order reaches paid/free (same moment as discount usage).
     */
    public function incrementTimesUsedIfEligible(Order $order): void
    {
        if (! $order->access_code_id) {
            return;
        }

        if (! in_array($order->status, ['paid', 'free'], true)) {
            return;
        }

        AccessCode::query()
            ->whereKey($order->access_code_id)
            ->where('event_id', $order->event_id)
            ->lockForUpdate()
            ->increment('times_used');
    }
}
