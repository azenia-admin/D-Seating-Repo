<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Event;

trait AuthorizesOrganizerEvent
{
    protected function authorizeEventView(Event $event): void
    {
        $this->authorize('view', $event);
    }

    protected function authorizeEventOwner(Event $event): void
    {
        $this->authorize('manageAsOwner', $event);
    }

    protected function authorizeEventConfigure(Event $event): void
    {
        $this->authorize('configure', $event);
    }

    protected function authorizeEventManageSettings(Event $event): void
    {
        $this->authorize('manageSettings', $event);
    }

    protected function authorizeEventBrowseSetup(Event $event): void
    {
        $this->authorize('browseEventSetup', $event);
    }

    protected function authorizeEventBrowseTicketCatalog(Event $event): void
    {
        $this->authorize('browseTicketCatalog', $event);
    }

    protected function authorizeEventBrowseSeatPlanner(Event $event): void
    {
        $this->authorize('browseSeatPlanner', $event);
    }

    protected function authorizeEventOperate(Event $event): void
    {
        $this->authorize('operate', $event);
    }

    protected function authorizeEventBrowseRegistrationPromoHub(Event $event): void
    {
        $this->authorize('browseRegistrationPromoHub', $event);
    }

    protected function authorizeEventBrowseEmailTemplates(Event $event): void
    {
        $this->authorize('browseEmailTemplates', $event);
    }

    protected function authorizeEventManageEmailTemplates(Event $event): void
    {
        $this->authorize('manageEmailTemplates', $event);
    }

    protected function authorizeEventDesign(Event $event): void
    {
        $this->authorize('designEvent', $event);
    }

    protected function authorizeEventWebsite(Event $event): void
    {
        $this->authorize('websiteEvent', $event);
    }

    protected function authorizeEventBrowseSpeakers(Event $event): void
    {
        $this->authorize('browseSpeakers', $event);
    }

    protected function authorizeEventManageSpeakers(Event $event): void
    {
        $this->authorize('manageSpeakers', $event);
    }

    protected function authorizeEventBrowseSessions(Event $event): void
    {
        $this->authorize('browseSessions', $event);
    }

    protected function authorizeEventManageSessions(Event $event): void
    {
        $this->authorize('manageSessions', $event);
    }

    protected function authorizeEventManageDiscountCodes(Event $event): void
    {
        $this->authorize('manageDiscountCodes', $event);
    }

    protected function authorizeEventManageAccessCodes(Event $event): void
    {
        $this->authorize('manageAccessCodes', $event);
    }

    protected function authorizeEventManageDisplayLinks(Event $event): void
    {
        $this->authorize('manageDisplayLinks', $event);
    }

    protected function authorizeEventViewOrders(Event $event): void
    {
        $this->authorize('viewOrders', $event);
    }

    protected function authorizeEventMarkOrderPaid(Event $event): void
    {
        $this->authorize('markOrderPaid', $event);
    }

    protected function authorizeEventRefundOrder(Event $event): void
    {
        $this->authorize('refundOrder', $event);
    }

    protected function authorizeEventRefundOrderWithCheckinOverride(Event $event): void
    {
        $this->authorize('refundOrderWithCheckInOverride', $event);
    }

    protected function authorizeEventCancelOrder(Event $event): void
    {
        $this->authorize('cancelOrder', $event);
    }

    protected function authorizeEventExportOrders(Event $event): void
    {
        $this->authorize('exportOrders', $event);
    }

    protected function authorizeEventResendOrderConfirmation(Event $event): void
    {
        $this->authorize('resendOrderConfirmation', $event);
    }

    protected function authorizeEventApplyOrderPaymentAdjustment(Event $event): void
    {
        $this->authorize('applyOrderPaymentAdjustment', $event);
    }

    protected function authorizeEventBrowseOrderAvailableSeats(Event $event): void
    {
        $this->authorize('browseOrderAvailableSeats', $event);
    }

    protected function authorizeEventAddManualAttendees(Event $event): void
    {
        $this->authorize('addManualAttendees', $event);
    }

    protected function authorizeEventBrowseAttendeeManagement(Event $event): void
    {
        $this->authorize('browseAttendeeManagement', $event);
    }

    protected function authorizeEventCheckInAttendees(Event $event): void
    {
        $this->authorize('checkInAttendees', $event);
    }

    protected function authorizeEventSendOrderPaymentLink(Event $event): void
    {
        $this->authorize('sendOrderPaymentLink', $event);
    }

    protected function authorizeEventExtendOfflineOrderHold(Event $event): void
    {
        $this->authorize('extendOfflineOrderHold', $event);
    }

    protected function authorizeEventChangeOrderTicket(Event $event): void
    {
        $this->authorize('changeOrderTicket', $event);
    }

    protected function authorizeEventReassignOrderSeat(Event $event): void
    {
        $this->authorize('reassignOrderSeat', $event);
    }

    protected function authorizeEventEditOrderAttendees(Event $event): void
    {
        $this->authorize('editOrderAttendees', $event);
    }

    protected function authorizeEventAccessAuctionModule(Event $event): void
    {
        $this->authorize('accessAuctionModule', $event);
    }

    protected function authorizeEventAccessFundModule(Event $event): void
    {
        $this->authorize('accessFundModule', $event);
    }

    protected function authorizeEventAccessDonationsModule(Event $event): void
    {
        $this->authorize('accessDonationsModule', $event);
    }

    protected function authorizeEventAccessMeetingsModule(Event $event): void
    {
        $this->authorize('accessMeetingsModule', $event);
    }

    protected function authorizeEventAccessEngageModule(Event $event): void
    {
        $this->authorize('accessEngageModule', $event);
    }
}
