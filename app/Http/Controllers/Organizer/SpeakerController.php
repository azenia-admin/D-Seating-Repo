<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Speaker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SpeakerController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function index(Event $event): View
    {
        $this->authorizeEventBrowseSpeakers($event);

        $speakers = Speaker::query()
            ->where('event_id', $event->id)
            ->orderBy('sort_order')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return view('events.speakers.index', compact('event', 'speakers'));
    }

    public function create(Event $event): View
    {
        $this->authorizeEventManageSpeakers($event);

        $speaker = new Speaker([
            'status' => 'invited',
            'is_featured' => false,
            'sort_order' => 0,
        ]);

        return view('events.speakers.create', compact('event', 'speaker'));
    }

    public function store(Event $event, Request $request): RedirectResponse
    {
        $this->authorizeEventManageSpeakers($event);

        $data = $this->validatePayload($request);
        $data = $this->applyFullName($request, $data);
        $data = $this->applyPhotoUpload($request, $event, $data);

        $nextSort = (int) (Speaker::query()->where('event_id', $event->id)->max('sort_order') ?? 0) + 1;
        if (empty($data['sort_order'])) {
            $data['sort_order'] = $nextSort;
        }

        $speaker = Speaker::create([
            'event_id' => $event->id,
            ...$data,
        ]);

        return $this->redirectAfterMutation(
            $request,
            $event,
            "Speaker \"{$speaker->full_name}\" created."
        );
    }

    public function edit(Event $event, Speaker $speaker): View
    {
        $this->authorizeEventManageSpeakers($event);
        abort_if($speaker->event_id !== $event->id, 404);

        return view('events.speakers.edit', compact('event', 'speaker'));
    }

    public function update(Event $event, Speaker $speaker, Request $request): RedirectResponse
    {
        $this->authorizeEventManageSpeakers($event);
        abort_if($speaker->event_id !== $event->id, 404);

        $data = $this->validatePayload($request);
        $data = $this->applyFullName($request, $data);
        $data = $this->applyPhotoUpload($request, $event, $data, $speaker);

        $speaker->update($data);

        return $this->redirectAfterMutation(
            $request,
            $event,
            "Speaker \"{$speaker->full_name}\" updated."
        );
    }

    public function destroy(Event $event, Speaker $speaker, Request $request): RedirectResponse
    {
        $this->authorizeEventManageSpeakers($event);
        abort_if($speaker->event_id !== $event->id, 404);

        $name = $speaker->full_name;
        if ($speaker->photo_path) {
            Storage::disk('public')->delete($speaker->photo_path);
        }
        $speaker->delete();

        return $this->redirectAfterMutation(
            $request,
            $event,
            "Speaker \"{$name}\" deleted."
        );
    }

    private function redirectAfterMutation(Request $request, Event $event, string $message): RedirectResponse
    {
        if ($request->query('return_to') === 'organizer_design') {
            $url = route('organizer.events.design', $event).'#design-panel-speakers';

            return redirect()->to($url)->with('toast_success', $message);
        }

        return redirect()
            ->route('events.speakers.index', $event)
            ->with('toast_success', $message);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyFullName(Request $request, array $data): array
    {
        $full = trim((string) $request->input('full_name', ''));
        if ($full !== '') {
            [$first, $last] = $this->splitFullName($full);
            $data['first_name'] = $first;
            $data['last_name'] = $last !== '' ? $last : '.';
        }
        unset($data['full_name']);

        return $data;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitFullName(string $full): array
    {
        $full = trim($full);
        if ($full === '') {
            return ['', ''];
        }
        $parts = preg_split('/\s+/u', $full, 2);

        return [
            (string) ($parts[0] ?? ''),
            trim((string) ($parts[1] ?? '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyPhotoUpload(Request $request, Event $event, array $data, ?Speaker $existing = null): array
    {
        if ($request->hasFile('photo')) {
            if ($existing?->photo_path) {
                Storage::disk('public')->delete($existing->photo_path);
            }
            $path = $request->file('photo')->store('events/'.$event->id.'/speakers', 'public');
            $data['photo_path'] = $path;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'full_name' => ['nullable', 'string', 'max:201'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'title' => ['nullable', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:5120'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'twitter_url' => ['nullable', 'url', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'status' => ['required', 'in:invited,confirmed,declined,cancelled'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $full = trim((string) ($validated['full_name'] ?? ''));
        $fn = trim((string) ($validated['first_name'] ?? ''));
        $ln = trim((string) ($validated['last_name'] ?? ''));
        if ($full === '' && ($fn === '' || $ln === '')) {
            throw ValidationException::withMessages([
                'full_name' => [__('Enter a speaker name (or first and last name).')],
            ]);
        }

        unset($validated['photo']);

        return [
            ...$validated,
            'is_featured' => $request->boolean('is_featured'),
        ];
    }
}
