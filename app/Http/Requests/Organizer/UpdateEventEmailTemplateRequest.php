<?php

namespace App\Http\Requests\Organizer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventEmailTemplateRequest extends FormRequest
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
        $t = (string) $this->route('type', '');

        return [
            "subject_{$t}" => ['required', 'string', 'max:255'],
            "body_html_{$t}" => ['required', 'string', 'max:200000'],
            "is_active_{$t}" => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $t = (string) $this->route('type', '');
        if ($t === '') {
            return;
        }

        $this->merge([
            "is_active_{$t}" => $this->boolean("is_active_{$t}"),
        ]);
    }

    /**
     * @return array{subject: string, body_html: string, is_active: bool}
     */
    public function normalized(): array
    {
        $t = (string) $this->route('type', '');

        return [
            'subject' => (string) $this->input("subject_{$t}", ''),
            'body_html' => (string) $this->input("body_html_{$t}", ''),
            'is_active' => $this->boolean("is_active_{$t}"),
        ];
    }
}
