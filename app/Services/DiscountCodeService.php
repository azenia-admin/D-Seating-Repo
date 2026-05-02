<?php

namespace App\Services;

use App\Models\DiscountCode;
use App\Models\Event;
use Illuminate\Support\Str;

class DiscountCodeService
{
    /**
     * @param array<string, mixed> $payload
     */
    public function create(Event $event, array $payload): DiscountCode
    {
        $code = strtoupper(trim((string) ($payload['code'] ?? '')));
        $code = preg_replace('/\s+/', '', $code) ?: $code;

        /** @var DiscountCode $discount */
        $discount = DiscountCode::create([
            'event_id' => $event->id,
            'code' => Str::limit($code, 100, ''),
            'discount_type' => $payload['discount_type'],
            'discount_value' => $payload['discount_value'],
            'scope' => $payload['scope'] ?? 'order',
            'applicable_ticket_type_ids' => $payload['applicable_ticket_type_ids'] ?? null,
            'max_uses' => $payload['max_uses'] ?? null,
            'valid_from' => $payload['valid_from'] ?? null,
            'valid_until' => $payload['valid_until'] ?? null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
        ]);

        return $discount->fresh();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function update(DiscountCode $discount, array $payload): DiscountCode
    {
        $code = strtoupper(trim((string) ($payload['code'] ?? $discount->code)));
        $code = preg_replace('/\s+/', '', $code) ?: $code;

        $discount->fill([
            'code' => Str::limit($code, 100, ''),
            'discount_type' => $payload['discount_type'] ?? $discount->discount_type,
            'discount_value' => $payload['discount_value'] ?? $discount->discount_value,
            'scope' => $payload['scope'] ?? $discount->scope,
            'applicable_ticket_type_ids' => $payload['applicable_ticket_type_ids'] ?? $discount->applicable_ticket_type_ids,
            'max_uses' => $payload['max_uses'] ?? $discount->max_uses,
            'valid_from' => $payload['valid_from'] ?? $discount->valid_from,
            'valid_until' => $payload['valid_until'] ?? $discount->valid_until,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : $discount->is_active,
        ]);
        $discount->save();

        return $discount->fresh();
    }
}

