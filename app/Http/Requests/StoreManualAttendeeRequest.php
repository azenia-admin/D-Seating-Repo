<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\TicketType;
use App\Models\VenueSeat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreManualAttendeeRequest extends FormRequest
{
    public function resolvedAttendeeType(Event $event): string
    {
        $format = (string) ($event->event_format ?? 'in_person');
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
        /** @var Event $event */
        $event = $this->route('event');
        $format = (string) ($event->event_format ?? 'in_person');

        $rules = [
            'ticket_type_id' => ['required', 'uuid'],
            'qty' => ['required', 'integer', 'min:1', 'max:50'],

            'buyer_first_name' => ['required', 'string', 'max:100'],
            'buyer_last_name' => ['required', 'string', 'max:100'],
            'buyer_email' => ['required', 'email', 'max:191'],
            'buyer_phone' => ['nullable', 'string', 'max:30'],

            'payment_method' => ['required', 'in:cash,check'],
            'mark_paid' => ['nullable', 'boolean'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],

            'send_to_guests' => ['nullable', 'boolean'],
            'attendees' => ['array'],
            'attendees.*.first_name' => ['nullable', 'string', 'max:100'],
            'attendees.*.last_name' => ['nullable', 'string', 'max:100'],
            'attendees.*.email' => ['nullable', 'email', 'max:191'],
            'attendees.*.phone' => ['nullable', 'string', 'max:30'],
            'attendees.*.address_line1' => ['nullable', 'string', 'max:255'],
            'attendees.*.address_city' => ['nullable', 'string', 'max:100'],
            'attendees.*.address_country' => ['nullable', 'string', 'size:2'],

            'seat_ids' => ['array'],
            'seat_ids.*' => ['uuid'],

            'virtual_link' => ['nullable', 'string', 'max:500', 'url'],
        ];

        if ($format === 'hybrid') {
            $rules['attendee_type'] = ['required', 'in:in_person,virtual'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Event $event */
            $event = $this->route('event');
            $data = $this->all();

            $ticketType = TicketType::query()
                ->forEvent((string) $event->id)
                ->whereKey($data['ticket_type_id'] ?? null)
                ->first();

            if (! $ticketType) {
                return;
            }

            $formatEarly = (string) ($event->event_format ?? 'in_person');
            if ($formatEarly === '') {
                $formatEarly = 'in_person';
            }
            if ($formatEarly === 'virtual' && $ticketType->seat_enabled) {
                $v->errors()->add(
                    'ticket_type_id',
                    'This event is virtual. Attendees can purchase tickets but cannot select seats from a seat map.',
                );

                return;
            }

            $qty = (int) ($data['qty'] ?? 0);
            $min = max(1, (int) ($ticketType->min_per_order ?? 1));
            if ($qty < $min) {
                $v->errors()->add('qty', 'Select at least '.$min.' ticket(s) for this ticket type.');

                return;
            }
            $max = $ticketType->max_per_order;
            if ($max !== null && (int) $max > 0 && $qty > (int) $max) {
                $v->errors()->add('qty', 'You can add a maximum of '.(int) $max.' ticket(s) for this ticket type in one order.');

                return;
            }

            $format = (string) ($event->event_format ?? 'in_person');
            if ($format === '') {
                $format = 'in_person';
            }

            $inputType = $data['attendee_type'] ?? null;
            $effective = match ($format) {
                'virtual' => 'virtual',
                'hybrid' => is_string($inputType) && in_array($inputType, ['in_person', 'virtual'], true) ? $inputType : '',
                default => 'in_person',
            };

            if ($format === 'hybrid' && $effective === '') {
                $v->errors()->add('attendee_type', 'Choose an attendance type for this registration.');
            }

            if ($effective === '') {
                return;
            }

            if ($format === 'hybrid' && $effective === 'virtual' && $ticketType->seat_enabled) {
                $v->errors()->add(
                    'ticket_type_id',
                    'Online registrations for hybrid events can only use ticket types without seat selection. Choose a general-admission ticket type or switch attendance to in person.',
                );

                return;
            }

            $seatIds = array_values(array_unique(array_filter($data['seat_ids'] ?? [], fn ($id) => is_string($id) && $id !== '')));

            $needsSeats = $ticketType->seat_enabled && $effective === 'in_person';
            if ($needsSeats) {
                if (count($seatIds) !== $qty) {
                    $v->errors()->add('seat_ids', 'Select exactly '.$qty.' seat(s) for this ticket type.');

                    return;
                }

                $seats = VenueSeat::query()
                    ->whereIn('id', $seatIds)
                    ->whereHas('layout', fn ($q) => $q->where('event_id', $event->id))
                    ->where('ticket_type_id', $ticketType->id)
                    ->get(['id', 'status']);

                if ($seats->count() !== count($seatIds)) {
                    $v->errors()->add('seat_ids', 'One or more seats are not valid for this ticket or venue.');

                    return;
                }

                $bad = $seats->first(fn ($s) => $s->status !== 'available');
                if ($bad) {
                    $v->errors()->add('seat_ids', 'One or more selected seats are no longer available.');
                }
            } elseif (count($seatIds) > 0 && $effective === 'virtual') {
                $v->errors()->add('seat_ids', 'Virtual attendees cannot have assigned seats.');
            }
        });
    }
}
