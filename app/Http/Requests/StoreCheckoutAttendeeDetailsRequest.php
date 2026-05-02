<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCheckoutAttendeeDetailsRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_city' => ['required', 'string', 'max:100'],
            'address_country' => ['nullable', 'string', 'size:2'],

            'send_to_guests' => ['nullable', 'boolean'],
            // PRD: attendee details step is required per ticket.
            'attendees' => ['required', 'array'],
            'attendees.*.first_name' => ['required', 'string', 'max:100'],
            'attendees.*.last_name' => ['required', 'string', 'max:100'],
            // PRD: attendee email required only when "send to guests" is selected.
            'attendees.*.email' => ['nullable', 'email', 'max:191', 'required_if:send_to_guests,1'],
            'attendees.*.phone' => ['required', 'string', 'max:30'],
            'attendees.*.address_line1' => ['required', 'string', 'max:255'],
            'attendees.*.address_city' => ['required', 'string', 'max:100'],
            'attendees.*.address_country' => ['nullable', 'string', 'size:2'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $order = $this->route('order');
            if (! $order) {
                return;
            }
            $order->loadMissing('lines');
            $expected = (int) $order->lines->where('status', 'active')->count();
            $given = is_array($this->input('attendees')) ? count($this->input('attendees')) : 0;
            if ($expected > 0 && $given !== $expected) {
                $v->errors()->add('attendees', 'Please enter attendee details for each ticket.');
            }
        });
    }
}

