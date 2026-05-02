<?php

namespace App\Http\Requests\Organizer;

use App\Rules\ValidTeamMembershipRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|Rule>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'role' => ['required', 'string', ValidTeamMembershipRole::forRouteEvent($this->route('event'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_name.required' => __('Please enter a first name.'),
            'email.required' => __('Please enter an email address.'),
            'email.email' => __('Enter a valid email address.'),
            'role.required' => __('Please choose a role.'),
        ];
    }
}
