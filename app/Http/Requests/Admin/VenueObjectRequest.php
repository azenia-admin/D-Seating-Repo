<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VenueObjectRequest extends FormRequest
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
            'venue_layout_id' => ['required', 'uuid', Rule::exists('venue_layouts', 'id')],
            'ticket_type_id' => ['nullable', 'uuid', Rule::exists('ticket_types', 'id')],

            'object_type' => ['required', Rule::in(['row', 'table', 'shape'])],

            'label' => ['nullable', 'string', 'max:100'],
            'section_label' => ['nullable', 'string', 'max:100'],

            'x_pos' => ['required', 'numeric'],
            'y_pos' => ['required', 'numeric'],
            'rotation' => ['required', 'numeric'],

            'row_seat_count' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'row_curve' => ['nullable', 'numeric'],
            'row_spacing' => ['nullable', 'numeric'],

            'row_label_enabled' => ['sometimes', 'boolean'],
            'row_label_format' => ['nullable', 'string', 'max:20'],
            'row_label_start' => ['nullable', 'integer'],
            'row_label_direction' => ['nullable', 'string', 'max:10'],
            'row_displayed_type' => ['nullable', 'string', 'max:20'],

            'seat_label_enabled' => ['sometimes', 'boolean'],
            'seat_label_format' => ['nullable', 'string', 'max:20'],
            'seat_label_start' => ['nullable', 'integer'],
            'seat_label_direction' => ['nullable', 'string', 'max:10'],
            'seat_displayed_type' => ['nullable', 'string', 'max:20'],

            'table_shape' => ['nullable', Rule::in(['round', 'rectangle'])],
            'table_chair_count' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'table_open_spaces' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'table_auto_radius' => ['sometimes', 'boolean'],
            'table_width_ft' => ['nullable', 'numeric'],
            'table_depth_ft' => ['nullable', 'numeric'],
            'table_diameter_ft' => ['nullable', 'numeric'],
            'table_label_visible' => ['sometimes', 'boolean'],
            'chair_label_start' => ['nullable', 'integer'],
            'chair_label_direction' => ['nullable', 'string', 'max:20'],

            'shape_type' => ['nullable', Rule::in(['circle', 'square', 'triangle'])],
            'shape_width' => ['nullable', 'numeric'],
            'shape_height' => ['nullable', 'numeric'],
            'shape_color' => ['nullable', 'string', 'size:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validatedForPersistence(): array
    {
        $data = $this->validated();

        foreach (['row_label_enabled', 'seat_label_enabled', 'table_auto_radius', 'table_label_visible'] as $flag) {
            if ($this->has($flag)) {
                $data[$flag] = (bool) $this->boolean($flag);
            }
        }

        return $data;
    }
}

