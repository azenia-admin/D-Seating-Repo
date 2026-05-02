<?php

namespace App\Services;

use App\Models\AccessCode;
use App\Models\Event;
use Illuminate\Support\Str;

class AccessCodeService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Event $event, array $payload): AccessCode
    {
        $code = $this->normalizeCode((string) ($payload['code'] ?? ''));

        /** @var AccessCode $row */
        $row = AccessCode::create([
            'event_id' => $event->id,
            'unlocks_ticket_type_ids' => $payload['unlocks_ticket_type_ids'],
            'code' => $code,
            'max_uses' => $payload['max_uses'] ?? null,
            'times_used' => 0,
            'valid_from' => $payload['valid_from'] ?? null,
            'valid_until' => $payload['valid_until'] ?? null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
        ]);

        return $row->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(AccessCode $accessCode, array $payload): AccessCode
    {
        $code = $this->normalizeCode((string) ($payload['code'] ?? $accessCode->code));

        $accessCode->fill([
            'code' => $code,
            'unlocks_ticket_type_ids' => $payload['unlocks_ticket_type_ids'] ?? $accessCode->unlocks_ticket_type_ids,
            'max_uses' => array_key_exists('max_uses', $payload) ? $payload['max_uses'] : $accessCode->max_uses,
            'valid_from' => $payload['valid_from'] ?? $accessCode->valid_from,
            'valid_until' => $payload['valid_until'] ?? $accessCode->valid_until,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : $accessCode->is_active,
        ]);
        $accessCode->save();

        return $accessCode->fresh();
    }

    private function normalizeCode(string $raw): string
    {
        $code = strtoupper(trim($raw));
        $code = preg_replace('/\s+/', '', $code) ?: $code;

        return Str::limit($code, 100, '');
    }
}
