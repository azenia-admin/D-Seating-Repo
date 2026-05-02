<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\PublicEventDisplayLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicEventAttendController extends Controller
{
    public function __construct(
        private readonly PublicEventDisplayLinkService $displayLinks,
    ) {}

    public static function sessionKey(string $eventId): string
    {
        return 'buyer_attendee_type:'.$eventId;
    }

    public function show(Request $request, string $slug): View|Response
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        if ($event->status !== 'published') {
            abort(404);
        }
        if ($event->is_private) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked()) {
            return response()
                ->view('public.pre-event-locked', ['event' => $event], 403);
        }
        if (($event->event_format ?? null) !== 'hybrid') {
            abort(404);
        }

        $ctx = $this->displayLinks->checkoutContext($request, $event);
        $tok = $ctx['token'];

        return view('public.attend-select', [
            'event' => $event,
            'publicEventShowUrl' => $this->displayLinks->appendDlQuery(
                route('public.event.show', ['slug' => $event->slug]),
                $tok,
            ) ?? route('public.event.show', ['slug' => $event->slug]),
            'attendPickInPersonUrl' => $this->displayLinks->appendDlQuery(
                route('public.event.attend.pick', ['slug' => $event->slug, 'choice' => 'in-person']),
                $tok,
            ) ?? route('public.event.attend.pick', ['slug' => $event->slug, 'choice' => 'in-person']),
            'attendPickVirtualUrl' => $this->displayLinks->appendDlQuery(
                route('public.event.attend.pick', ['slug' => $event->slug, 'choice' => 'virtual']),
                $tok,
            ) ?? route('public.event.attend.pick', ['slug' => $event->slug, 'choice' => 'virtual']),
        ]);
    }

    public function pick(Request $request, string $slug, string $choice): RedirectResponse
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        if ($event->status !== 'published') {
            abort(404);
        }
        if ($event->is_private) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked()) {
            abort(403);
        }
        if (($event->event_format ?? null) !== 'hybrid') {
            abort(404);
        }

        $normalized = match ($choice) {
            'in-person' => 'in_person',
            'virtual' => 'virtual',
            default => null,
        };
        if ($normalized === null) {
            abort(404);
        }

        $request->session()->put(self::sessionKey($event->id), $normalized);

        $tok = $this->displayLinks->checkoutContext($request, $event)['token'];

        if ($normalized === 'in_person') {
            $url = $this->displayLinks->appendDlQuery(
                route('public.event.seat-map', [
                    'slug' => $slug,
                    'attendee_type' => 'in_person',
                ]),
                $tok,
            ) ?? route('public.event.seat-map', [
                'slug' => $slug,
                'attendee_type' => 'in_person',
            ]);

            return redirect()->to($url);
        }

        $vUrl = $this->displayLinks->appendDlQuery(
            route('public.event.virtual-tickets', ['slug' => $slug]),
            $tok,
        ) ?? route('public.event.virtual-tickets', ['slug' => $slug]);

        return redirect()->to($vUrl);
    }
}
