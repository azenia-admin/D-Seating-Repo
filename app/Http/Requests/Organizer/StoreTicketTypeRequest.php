<?php

namespace App\Http\Requests\Organizer;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreTicketTypeRequest extends FormRequest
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
        /** @var Event|null $event */
        $event = $this->route('event');

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'seat_enabled' => ['required', 'boolean'],
            'quantity_total' => ['nullable', 'integer', 'min:1'],
            'sales_start_at' => ['nullable', 'date'],
            'sales_end_at' => [
                'nullable',
                'date',
                'after_or_equal:sales_start_at',
                function (string $attribute, mixed $value, \Closure $fail) use ($event): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if (! $event instanceof Event || $event->ends_at === null) {
                        return;
                    }
                    if (Carbon::parse($value)->greaterThanOrEqualTo($event->ends_at)) {
                        $fail('Sales end must be before the event end date.');
                    }
                },
            ],
            'min_per_order' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'max_per_order' => ['nullable', 'integer', 'min:1', 'max:20'],
            'visibility' => ['sometimes', 'in:public,hidden,invite_only'],
            'fee_percent' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'fee_type' => ['sometimes', 'in:absorb,pass_through'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Event|null $event */
            $event = $this->route('event');
            if (! $event instanceof Event) {
                return;
            }

            if ($v->errors()->has('seat_enabled')) {
                return;
            }

            $seatEnabled = filter_var($this->input('seat_enabled'), FILTER_VALIDATE_BOOLEAN);

            $format = (string) ($event->event_format ?? 'in_person');
            if ($format === '') {
                $format = 'in_person';
            }
            if ($format === 'virtual' && $seatEnabled) {
                $v->errors()->add(
                    'seat_enabled',
                    'This event is virtual. Attendees can purchase tickets but cannot select seats from a seat map.',
                );

                return;
            }

            $startRaw = $this->input('sales_start_at');
            $endRaw = $this->input('sales_end_at');

            $hasStart = $startRaw !== null && $startRaw !== '';
            $hasEnd = $endRaw !== null && $endRaw !== '';

            // If one is set, require the other.
            if ($hasStart && ! $hasEnd) {
                $v->errors()->add('sales_end_at', 'Sales end is required when sales start is set.');
            }
            if ($hasEnd && ! $hasStart) {
                $v->errors()->add('sales_start_at', 'Sales start is required when sales end is set.');
            }

            // Allow selecting sales windows before today (organizer use-case), but keep the window bounded.
            // If event has a start date, allow up to 20 days before the event starts.
            $tz = $event->timezone ?? config('app.timezone', 'UTC');
            $minStart = $event->starts_at
                ? $event->starts_at->timezone($tz)->copy()->subDays(20)->startOfDay()
                : null;

            try {
                if ($hasStart) {
                    $start = Carbon::parse((string) $startRaw, $tz);
                    if ($minStart && $start->copy()->startOfDay()->lt($minStart)) {
                        $v->errors()->add('sales_start_at', 'Sales start must be within 20 days of the event start date.');
                    }
                }
            } catch (\Throwable $e) {
            }

            try {
                if ($hasEnd) {
                    $end = Carbon::parse((string) $endRaw, $tz);
                    if ($minStart && $end->copy()->startOfDay()->lt($minStart)) {
                        $v->errors()->add('sales_end_at', 'Sales end must be within 20 days of the event start date.');
                    }
                }
            } catch (\Throwable $e) {
            }

            // If event has an end date, cap both sales dates to be <= event end.
            if ($event->ends_at) {
                $eventEnd = $event->ends_at->timezone($tz);
                try {
                    if ($hasStart && Carbon::parse((string) $startRaw, $tz)->greaterThan($eventEnd)) {
                        $v->errors()->add('sales_start_at', 'Sales start must be on or before the event end date.');
                    }
                } catch (\Throwable $e) {
                }
                try {
                    if ($hasEnd && Carbon::parse((string) $endRaw, $tz)->greaterThan($eventEnd)) {
                        $v->errors()->add('sales_end_at', 'Sales end must be on or before the event end date.');
                    }
                } catch (\Throwable $e) {
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function messages(): array
    {
        return [
            'price.required' => 'A price is required (enter 0 for free).',
            'price.min' => 'Price cannot be negative.',
            'sales_end_at.after_or_equal' => 'Sales end date must be on or after the start date.',
            'seat_enabled.required' => 'Choose whether seat selection is on or off for this ticket type.',
        ];
    }
}
