<?php

namespace App\Http\Requests\Organizer;

use App\Models\Event;
use App\Models\EventDisplayLink;
use App\Models\TicketType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventDisplayLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        $link = $this->route('display_link');
        $grandfatherAllowedIds = $link instanceof EventDisplayLink
            ? array_values(array_filter(array_map('strval', (array) ($link->allowed_ticket_type_ids ?? []))))
            : [];

        return [
            'label' => ['nullable', 'string', 'max:150'],
            'allowed_ticket_type_ids' => ['required', 'array', 'min:1'],
            'allowed_ticket_type_ids.*' => [
                'uuid',
                Rule::exists('ticket_types', 'id')->where(function ($q) use ($event): void {
                    $q->where('event_id', $event->id)->orWhereNull('event_id');
                }),
                function (string $attribute, mixed $value, Closure $fail) use ($event, $grandfatherAllowedIds): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }
                    $tt = TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey($value)
                        ->first(['visibility']);
                    if (! $tt) {
                        return;
                    }
                    if ((string) ($tt->visibility ?? '') === 'invite_only') {
                        return;
                    }
                    if (in_array($value, $grandfatherAllowedIds, true)) {
                        return;
                    }
                    $fail(__('Limited display links may only include invite-only ticket types. Use access codes for hidden tickets.'));
                },
            ],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
