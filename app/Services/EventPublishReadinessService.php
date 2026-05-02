<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventCarousel;
use App\Models\TicketType;
use App\Models\VenueLayout;
use App\Models\VenueSeat;

class EventPublishReadinessService
{
    public function __construct(
        private readonly StripeCheckoutService $stripeCheckout,
    ) {}

    /**
     * Publish readiness for the event's format (in_person, hybrid, virtual).
     *
     * @return array{
     *     is_ready: bool,
     *     blocking_reasons: list<string>,
     *     completed_checks: list<array{key: string, label: string, ok: bool, href: ?string}>
     * }
     */
    public function evaluate(Event $event): array
    {
        $format = (string) ($event->event_format ?? 'in_person');
        if ($format === '') {
            $format = 'in_person';
        }

        return match ($format) {
            'virtual' => $this->evaluateVirtual($event),
            default => $this->evaluateInPersonOrHybrid($event),
        };
    }

    /**
     * @return array{is_ready: bool, blocking_reasons: list<string>, completed_checks: list<array{key: string, label: string, ok: bool, href: ?string}>}
     */
    private function evaluateInPersonOrHybrid(Event $event): array
    {
        $blocking = [];
        $checks = [];

        $this->appendPaymentProviderChecks($event, $blocking, $checks);
        $this->appendLandingPageChecks($event, $blocking, $checks);

        $layout = VenueLayout::query()->where('event_id', $event->id)->first();
        $hasLayout = $layout !== null;
        $checks[] = [
            'key' => 'venue_layout',
            'label' => 'Venue layout record exists',
            'ok' => $hasLayout,
            'href' => $hasLayout ? null : route('events.seat-design', $event),
        ];

        $builderLocked = $hasLayout && $layout->isLocked();
        $checks[] = [
            'key' => 'seat_builder_published',
            'label' => 'Seat map designer is published',
            'ok' => $builderLocked,
            'href' => route('events.seat-design', $event),
        ];

        return [
            'is_ready' => $blocking === [],
            'blocking_reasons' => $blocking,
            'completed_checks' => $checks,
        ];
    }

    /**
     * @return array{is_ready: bool, blocking_reasons: list<string>, completed_checks: list<array{key: string, label: string, ok: bool, href: ?string}>}
     */
    private function evaluateVirtual(Event $event): array
    {
        $blocking = [];
        $checks = [];

        $this->appendPaymentProviderChecks($event, $blocking, $checks);
        $this->appendLandingPageChecks($event, $blocking, $checks);

        $activeTypes = TicketType::query()
            ->forEvent((string) $event->id)
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $hasActive = $activeTypes->isNotEmpty();
        if (! $hasActive) {
            $blocking[] = 'No ticket types have been created for this event';
        }
        $checks[] = [
            'key' => 'ticket_types_exist',
            'label' => 'At least one active ticket type created',
            'ok' => $hasActive,
            'href' => url('/organizer/events/'.$event->id.'/registration/tickets'),
        ];

        return [
            'is_ready' => $blocking === [],
            'blocking_reasons' => $blocking,
            'completed_checks' => $checks,
        ];
    }

    /**
     * Online card checkout must be possible: Stripe Connect on the event plus platform Stripe keys,
     * and/or Square on the event (OAuth + location) plus platform Square app id — same rules as public checkout.
     *
     * @param  list<string>  $blocking
     * @param  list<array{key: string, label: string, ok: bool, href: ?string}>  $checks
     */
    private function appendPaymentProviderChecks(Event $event, array &$blocking, array &$checks): void
    {
        $event->loadMissing('setting');
        $setting = $event->setting;

        $stripeOk = $setting !== null
            && $setting->stripeConnected()
            && $this->stripeCheckout->publishableKeyConfigured()
            && $this->stripeCheckout->secretConfigured();

        $squareAppId = trim((string) config('services.square.app_id'));
        $squareOk = $setting !== null && $setting->squareCheckoutReady() && $squareAppId !== '';

        $ok = $stripeOk || $squareOk;

        if (! $ok) {
            $blocking[] = 'Configure at least one card provider before publishing: Event settings → Payment (Stripe Connect plus platform Stripe keys, and/or Square seller with a location plus platform Square app id).';
        }
        $checks[] = [
            'key' => 'payment_provider_connected',
            'label' => 'At least one card checkout (Stripe or Square) is ready for this event',
            'ok' => $ok,
            'href' => route('organizer.events.settings.payment', ['event' => $event->id]),
        ];
    }

    /**
     * Event Design (landing hero): cover image or carousel slides — required before publishing.
     *
     * @param  list<string>  $blocking
     * @param  list<array{key: string, label: string, ok: bool, href: ?string}>  $checks
     */
    private function appendLandingPageChecks(Event $event, array &$blocking, array &$checks): void
    {
        $ok = $this->hasConfiguredLandingHero($event);
        if (! $ok) {
            $blocking[] = 'Add a cover image or carousel images on the Event Design page before publishing.';
        }
        $checks[] = [
            'key' => 'landing_page_hero',
            'label' => 'Event landing page has a cover or carousel images',
            'ok' => $ok,
            'href' => route('organizer.events.design', ['event' => $event->id]),
        ];
    }

    private function hasConfiguredLandingHero(Event $event): bool
    {
        $type = strtolower(trim((string) ($event->design_type ?? '')));
        if ($type === '') {
            $type = 'cover';
        }

        if ($type === 'carousel') {
            return EventCarousel::query()->where('event_id', $event->id)->exists();
        }

        $cover = is_string($event->cover_image) ? trim($event->cover_image) : '';
        $banner = is_string($event->banner_image) ? trim($event->banner_image) : '';

        return $cover !== '' || $banner !== '';
    }
}
