<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventWebsiteTabsRequest extends FormRequest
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
            'visible_tabs' => ['required', 'array', 'min:1', 'max:25'],
            'visible_tabs.*' => [
                'string',
                'max:50',
                Rule::in([
                    'about',
                    'thumbnail',
                    'agenda',
                    'speakers',
                    'exhibitors',
                    'donate',
                    'venue_map',
                ]),
            ],
        ];
    }
}

