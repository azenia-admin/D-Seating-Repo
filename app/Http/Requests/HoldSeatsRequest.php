<?php

namespace App\Http\Requests;

use App\Http\Controllers\PublicEventAttendController;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class HoldSeatsRequest extends FormRequest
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
        return [
            'attendee_type' => ['nullable', Rule::in(['in_person', 'virtual'])],

            'seat_ids' => ['array', 'max:20'],
            'seat_ids.*' => ['uuid'],

            'ga_quantities' => ['array'],
            'ga_quantities.*' => ['integer', 'min:0', 'max:20'],

            /** @var array<string, string>|null seat id → buyer-facing title from map (e.g. "E · Seat 3") */
            'seat_titles' => ['nullable', 'array'],
            'seat_titles.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $slug = (string) ($this->route('slug') ?? '');
            if ($slug === '') {
                return;
            }

            $event = Event::query()->where('slug', $slug)->first();
            if (! $event) {
                return;
            }

            $format = (string) ($event->event_format ?? 'in_person');
            if ($format === '') {
                $format = 'in_person';
            }

            $seatIds = $this->input('seat_ids', []);
            $seatIds = is_array($seatIds) ? $seatIds : [];
            $gaQuantities = $this->input('ga_quantities', []);
            $gaQuantities = is_array($gaQuantities) ? $gaQuantities : [];
            $gaQuantities = array_filter($gaQuantities, fn ($qty) => is_numeric($qty) && (int) $qty > 0);

            $attendeeType = $this->input('attendee_type');
            $attendeeType = is_string($attendeeType) ? $attendeeType : null;

            $assertGaTypesAreNotSeated = function () use ($v, $event, $gaQuantities): bool {
                foreach (array_keys($gaQuantities) as $ttId) {
                    if (! is_string($ttId) && ! is_numeric($ttId)) {
                        continue;
                    }
                    $tt = TicketType::query()
                        ->forEvent((string) $event->id)
                        ->whereKey((string) $ttId)
                        ->first();
                    if (! $tt || $tt->seat_enabled) {
                        $v->errors()->add('ga_quantities', 'Quantity-based tickets must use ticket types without seat selection (general admission).');

                        return false;
                    }
                }

                return true;
            };

            if ($format === 'virtual') {
                if (count($seatIds) > 0) {
                    $v->errors()->add('seat_ids', 'This online-only event does not use reserved seating.');
                }
                if ($attendeeType !== null && $attendeeType !== 'virtual') {
                    $v->errors()->add('attendee_type', 'Invalid attendee type for this event.');
                }
                if (count($gaQuantities) === 0) {
                    $v->errors()->add('ga_quantities', 'Select at least one ticket to continue.');
                }
                if (! $assertGaTypesAreNotSeated()) {
                    return;
                }

                return;
            }

            if ($format === 'hybrid') {
                $sessionKey = PublicEventAttendController::sessionKey((string) $event->id);
                $sessionChoice = $this->session()->get($sessionKey);

                if ($attendeeType === 'virtual') {
                    if ($sessionChoice !== 'virtual') {
                        $v->errors()->add('attendee_type', 'Choose online attendance from the event page before reserving these tickets.');
                    }
                    if (count($seatIds) > 0) {
                        $v->errors()->add('seat_ids', 'Online attendance cannot include reserved seats.');
                    }
                    if (count($gaQuantities) === 0) {
                        $v->errors()->add('ga_quantities', 'Select at least one ticket to continue.');
                    }
                    if (! $assertGaTypesAreNotSeated()) {
                        return;
                    }

                    return;
                }

                if ($sessionChoice !== 'in_person') {
                    $v->errors()->add('seat_ids', 'Choose in-person attendance before selecting seats.');

                    return;
                }
                if (count($seatIds) === 0 && count($gaQuantities) === 0) {
                    $v->errors()->add('seat_ids', 'Select at least one seat or general-admission ticket quantity to continue.');

                    return;
                }
                if (! $assertGaTypesAreNotSeated()) {
                    return;
                }

                return;
            }

            // in_person
            if ($attendeeType !== null && $attendeeType !== 'in_person') {
                $v->errors()->add('attendee_type', 'Invalid attendee type for this event.');
            }
            if (count($seatIds) === 0 && count($gaQuantities) === 0) {
                $v->errors()->add('seat_ids', 'Select at least one seat or general-admission ticket quantity to continue.');

                return;
            }
            if (! $assertGaTypesAreNotSeated()) {
                return;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seat_ids.max' => 'You may select a maximum of 20 seats at a time.',
            'seat_ids.*.uuid' => 'One or more seat IDs are invalid.',
        ];
    }
}
