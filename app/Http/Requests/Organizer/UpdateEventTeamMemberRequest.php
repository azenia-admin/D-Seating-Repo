<?php

namespace App\Http\Requests\Organizer;

use App\Rules\ValidTeamMembershipRole;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventTeamMemberRequest extends FormRequest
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
            'email' => ['nullable', 'string', 'email', 'max:191'],
            'role' => ['required', 'string', ValidTeamMembershipRole::forRouteEvent($this->route('event'))],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
