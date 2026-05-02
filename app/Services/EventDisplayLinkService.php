<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventDisplayLink;
use Illuminate\Support\Str;

class EventDisplayLinkService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(Event $event, array $payload): EventDisplayLink
    {
        $token = $this->generateUniqueToken();

        /** @var EventDisplayLink $row */
        $row = EventDisplayLink::create([
            'event_id' => $event->id,
            'label' => isset($payload['label']) ? Str::limit(trim((string) $payload['label']), 150, '') : null,
            'token' => $token,
            'allowed_ticket_type_ids' => $payload['allowed_ticket_type_ids'] ?? null,
            'max_uses' => $payload['max_uses'] ?? null,
            'times_used' => 0,
            'expires_at' => $payload['expires_at'] ?? null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
        ]);

        return $row->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(EventDisplayLink $link, array $payload): EventDisplayLink
    {
        $link->fill([
            'label' => array_key_exists('label', $payload)
                ? (trim((string) $payload['label']) === '' ? null : Str::limit(trim((string) $payload['label']), 150, ''))
                : $link->label,
            'allowed_ticket_type_ids' => array_key_exists('allowed_ticket_type_ids', $payload)
                ? $payload['allowed_ticket_type_ids']
                : $link->allowed_ticket_type_ids,
            'max_uses' => array_key_exists('max_uses', $payload) ? $payload['max_uses'] : $link->max_uses,
            'expires_at' => array_key_exists('expires_at', $payload) ? $payload['expires_at'] : $link->expires_at,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : $link->is_active,
        ]);
        $link->save();

        return $link->fresh();
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::random(40);
        } while (EventDisplayLink::query()->where('token', $token)->exists());

        return $token;
    }
}
