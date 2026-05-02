<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventSeatPlannerController;
use App\Http\Controllers\EventTeamInvitationController;
use App\Http\Controllers\EventWizardController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\Organizer\AccessCodeController as OrganizerAccessCodeController;
use App\Http\Controllers\Organizer\AnalyticsController as OrganizerAnalyticsController;
use App\Http\Controllers\Organizer\DashboardController as OrganizerDashboardController;
use App\Http\Controllers\Organizer\DiscountCodeController as OrganizerDiscountCodeController;
use App\Http\Controllers\Organizer\DisplayLinkController as OrganizerDisplayLinkController;
use App\Http\Controllers\Organizer\EventAttendeeController;
use App\Http\Controllers\Organizer\EventManagementController;
use App\Http\Controllers\Organizer\EventRegistrationController;
use App\Http\Controllers\Organizer\EventRoleController;
use App\Http\Controllers\Organizer\EventSettingsController;
use App\Http\Controllers\Organizer\EventTeamMemberController;
use App\Http\Controllers\Organizer\OrderController as OrganizerOrderController;
use App\Http\Controllers\Organizer\PaymentConnectController;
use App\Http\Controllers\Organizer\SessionController as OrganizerSessionController;
use App\Http\Controllers\Organizer\SpeakerController as OrganizerSpeakerController;
use App\Http\Controllers\Organizer\TicketTypeController as OrganizerTicketTypeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicAccessCodeController;
use App\Http\Controllers\PublicEventAttendController;
use App\Http\Controllers\PublicSeatMapController;
use App\Http\Controllers\PublicVirtualTicketsController;
use App\Http\Controllers\SquareController;
use App\Services\EventService;
use Illuminate\Support\Facades\Route;

Route::get('/', function (EventService $eventService) {
    return view('welcome', [
        'browseEvents' => $eventService->publicHomepageBrowseEvents(8),
    ]);
});
Route::get('/home', function (EventService $eventService) {
    return view('welcome', [
        'browseEvents' => $eventService->publicHomepageBrowseEvents(8),
    ]);
})->name('home'); 

Route::view('/about', 'public.about')->name('public.about');
Route::view('/contact-us', 'public.contact-us')->name('public.contact-us');
Route::view('/privacy-policy', 'public.privacy-policy')->name('public.privacy-policy');
Route::view('/terms-of-service', 'public.terms-of-service')->name('public.terms-of-service');

Route::get('/seat-planner', function () {
    return view('seat-planner.index');
})->name('seat-planner.index');

// Public event pages
Route::get('/events', [EventController::class, 'publicBrowse'])->name('public.events.index');
Route::get('/events/{slug}', [EventController::class, 'publicShow'])->name('public.event.show');
Route::get('/event/{slug}', [EventController::class, 'publicShow'])->name('public.event.show.v2');
Route::get('/events/{slug}/attend', [PublicEventAttendController::class, 'show'])->name('public.event.attend');
Route::get('/events/{slug}/attend/{choice}', [PublicEventAttendController::class, 'pick'])
    ->where('choice', 'in-person|virtual')
    ->name('public.event.attend.pick');
Route::get('/events/{slug}/virtual-tickets', [PublicVirtualTicketsController::class, 'show'])->name('public.event.virtual-tickets');
Route::post('/events/{slug}/access-code', [PublicAccessCodeController::class, 'apply'])
    ->middleware('throttle:30,1')
    ->name('public.event.access-code.apply');
Route::post('/events/{slug}/access-code/clear', [PublicAccessCodeController::class, 'clear'])
    ->middleware('throttle:30,1')
    ->name('public.event.access-code.clear');
Route::get('/events/{slug}/seats', [PublicSeatMapController::class, 'show'])->name('public.event.seat-map');
Route::get('/events/{slug}/seats/data', [PublicSeatMapController::class, 'data'])->name('public.event.seat-map.data');
Route::get('/preview/{slug}', [EventController::class, 'preview'])->name('public.event.preview');
Route::get('/event/{slug}/preview', [EventController::class, 'preview'])->name('public.event.preview.v2');

// Optional subdomain entry point (PRD). Keep path-based routes intact.
// Configure EVENT_PUBLIC_BASE_DOMAIN in .env, e.g. "azeniaseating.com".
$publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
if (is_string($publicBaseDomain) && trim($publicBaseDomain) !== '') {
    Route::domain('{slug}.'.trim($publicBaseDomain))->group(function (): void {
        Route::get('/', [EventController::class, 'publicShow'])->name('public.event.show.subdomain');
        Route::get('/attend', [PublicEventAttendController::class, 'show'])->name('public.event.attend.subdomain');
        Route::get('/attend/{choice}', [PublicEventAttendController::class, 'pick'])
            ->where('choice', 'in-person|virtual')
            ->name('public.event.attend.pick.subdomain');
        Route::get('/virtual-tickets', [PublicVirtualTicketsController::class, 'show'])->name('public.event.virtual-tickets.subdomain');
        Route::get('/seats', [PublicSeatMapController::class, 'show'])->name('public.event.seat-map.subdomain');
        Route::get('/seats/data', [PublicSeatMapController::class, 'data'])->name('public.event.seat-map.data.subdomain');
        Route::get('/preview', [EventController::class, 'preview'])->name('public.event.preview.subdomain');
        Route::post('/access-code', [PublicAccessCodeController::class, 'apply'])
            ->middleware('throttle:30,1')
            ->name('public.event.access-code.apply.subdomain');
        Route::post('/access-code/clear', [PublicAccessCodeController::class, 'clear'])
            ->middleware('throttle:30,1')
            ->name('public.event.access-code.clear.subdomain');
        Route::post('/seats/hold', [CheckoutController::class, 'hold'])->name('checkout.hold.subdomain');
    });
}

// Checkout flow (no auth required). Order UUID acts as an opaque capability token (magic link).
Route::post('/events/{slug}/seats/hold', [CheckoutController::class, 'hold'])->name('checkout.hold');
Route::get('/checkout/{order}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/{order}/attendees', [CheckoutController::class, 'storeAttendees'])->name('checkout.attendees.store');
Route::post('/checkout/{order}/discount', [CheckoutController::class, 'applyDiscount'])->name('checkout.discount.apply');
Route::post('/checkout/{order}/complete', [CheckoutController::class, 'complete'])->name('checkout.complete');
Route::get('/checkout/{order}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');
Route::post('/checkout/{order}/pay', [CheckoutController::class, 'payComplete'])->name('checkout.pay.complete');
Route::get('/checkout/{order}/email-qr', [CheckoutController::class, 'emailQr'])
    ->middleware('signed')
    ->name('checkout.email-qr');
Route::get('/checkout/{order}/confirmation', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

Route::get('/event-team-invitations/{eventTeamMember}', [EventTeamInvitationController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('event-team-invitation.show');

Route::post('/event-team-invitations/{eventTeamMember}/setup-account', [EventTeamInvitationController::class, 'setupAccount'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('event-team-invitation.setup-account');

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/impersonate/leave', [ImpersonationController::class, 'leave'])->name('impersonate.leave');

    Route::post('/event-team-invitations/{eventTeamMember}/accept', [EventTeamInvitationController::class, 'accept'])
        ->middleware('throttle:20,1')
        ->name('event-team-invitation.accept');

    Route::post('/square/save-token', [SquareController::class, 'saveTestToken'])->name('square.save-token');
    Route::get('/square/location', [SquareController::class, 'fetchLocation'])->name('square.location');
    Route::post('/square/pay', [SquareController::class, 'createPayment'])
        ->middleware('throttle:30,1')
        ->name('square.pay');
    Route::get('/square/checkout-link', [SquareController::class, 'createCheckoutLink'])->name('square.checkout-link');
});

// Organizer + event tools require a verified email (nested `verified` inside `auth` was not merged correctly).
Route::middleware(['auth', 'verified'])->group(function (): void {
    // Organizer module
    Route::prefix('organizer')->name('organizer.')->group(function (): void {
        Route::get('/', function () {
            return redirect()->route('organizer.dashboard');
        })->name('home');
        Route::get('/dashboard', [OrganizerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/square/connect', [SquareController::class, 'connect'])
            ->name('square.vendor.connect');
        Route::get('/analytics', [OrganizerAnalyticsController::class, 'index'])->name('analytics');
        Route::get('/orders', [OrganizerOrderController::class, 'allOrders'])->name('orders.index');
        Route::get('/events', [EventManagementController::class, 'index'])->name('events.index');
        Route::get('/events/create', [EventManagementController::class, 'create'])->name('events.create');
        Route::get('/events/details', [EventManagementController::class, 'detailsShortcut'])->name('events.details');
        Route::get('/events/{event}/edit', [EventManagementController::class, 'edit'])->name('events.edit');
        Route::get('/events/{event}/design', [EventManagementController::class, 'design'])->name('events.design');
        Route::get('/events/{event}/website', [EventManagementController::class, 'website'])->name('events.website');
        Route::post('/events/{event}/website/sections', [EventManagementController::class, 'saveWebsiteSections'])
            ->name('events.website.sections.save');
        Route::post('/events/{event}/website/register', [EventManagementController::class, 'websiteRegister'])
            ->name('events.website.register');
        Route::post('/events/{event}/website/contact', [EventManagementController::class, 'websiteContact'])
            ->name('events.website.contact');
        Route::post('/events/{event}/upload-banner', [EventManagementController::class, 'uploadBanner'])->name('events.uploadBanner');
        Route::post('/events/{event}/upload-gallery', [EventManagementController::class, 'uploadGallery'])->name('events.uploadGallery');
        Route::delete('/events/{event}/gallery/{gallery}', [EventManagementController::class, 'deleteGallery'])->name('events.gallery.delete');
        Route::post('/events/{event}/gallery/{gallery}/meta', [EventManagementController::class, 'saveGalleryMeta'])->name('events.gallery.meta');
        Route::post('/events/{event}/upload-carousel', [EventManagementController::class, 'uploadCarousel'])->name('events.uploadCarousel');
        Route::post('/events/{event}/save-cover', [EventManagementController::class, 'saveCover'])->name('events.saveCover');
        Route::post('/events/{event}/save-carousel', [EventManagementController::class, 'saveCarousel'])->name('events.saveCarousel');
        Route::post('/events/{event}/carousel/{carousel}/meta', [EventManagementController::class, 'saveCarouselMeta'])->name('events.carousel.meta');
        Route::post('/events/{event}/save-design', [EventManagementController::class, 'saveDesign'])->name('events.saveDesign');
        Route::post('/events/{event}/save-visible-tabs', [EventManagementController::class, 'saveVisibleTabs'])
            ->name('events.saveVisibleTabs');
        Route::post('/events/{event}/save-description', [EventManagementController::class, 'saveDescription'])->name('events.saveDescription');
        Route::post('/events/{event}/save-tagline', [EventManagementController::class, 'saveTagline'])->name('events.saveTagline');
        Route::post('/events/{event}/save-thumbnail', [EventManagementController::class, 'saveThumbnail'])->name('events.saveThumbnail');
        Route::post('/events/{event}/save-social-link', [EventManagementController::class, 'saveSocialLink'])->name('events.saveSocialLink');
        Route::put('/events/{event}', [EventManagementController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [EventManagementController::class, 'destroy'])->name('events.destroy');

        Route::post('/events/{event}/team-members', [EventTeamMemberController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('events.team-members.store');
        Route::get('/events/{event}/team-members/create', [EventTeamMemberController::class, 'create'])
            ->name('events.team-members.create');
        Route::get('/events/{event}/team-members/{eventTeamMember}/edit', [EventTeamMemberController::class, 'edit'])
            ->name('events.team-members.edit');
        Route::put('/events/{event}/team-members/{eventTeamMember}', [EventTeamMemberController::class, 'update'])
            ->name('events.team-members.update');
        Route::delete('/events/{event}/team-members/{eventTeamMember}', [EventTeamMemberController::class, 'revoke'])
            ->name('events.team-members.revoke');
        Route::post('/events/{event}/team-members/{eventTeamMember}/resend', [EventTeamMemberController::class, 'resend'])
            ->middleware('throttle:30,1')
            ->name('events.team-members.resend');

        // Registration sub-tabs (UI-only pages)
        Route::prefix('/events/{event}/registration')->name('events.registration.')->middleware('event.module:registration')->group(function (): void {
            Route::get('/tickets', [EventRegistrationController::class, 'tickets'])->name('tickets');
            Route::get('/discount-codes', [EventRegistrationController::class, 'discountCodes'])->name('discountCodes');
            Route::get('/confirmation', [EventRegistrationController::class, 'confirmation'])->name('confirmation');
            Route::patch('/email-templates/{type}', [EventRegistrationController::class, 'updateEmailTemplate'])
                ->where('type', 'order_confirmation|payment_reminder|payment_received')
                ->name('email-templates.update');
            Route::post('/email-templates/{type}/test-send', [EventRegistrationController::class, 'sendTestEmail'])
                ->middleware('throttle:10,1')
                ->where('type', 'order_confirmation|payment_reminder|payment_received')
                ->name('email-templates.test-send');
        });

        // Attendees sub-tabs (UI-only pages)
        Route::prefix('/events/{event}/attendees')->name('events.attendees.')->middleware('event.module:registration')->group(function (): void {
            Route::get('/orders', [EventAttendeeController::class, 'orders'])->name('orders');
            Route::get('/available-seats', [EventAttendeeController::class, 'availableSeats'])->name('available-seats');
            Route::post('/orders/{order}/resend', [EventAttendeeController::class, 'resendOrderConfirmation'])->name('orders.resend');
            Route::post('/orders/{order}/payment/send-link', [EventAttendeeController::class, 'sendPaymentLink'])->name('orders.payment.send-link');
            Route::post('/orders/{order}/hold/extend', [EventAttendeeController::class, 'extendOfflineHold'])->name('orders.hold.extend');
            Route::post('/orders/{order}/cancel', [EventAttendeeController::class, 'cancelOrder'])->name('orders.cancel');
            Route::post('/orders/{order}/refund', [EventAttendeeController::class, 'refundOrder'])->name('orders.refund');
            Route::post('/orders/{order}/buyer', [EventAttendeeController::class, 'updateBuyer'])->name('orders.buyer.update');
            Route::post('/orders/{order}/attendees', [EventAttendeeController::class, 'updateAttendees'])->name('orders.attendees.update');
            Route::post('/orders/{order}/change-ticket', [EventAttendeeController::class, 'changeTicket'])->name('orders.ticket.change');
            Route::post('/orders/{order}/reassign-seat', [EventAttendeeController::class, 'reassignSeat'])->name('orders.seat.reassign');
            Route::post('/orders/{order}/apply-payment', [EventAttendeeController::class, 'applyPaymentAdjustment'])->name('orders.payment.adjust');
            Route::get('/add', [EventAttendeeController::class, 'add'])->name('add');
            Route::post('/add', [EventAttendeeController::class, 'storeManual'])->name('add.store');
            Route::patch('/{attendee}/virtual-link', [EventAttendeeController::class, 'updateVirtualLink'])
                ->name('virtual-link.update');
            Route::get('/seat-picker', [EventAttendeeController::class, 'seatPicker'])->name('seat-picker');
            Route::get('/seat-picker-data', [EventAttendeeController::class, 'seatPickerData'])
                ->middleware('throttle:120,1')
                ->name('seat-picker.data');
            Route::get('/checkin', [EventAttendeeController::class, 'checkin'])->name('checkin');
            Route::get('/checkin/scanner', [EventAttendeeController::class, 'checkinScanner'])->name('checkin.scanner');
            Route::post('/checkin/{attendee}', [EventAttendeeController::class, 'checkinOne'])->name('checkin.one');
            Route::post('/checkin', [EventAttendeeController::class, 'checkinByQr'])->name('checkin.qr');
            Route::get('/management', [EventAttendeeController::class, 'management'])->name('management');
        });

        // Roles & Permissions
        Route::prefix('/events/{event}/roles')->name('events.roles.')->group(function (): void {
            Route::get('/', [EventRoleController::class, 'index'])->name('index');
            Route::get('/create', [EventRoleController::class, 'create'])->name('create');
            Route::post('/', [EventRoleController::class, 'store'])->name('store');
            Route::get('/{role}/edit', [EventRoleController::class, 'edit'])->name('edit')
                ->whereUuid('role');
            Route::put('/{role}', [EventRoleController::class, 'update'])->name('update')
                ->whereUuid('role');
            Route::delete('/{role}', [EventRoleController::class, 'destroy'])->name('destroy')
                ->whereUuid('role');
        });

        // Settings sub-tabs (UI-only pages)
        Route::prefix('/events/{event}/settings')->name('events.settings.')->group(function (): void {
            Route::get('/team', [EventSettingsController::class, 'team'])->name('team');
            Route::get('/payment', [EventSettingsController::class, 'payment'])->name('payment');
            Route::get('/payment/taxes', [EventSettingsController::class, 'paymentTaxes'])->name('payment.taxes');
            Route::post('/payment/taxes', [EventSettingsController::class, 'updatePaymentTaxes'])
                ->middleware('throttle:60,1')
                ->name('payment.taxes.update');
            Route::post('/payment', [EventSettingsController::class, 'updatePayment'])
                ->middleware('throttle:60,1')
                ->name('payment.update');
            // Payment provider connect / status
            Route::get('/payment/status', [PaymentConnectController::class, 'status'])
                ->name('payment.connect.status');
            Route::get('/payment/stripe/connect', [PaymentConnectController::class, 'stripeConnect'])
                ->name('payment.stripe.connect');
            Route::delete('/payment/stripe/disconnect', [PaymentConnectController::class, 'stripeDisconnect'])
                ->name('payment.stripe.disconnect');
            Route::get('/payment/square/connect', [PaymentConnectController::class, 'squareConnect'])
                ->name('payment.square.connect');
            Route::post('/payment/square/sandbox-sync', [PaymentConnectController::class, 'syncSquareSandboxToEvent'])
                ->middleware('throttle:30,1')
                ->name('payment.square.sandbox-sync');
            Route::delete('/payment/square/disconnect', [PaymentConnectController::class, 'squareDisconnect'])
                ->name('payment.square.disconnect');
        });

        // OAuth callbacks — event_id comes from session, not URL (external redirect-back)
        Route::get('/stripe/callback', [PaymentConnectController::class, 'stripeCallback'])
            ->name('payment.stripe.callback');
        Route::get('/square/callback', [PaymentConnectController::class, 'squareCallback'])
            ->name('payment.square.callback');

        // Orders & attendees
        Route::get('/events/{event}/orders', [OrganizerOrderController::class, 'index'])->name('events.orders.index');
        Route::post('/events/{event}/orders/{order}/mark-paid', [OrganizerOrderController::class, 'markPaid'])->name('events.orders.mark-paid');
        Route::get('/events/{event}/orders/export.csv', [OrganizerOrderController::class, 'exportCsv'])->name('events.orders.export');

        // Discount codes
        Route::resource('/events/{event}/discount-codes', OrganizerDiscountCodeController::class)
            ->except('show')
            ->names([
                'index' => 'events.discount-codes.index',
                'create' => 'events.discount-codes.create',
                'store' => 'events.discount-codes.store',
                'edit' => 'events.discount-codes.edit',
                'update' => 'events.discount-codes.update',
                'destroy' => 'events.discount-codes.destroy',
            ]);

        Route::resource('/events/{event}/access-codes', OrganizerAccessCodeController::class)
            ->except(['index', 'show'])
            ->names([
                'create' => 'events.access-codes.create',
                'store' => 'events.access-codes.store',
                'edit' => 'events.access-codes.edit',
                'update' => 'events.access-codes.update',
                'destroy' => 'events.access-codes.destroy',
            ]);

        Route::post('/events/{event}/display-links/{display_link}/email', [OrganizerDisplayLinkController::class, 'sendEmail'])
            ->middleware('throttle:20,1')
            ->name('events.display-links.email');
        Route::resource('/events/{event}/display-links', OrganizerDisplayLinkController::class)
            ->except(['index', 'show'])
            ->names([
                'create' => 'events.display-links.create',
                'store' => 'events.display-links.store',
                'edit' => 'events.display-links.edit',
                'update' => 'events.display-links.update',
                'destroy' => 'events.display-links.destroy',
            ]);

    });
    // Event creation wizard
    Route::prefix('events/wizard')->name('events.wizard.')->group(function (): void {
        Route::get('/step-1', [EventWizardController::class, 'step1'])->name('step1');
        Route::post('/step-1', [EventWizardController::class, 'storeStep1'])->name('step1.store');
        Route::get('/step-2', [EventWizardController::class, 'step2'])->name('step2');
        Route::post('/step-2', [EventWizardController::class, 'storeStep2'])->name('step2.store');
        Route::get('/step-3', [EventWizardController::class, 'step3'])->name('step3');
        Route::post('/step-3', [EventWizardController::class, 'storeStep3'])->name('step3.store');
    });

    // Event modules
    Route::prefix('event')->group(function (): void {
        Route::get('/', fn () => redirect()->route('organizer.events.index'))->name('events.index');
        Route::get('{event}/dashboard', [EventController::class, 'dashboard'])->name('events.dashboard');
        Route::get('{event}/details', [EventController::class, 'details'])->name('events.details');
        Route::post('{event}/details', [EventController::class, 'updateDetails'])->name('events.details.update');
        Route::post('{event}/design', [EventController::class, 'updateDesign'])->name('events.design.update');
        Route::get('{event}/seat-design', [EventSeatPlannerController::class, 'edit'])->name('events.seat-design');
        Route::put('{event}/seat-design', [EventSeatPlannerController::class, 'update'])->name('events.seat-design.update');
        Route::post('{event}/seat-design/unlock-editing', [EventSeatPlannerController::class, 'unlockEditing'])
            ->name('events.seat-design.unlock-editing');
        Route::post('{event}/seat-design/publish', [EventSeatPlannerController::class, 'publish'])
            ->name('events.seat-design.publish');
        Route::get('{event}/seat-blocking', [EventSeatPlannerController::class, 'blocking'])->name('events.seat-blocking');
        Route::get('{event}/seat-blocking/data', [EventSeatPlannerController::class, 'blockingData'])->name('events.seat-blocking.data');
        Route::post('{event}/seat-blocking/toggle', [EventSeatPlannerController::class, 'toggleBlockedSeat'])->name('events.seat-blocking.toggle');
        Route::post('{event}/publish', [EventController::class, 'publish'])->name('events.publish');

        // Ticket Types
        Route::resource('{event}/ticket-types', OrganizerTicketTypeController::class)
            ->except('show')
            ->names([
                'index' => 'events.ticket-types.index',
                'create' => 'events.ticket-types.create',
                'store' => 'events.ticket-types.store',
                'edit' => 'events.ticket-types.edit',
                'update' => 'events.ticket-types.update',
                'destroy' => 'events.ticket-types.destroy',
            ]);

        // Speakers
        Route::resource('{event}/speakers', OrganizerSpeakerController::class)
            ->except('show')
            ->names([
                'index' => 'events.speakers.index',
                'create' => 'events.speakers.create',
                'store' => 'events.speakers.store',
                'edit' => 'events.speakers.edit',
                'update' => 'events.speakers.update',
                'destroy' => 'events.speakers.destroy',
            ]);

        // Sessions
        Route::resource('{event}/sessions', OrganizerSessionController::class)
            ->except('show')
            ->names([
                'index' => 'events.sessions.index',
                'create' => 'events.sessions.create',
                'store' => 'events.sessions.store',
                'edit' => 'events.sessions.edit',
                'update' => 'events.sessions.update',
                'destroy' => 'events.sessions.destroy',
            ]);
    });
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
