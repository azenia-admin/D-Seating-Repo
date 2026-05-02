<?php

namespace App\Http\Requests\Organizer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSeatPlannerLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'layout' => ['required', 'array'],
            'layout.roomWidth' => ['required', 'numeric', 'min:10', 'max:500'],
            'layout.roomHeight' => ['required', 'numeric', 'min:10', 'max:500'],
            'layout.layerX' => ['nullable', 'numeric'],
            'layout.layerY' => ['nullable', 'numeric'],
            'layout.scaleX' => ['nullable', 'numeric'],
            'layout.scaleY' => ['nullable', 'numeric'],
            'layout.layoutVersion' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'layout.editor' => ['nullable', 'string', 'max:32'],
            // React floor planner source list (feet); optional when using Konva-only `children`.
            'layout.reactFurniture' => ['nullable', 'array', 'max:50000'],
            // Only user-placed nodes are serialized now; cap stays high for huge layouts / legacy snapshots with grid dots.
            'layout.children' => ['nullable', 'array', 'max:50000'],
        ];
    }
}
