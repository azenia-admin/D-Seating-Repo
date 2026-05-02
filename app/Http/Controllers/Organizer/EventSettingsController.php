<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventSettingsController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function team(Event $event): View
    {
        $this->authorizeEventOwner($event);

        return view('organizer.events.settings.team', compact('event'));
    }

    public function payment(Event $event): View
    {
        $this->authorizeEventManageSettings($event);

        $settings = EventSetting::query()->firstOrCreate(
            ['event_id' => $event->id],
            [
                'is_published' => $event->status === 'published',
                'is_private' => (bool) $event->is_private,
                // Default for new events: allow offline payments at checkout (PRD).
                'allow_offline_payments' => true,
                'offline_payment_methods' => ['cash', 'check'],
                'allow_unpaid_checkin' => false,
            ],
        );

        return view('organizer.events.settings.payment', [
            'event' => $event,
            'settings' => $settings,
            'paymentTab' => 'payment',
        ]);
    }

    public function paymentTaxes(Event $event): View
    {
        $this->authorizeEventManageSettings($event);

        $settings = EventSetting::query()->firstOrCreate(
            ['event_id' => $event->id],
            [
                'is_published' => $event->status === 'published',
                'is_private' => (bool) $event->is_private,
                'allow_offline_payments' => true,
                'offline_payment_methods' => ['cash', 'check'],
                'allow_unpaid_checkin' => false,
            ],
        );

        return view('organizer.events.settings.payment-taxes', [
            'event' => $event,
            'settings' => $settings,
            'paymentTab' => 'taxes',
        ]);
    }

    public function updatePaymentTaxes(Event $event, Request $request): RedirectResponse
    {
        $this->authorizeEventManageSettings($event);

        $data = $request->validate([
            'tax_id' => ['nullable', 'string', 'max:120'],
        ]);

        $settings = EventSetting::query()->firstOrCreate(
            ['event_id' => $event->id],
            [
                'is_published' => $event->status === 'published',
                'is_private' => (bool) $event->is_private,
            ],
        );

        $raw = $data['tax_id'] ?? null;
        $taxId = is_string($raw) ? trim($raw) : null;

        $settings->forceFill([
            'tax_id' => $taxId === '' || $taxId === null ? null : $taxId,
        ])->save();

        return redirect()
            ->route('organizer.events.settings.payment.taxes', ['event' => $event->id])
            ->with('toast_success', __('Tax settings saved.'));
    }

    public function updatePayment(Event $event, Request $request): JsonResponse|RedirectResponse
    {
        $this->authorizeEventManageSettings($event);

        $data = $request->validate([
            'allow_unpaid_checkin' => ['required', 'boolean'],
            'allow_offline_payments' => ['sometimes', 'boolean'],
            'offline_payment_methods' => ['sometimes', 'array'],
            'offline_payment_methods.*' => ['in:cash,check'],
        ]);

        $settings = EventSetting::query()->firstOrCreate(
            ['event_id' => $event->id],
            [
                'is_published' => $event->status === 'published',
                'is_private' => (bool) $event->is_private,
            ],
        );

        $settings->forceFill([
            'allow_unpaid_checkin' => $data['allow_unpaid_checkin'],
            'allow_offline_payments' => (bool) ($data['allow_offline_payments'] ?? false),
            'offline_payment_methods' => array_values(array_unique(array_filter(
                array_map('strval', (array) ($data['offline_payment_methods'] ?? []))
            ))),
        ])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Payment settings saved.',
                'allow_unpaid_checkin' => (bool) $settings->allow_unpaid_checkin,
                'allow_offline_payments' => (bool) ($settings->allow_offline_payments ?? false),
                'offline_payment_methods' => (array) ($settings->offline_payment_methods ?? []),
            ]);
        }

        return redirect()
            ->route('organizer.events.settings.payment', ['event' => $event->id])
            ->with('toast_success', 'Payment settings saved.');
    }
}
