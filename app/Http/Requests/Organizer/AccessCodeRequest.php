<?php

namespace App\Http\Requests\Organizer;

use App\Models\AccessCode;
use App\Models\Event;
use App\Models\TicketType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccessCodeRequest extends FormRequest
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
        $accessCode = $this->route('access_code');
        $ignoreId = $accessCode instanceof AccessCode ? $accessCode->id : null;
        $grandfatherUnlockIds = $accessCode instanceof AccessCode
            ? array_map('strval', (array) ($accessCode->unlocks_ticket_type_ids ?? []))
            : [];

        return [
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('access_codes', 'code')
                    ->where('event_id', $event->id)
                    ->ignore($ignoreId),
            ],
            'unlocks_ticket_type_ids' => ['required', 'array', 'min:1'],
            'unlocks_ticket_type_ids.*' => [
                'uuid',
                Rule::exists('ticket_types', 'id')->where(function ($q) use ($event): void {
                    $q->where('event_id', $event->id)->orWhereNull('event_id');
                }),
                function (string $attribute, mixed $value, Closure $fail) use ($event, $grandfatherUnlockIds): void {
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
                    $vis = (string) ($tt->visibility ?? 'public');
                    if ($vis === 'hidden') {
                        return;
                    }
                    if (in_array($value, $grandfatherUnlockIds, true)) {
                        return;
                    }
                    $fail(__('Access codes may only unlock hidden ticket types. Use a limited display link for invite-only tickets.'));
                },
            ],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        if (is_string($code)) {
            $this->merge([
                'code' => strtoupper(preg_replace('/\s+/', '', trim($code)) ?: $code),
            ]);
        }
    }
}
