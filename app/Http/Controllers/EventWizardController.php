<?php

namespace App\Http\Controllers;

use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventWizardController extends Controller
{
    public function __construct(private readonly EventService $events) {}

    public function step1(): View
    {
        return view('events.wizard.step-1', [
            'selected' => session('wizard.modules', []),
        ]);
    }

    public function storeStep1(Request $request): RedirectResponse
    {
        $allowedModules = ['registration', 'fundraising', 'expo', 'sessions', 'networking', 'main_stage'];

        $data = $request->validate(
            [
                'modules' => ['required', 'array', 'min:1'],
                'modules.*' => ['string', Rule::in($allowedModules)],
            ],
            [
                'modules.required' => 'Please select at least one module to continue.',
                'modules.array' => 'Please select at least one module to continue.',
                'modules.min' => 'Please select at least one module to continue.',
                'modules.*.in' => 'One or more selected modules are invalid. Please try again.',
            ],
            [
                'modules' => 'modules',
            ],
        );

        $modules = array_values(array_unique(array_map('strtolower', $data['modules'] ?? [])));
        session(['wizard.modules' => $modules]);
        session(['wizard.step' => 1]);
        session()->forget(['wizard.fundraising_tools']);
        session(['wizard.step2_completed' => false]);

        // New logic: if fundraising isn't selected, skip Step 2 entirely.
        if (! in_array('fundraising', $modules, true)) {
            session(['wizard.step2_completed' => true]);

            return redirect()->route('events.wizard.step3');
        }

        return redirect()->route('events.wizard.step2');
    }

    public function step2(): View|RedirectResponse
    {
        $modules = session('wizard.modules', []);
        if (count($modules) === 0) {
            return redirect()->route('events.wizard.step1');
        }

        // If fundraising is not enabled, Step 2 is skipped.
        if (! in_array('fundraising', $modules, true)) {
            session(['wizard.step2_completed' => true]);

            return redirect()->route('events.wizard.step3');
        }

        session(['wizard.step' => 2]);

        return view('events.wizard.step-2', [
            'selected' => session('wizard.fundraising_tools', []),
            'modules' => $modules,
        ]);
    }

    public function storeStep2(Request $request): RedirectResponse
    {
        $modules = session('wizard.modules', []);
        if (count($modules) === 0) {
            return redirect()->route('events.wizard.step1');
        }

        $fundraisingEnabled = in_array('fundraising', $modules, true);

        $data = $request->validate(
            [
                'fundraising_tools' => [
                    'array',
                    Rule::requiredIf($fundraisingEnabled),
                    $fundraisingEnabled ? 'min:1' : 'min:0',
                ],
                'fundraising_tools.*' => ['string'],
            ],
            [],
            [
                'fundraising_tools' => 'fundraising tools',
            ],
        );

        $tools = array_values(array_unique(array_map('strtolower', $data['fundraising_tools'] ?? [])));
        session(['wizard.fundraising_tools' => $tools]);
        session(['wizard.step2_completed' => true]);

        return redirect()
            ->route('events.wizard.step3')
            ->with('toast_success', 'Step 2 saved.');
    }

    public function step3(): View|RedirectResponse
    {
        $modules = session('wizard.modules', []);
        if (count($modules) === 0) {
            return redirect()->route('events.wizard.step1');
        }

        $fundraisingEnabled = in_array('fundraising', $modules, true);
        if ($fundraisingEnabled && ! session('wizard.step2_completed', false)) {
            return redirect()->route('events.wizard.step2');
        }

        return view('events.wizard.step-3', [
            'modules' => $modules,
            'fundraisingTools' => session('wizard.fundraising_tools', []),
            'values' => session('wizard.details', []),
        ]);
    }

    public function storeStep3(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $request->merge([
            'seats' => ($request->input('seats') === '' || $request->input('seats') === null)
                ? null
                : $request->input('seats'),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('events', 'slug')],
            'thumbnail_image' => ['required', 'file', 'image', 'max:5120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'timezone' => ['required', 'string', 'max:64'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'location_address' => ['nullable', 'string'],
            'event_format' => ['required', 'in:in_person,virtual,hybrid'],
            'description' => ['nullable', 'string'],
            'seats' => ['nullable', 'integer', 'min:1'],
            'is_private' => ['nullable', 'boolean'],
            // Schedule slots (optional)
            'schedules' => ['nullable', 'array'],
            'schedules.*.label' => ['nullable', 'string', 'max:150'],
            'schedules.*.starts_at' => ['required_with:schedules.*', 'date'],
            'schedules.*.ends_at' => ['required_with:schedules.*', 'date', 'after:schedules.*.starts_at'],
        ]);

        $payload = [
            ...$data,
            'modules' => session('wizard.modules', []),
            'fundraising_tools' => session('wizard.fundraising_tools', []),
            'location_type' => 'venue',
            'capacity' => isset($data['seats']) && $data['seats'] !== null ? (int) $data['seats'] : null,
            'wizard_step' => 3,
            'wizard_completed' => true,
            'is_private' => (bool) ($data['is_private'] ?? false),
        ];

        try {
            $event = $this->events->createEvent((string) $user->getAuthIdentifier(), $payload);
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages([
                'name' => 'Could not create event. Please try again.',
            ]);
        }

        // Thumbnail is mandatory: persist right after event is created so we can store under event folder.
        try {
            $path = $request->file('thumbnail_image')->store('events/'.$event->id.'/thumbnail', 'public');
            $event->forceFill(['thumbnail_image' => $path])->save();
        } catch (\Throwable $e) {
            try {
                $event->delete();
            } catch (\Throwable $e2) {
            }
            throw ValidationException::withMessages([
                'thumbnail_image' => 'Could not upload thumbnail image. Please try again.',
            ]);
        }

        session()->forget(['wizard.modules', 'wizard.fundraising_tools', 'wizard.details']);
        session()->forget(['wizard.step', 'wizard.step2_completed']);

        return redirect()->route('events.dashboard', ['event' => $event->id])
            ->with('toast_success', 'Event created.');
    }
}
