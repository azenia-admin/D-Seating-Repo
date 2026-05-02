<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CompleteCheckoutRequest extends FormRequest
{
    /**
     * Legacy hybrid orders may omit per-line attendee_type; use the submitted choice for all lines.
     */
    public function resolvedAttendeeTypeForOrder(Order $order): string
    {
        $order->loadMissing('event');
        $format = (string) ($order->event?->event_format ?? 'in_person');
        if ($format === '') {
            $format = 'in_person';
        }

        return match ($format) {
            'virtual' => 'virtual',
            'hybrid' => (string) ($this->input('attendee_type') ?? ''),
            default => 'in_person',
        };
    }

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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'send_to_guests' => ['required', 'accepted'],
            'payment_method' => ['nullable', Rule::in(['stripe', 'square', 'cash', 'check'])],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_city' => ['required', 'string', 'max:100'],
            'address_country' => ['nullable', 'string', 'size:2'],

            'attendees' => ['required', 'array', 'min:1'],
            'attendees.*.first_name' => ['required', 'string', 'max:100'],
            'attendees.*.last_name' => ['required', 'string', 'max:100'],
            'attendees.*.email' => ['required', 'email', 'max:191'],
            'attendees.*.phone' => ['required', 'string', 'max:30'],
            'attendees.*.address_line1' => ['required', 'string', 'max:255'],
            'attendees.*.address_city' => ['required', 'string', 'max:100'],
            'attendees.*.address_country' => ['nullable', 'string', 'size:2'],

            'stripe_payment_method' => ['nullable', 'string'],
            'stripe_payment_intent_id' => ['nullable', 'string', 'regex:/^pi_[a-zA-Z0-9]+$/'],
            'square_source_id' => ['nullable', 'string', 'max:512'],

            'attendee_type' => ['nullable', Rule::in(['in_person', 'virtual'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Order|null $order */
            $order = $this->route('order');
            if (! $order) {
                return;
            }

            $order->loadMissing(['event', 'lines.ticketType']);
            $format = (string) ($order->event?->event_format ?? 'in_person');
            if ($format === '') {
                $format = 'in_person';
            }

            $lines = $order->lines->where('status', 'active')->values();
            $attendees = $this->input('attendees');
            $attendeeCount = is_array($attendees) ? count($attendees) : 0;
            if ($attendeeCount !== $lines->count()) {
                $v->errors()->add('attendees', 'Attendee details are required for each ticket.');

                return;
            }
            $needsOrderLevelHybridChoice = $format === 'hybrid'
                && $lines->contains(fn ($line) => ! filled($line->attendee_type));

            if ($needsOrderLevelHybridChoice) {
                $inputType = $this->input('attendee_type');
                $effective = is_string($inputType) && in_array($inputType, ['in_person', 'virtual'], true) ? $inputType : '';

                if ($effective === '') {
                    $v->errors()->add('attendee_type', 'Choose whether you will attend in person or online.');

                    return;
                }

                if ($effective === 'virtual') {
                    $hasSeat = $lines->contains(fn ($line) => $line->seat_id !== null && $line->seat_id !== '');
                    if ($hasSeat) {
                        $v->errors()->add('attendee_type', 'Online attendance cannot include reserved seats. Remove seats or start checkout again for online-only tickets.');
                    }
                }

                if ($effective === 'in_person') {
                    foreach ($lines as $line) {
                        $tt = $line->ticketType;
                        if ($tt && $tt->seat_enabled && ($line->seat_id === null || $line->seat_id === '')) {
                            $v->errors()->add('attendee_type', 'Each reserved ticket must have a seat before checkout can complete.');
                            break;
                        }
                    }
                }

                return;
            }

            foreach ($lines as $line) {
                $atype = (string) ($line->attendee_type ?? '');
                if ($atype === 'virtual' && $line->seat_id !== null && $line->seat_id !== '') {
                    $v->errors()->add('attendee_type', 'This order has an invalid seat assignment for an online ticket.');

                    return;
                }
                if ($atype === 'in_person' && $line->ticketType?->seat_enabled && ($line->seat_id === null || $line->seat_id === '')) {
                    $v->errors()->add('attendee_type', 'Each reserved ticket must have a seat before checkout can complete.');

                    return;
                }
            }

            $totalCents = (int) ($order->total_cents ?? 0);
            $pm = (string) ($this->input('payment_method') ?? '');
            if ($totalCents > 0 && $pm === 'square') {
                $tok = trim((string) ($this->input('square_source_id') ?? ''));
                if ($tok === '') {
                    $v->errors()->add('square_source_id', 'Square card details are required to complete payment.');
                }
            }
        });
    }
}
