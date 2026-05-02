<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketTypeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('event_id') === '') {
            $this->merge(['event_id' => null]);
        }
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
            'ticket_scope' => ['required', Rule::in(['generic', 'event'])],
            'event_id' => ['nullable', 'uuid', Rule::exists('events', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'seat_enabled' => ['sometimes', 'boolean'],
            'quantity_total' => ['nullable', 'integer', 'min:0'],
            'sales_start_at' => ['nullable', 'date'],
            'sales_end_at' => ['nullable', 'date', 'after_or_equal:sales_start_at'],
            'min_per_order' => ['required', 'integer', 'min:1', 'max:255'],
            'max_per_order' => ['nullable', 'integer', 'min:1', 'max:255', 'gte:min_per_order'],
            'visibility' => ['required', Rule::in(['public', 'hidden', 'invite_only'])],
            'fee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'fee_type' => ['required', Rule::in(['absorb', 'pass_through'])],
            'requires_approval' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $scope = (string) ($this->input('ticket_scope') ?? '');
            if ($scope === 'event' && ! filled($this->input('event_id'))) {
                $v->errors()->add('event_id', __('Please select an event.'));
            }
            if ($scope === 'generic' && filled($this->input('event_id'))) {
                $v->errors()->add('event_id', __('Remove the event selection for platform-wide (generic) ticket types.'));
            }
            if ($scope === 'generic') {
                $raw = $this->input('quantity_total');
                if ($raw !== null && $raw !== '') {
                    $v->errors()->add(
                        'quantity_total',
                        __('Generic ticket types must use unlimited inventory (leave total quantity empty).'),
                    );
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function validatedForPersistence(): array
    {
        $data = $this->validated();
        unset($data['ticket_scope']);

        if (($this->input('ticket_scope') ?? '') === 'generic') {
            $data['event_id'] = null;
            $data['quantity_total'] = null;
        }

        foreach (['seat_enabled', 'requires_approval', 'is_active'] as $flag) {
            $data[$flag] = (bool) $this->boolean($flag);
        }

        return $data;
    }
}
