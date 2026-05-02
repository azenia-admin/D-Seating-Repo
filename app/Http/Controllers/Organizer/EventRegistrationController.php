<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\OrganizerPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\UpdateEventEmailTemplateRequest;
use App\Mail\TemplatedTransactionalMail;
use App\Models\AccessCode;
use App\Models\Attendee;
use App\Models\DiscountCode;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\EventDisplayLink;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Services\EmailTemplateMergeService;
use App\Services\EventEmailTemplateProvisioner;
use App\Support\EventVenueMapTicketPreview;
use App\Support\OrganizerPermissionBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class EventRegistrationController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function tickets(Event $event): View
    {
        $this->authorizeEventBrowseTicketCatalog($event);

        $tickets = TicketType::query()
            ->forEvent((string) $event->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $venuePreview = EventVenueMapTicketPreview::organizerTicketSurfaces($event);

        return view('organizer.events.registration.tickets', array_merge(
            compact('event', 'tickets'),
            $venuePreview,
        ));
    }

    public function discountCodes(Event $event, Request $request): View|RedirectResponse
    {
        $this->authorizeEventBrowseRegistrationPromoHub($event);

        $tab = $request->query('tab', 'discount');
        if (! in_array($tab, ['discount', 'access', 'display'], true)) {
            $tab = 'discount';
        }

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $permBag = new OrganizerPermissionBag(
            $event,
            $user,
            (string) $event->organizer_id === (string) $user->id,
        );

        $tabAccess = [
            'discount' => $permBag->allowsAny([
                OrganizerPermission::DISCOUNT_CODES_VIEW,
                OrganizerPermission::DISCOUNT_CODES_MANAGE,
            ]),
            'access' => $permBag->allowsAny([
                OrganizerPermission::ACCESS_CODES_VIEW,
                OrganizerPermission::ACCESS_CODES_MANAGE,
            ]),
            'display' => $permBag->allowsAny([
                OrganizerPermission::DISPLAY_LINKS_VIEW,
                OrganizerPermission::DISPLAY_LINKS_MANAGE,
            ]),
        ];

        $allowedTabs = array_keys(array_filter($tabAccess));

        if ($allowedTabs === []) {
            abort(403);
        }

        if (! ($tabAccess[$tab] ?? false)) {
            return redirect()->route('organizer.events.registration.discountCodes', [
                'event' => $event->id,
                'tab' => $allowedTabs[0],
            ]);
        }

        $discountCodes = DiscountCode::query()
            ->where('event_id', $event->id)
            ->orderByDesc('created_at')
            ->get();

        $accessCodes = AccessCode::query()
            ->where('event_id', $event->id)
            ->orderByDesc('created_at')
            ->get();

        $unlockTypeIds = $accessCodes
            ->flatMap(fn ($ac) => (array) ($ac->unlocks_ticket_type_ids ?? []))
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->values()
            ->all();

        $unlockTypeNameMap = TicketType::query()
            ->forEvent((string) $event->id)
            ->whereIn('id', $unlockTypeIds)
            ->pluck('name', 'id')
            ->all();

        $displayLinks = EventDisplayLink::query()
            ->where('event_id', $event->id)
            ->orderByDesc('created_at')
            ->get();

        return view('organizer.events.registration.discount-codes', compact(
            'event',
            'tab',
            'tabAccess',
            'discountCodes',
            'accessCodes',
            'unlockTypeNameMap',
            'displayLinks',
        ));
    }

    public function confirmation(Event $event): View
    {
        $this->authorizeEventBrowseEmailTemplates($event);

        app(EventEmailTemplateProvisioner::class)->ensureProvisioned($event);

        $templates = EmailTemplate::query()
            ->where('event_id', $event->id)
            ->whereIn('type', EmailTemplate::TYPES)
            ->get()
            ->keyBy('type');

        return view('organizer.events.registration.confirmation', compact('event', 'templates'));
    }

    public function updateEmailTemplate(UpdateEventEmailTemplateRequest $request, Event $event, string $type): RedirectResponse
    {
        $this->authorizeEventManageEmailTemplates($event);

        if (! in_array($type, EmailTemplate::TYPES, true)) {
            abort(404);
        }

        app(EventEmailTemplateProvisioner::class)->ensureProvisioned($event);

        $template = EmailTemplate::query()
            ->where('event_id', $event->id)
            ->where('type', $type)
            ->firstOrFail();

        $template->update($request->normalized());

        return redirect()
            ->route('organizer.events.registration.confirmation', $event)
            ->with('toast_success', 'Email template saved.');
    }

    public function sendTestEmail(Request $request, Event $event, string $type, EmailTemplateMergeService $merge): RedirectResponse
    {
        $this->authorizeEventManageEmailTemplates($event);

        if (! in_array($type, EmailTemplate::TYPES, true)) {
            abort(404);
        }

        $user = $request->user();
        $to = trim((string) ($user?->email ?? ''));
        if ($to === '') {
            return redirect()
                ->route('organizer.events.registration.confirmation', $event)
                ->with('toast_error', 'Your account has no email address to send a test to.');
        }

        app(EventEmailTemplateProvisioner::class)->ensureProvisioned($event);

        $template = EmailTemplate::query()
            ->where('event_id', $event->id)
            ->where('type', $type)
            ->firstOrFail();

        if (! $template->isUsable()) {
            return redirect()
                ->route('organizer.events.registration.confirmation', $event)
                ->with('toast_error', 'Turn the template on and add message content, then save, before sending a test.');
        }

        $order = Order::query()
            ->where('event_id', $event->id)
            ->whereHas('buyer', static function ($q): void {
                $q->whereRaw("TRIM(COALESCE(email, '')) <> ''");
            })
            ->with(['buyer', 'event', 'lines.ticketType'])
            ->latest('created_at')
            ->first();

        if (! $order) {
            return redirect()
                ->route('organizer.events.registration.confirmation', $event)
                ->with('toast_error', 'Create at least one order with a buyer email on this event so placeholders can be filled for a test.');
        }

        try {
            if ($type === EmailTemplate::TYPE_ATTENDEE_TICKET) {
                /** @var Attendee|null $attendee */
                $attendee = Attendee::query()
                    ->where('order_id', $order->id)
                    ->whereRaw("TRIM(COALESCE(email, '')) <> ''")
                    ->orderBy('created_at')
                    ->first();

                if (! $attendee instanceof Attendee) {
                    return redirect()
                        ->route('organizer.events.registration.confirmation', $event)
                        ->with('toast_error', 'This order has no attendee with an email; add one to test the attendee ticket template.');
                }

                $subject = $merge->mergeSubject($template->subject, $order, $attendee).' [TEST]';
                $html = $merge->renderWrappedHtml($template->body_html, $order, $attendee, 'Test email');
                Mail::to($to)->send(new TemplatedTransactionalMail($subject, $html));
            } else {
                $subject = $merge->mergeSubject($template->subject, $order).' [TEST]';
                $html = $merge->renderWrappedHtml($template->body_html, $order, null, 'Test email');
                Mail::to($to)->send(new TemplatedTransactionalMail($subject, $html));
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('organizer.events.registration.confirmation', $event)
                ->with('toast_error', 'Could not send the test email right now.');
        }

        return redirect()
            ->route('organizer.events.registration.confirmation', $event)
            ->with('toast_success', "Test email sent to {$to}.");
    }
}
