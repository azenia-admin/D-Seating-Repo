<?php

namespace App\Http\Requests\Organizer;

use App\Enums\OrganizerPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'permissions' => StoreEventRoleRequest::normalizePermissionKeys($this->input('permissions')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(OrganizerPermission::all())],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Please enter a role name.'),
            'permissions.*.in' => __('One or more selected permissions are invalid.'),
        ];
    }
}
