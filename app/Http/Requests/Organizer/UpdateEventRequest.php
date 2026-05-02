<?php

namespace App\Http\Requests\Organizer;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        $incomingSlug = $this->input('slug');
        $incomingSlug = is_string($incomingSlug) ? trim($incomingSlug) : '';

        if ($incomingSlug === '') {
            $name = $this->input('name');
            $name = is_string($name) && trim($name) !== '' ? trim($name) : (string) ($event?->name ?? 'event');

            $slug = $this->generateUniqueSlugForUpdate($name, $event?->id);

            $this->merge([
                'slug' => $slug,
            ]);
        }
    }

    private function generateUniqueSlugForUpdate(string $name, ?string $ignoreEventId): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'event';
        $base = Str::limit($base, 50, '');
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'event';
        }

        $slug = $base;
        $i = 2;
        while ($this->slugExists($slug, $ignoreEventId)) {
            $suffix = '-'.$i;
            $slug = Str::limit($base, 50 - strlen($suffix), '').$suffix;
            $slug = trim($slug, '-');
            $i++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?string $ignoreEventId): bool
    {
        $q = Event::query()->where('slug', $slug);
        if (is_string($ignoreEventId) && $ignoreEventId !== '') {
            $q->where('id', '!=', $ignoreEventId);
        }

        return $q->exists();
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
        /** @var Event|null $event */
        $event = $this->route('event');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('events', 'slug')->ignore($event?->id),
            ],
            'thumbnail_image' => ['nullable', 'file', 'image', 'max:5120'],
            'event_format' => ['required', 'in:in_person,virtual,hybrid'],
            'event_logo' => ['nullable', 'file', 'image', 'max:5120'],
            'organizer_name' => ['nullable', 'string', 'max:191'],
            'organizer_support_email' => ['nullable', 'email', 'max:191'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date', 'after:starts_at'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'location_address' => ['nullable', 'string'],
            'location_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'location_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'location_place_id' => ['nullable', 'string', 'max:255'],
            'location_formatted_address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'event_type' => ['nullable', 'string', 'max:100'],
            'location_type' => ['nullable', 'in:venue,online,tbd,other'],
            'pre_event_access_at' => ['nullable', 'date'],
            'allow_post_event_access' => ['sometimes', 'boolean'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'confirm_capacity_reset' => ['sometimes', 'boolean'],
            'fundraising_tools' => ['nullable', 'array'],
            'fundraising_tools.*' => ['string', 'max:64'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', Rule::in(['registration', 'fundraising', 'expo', 'sessions', 'networking', 'main_stage'])],
            'is_private' => ['sometimes', 'boolean'],
            // Schedule slots
            'schedules' => ['nullable', 'array'],
            'schedules.*.label' => ['nullable', 'string', 'max:150'],
            'schedules.*.starts_at' => ['required_with:schedules.*', 'date'],
            'schedules.*.ends_at' => ['required_with:schedules.*', 'date', 'after:schedules.*.starts_at'],
        ];
    }
}
