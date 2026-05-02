<?php

namespace App\Services;

use App\Mail\AttendeeTicketIssued;
use App\Mail\OrderConfirmed;
use App\Mail\TemplatedTransactionalMail;
use App\Models\Attendee;
use App\Models\Buyer;
use App\Models\EmailTemplate;
use App\Models\NotificationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends buyer + attendee messages after checkout (or when an order becomes paid).
 * When an event email template is active and has content, that HTML is used instead of the built-in mailables.
 */
class CheckoutConfirmationMailService
{
    public function __construct(
        private readonly EventEmailTemplateProvisioner $provisioner,
        private readonly EmailTemplateMergeService $merge,
    ) {}

    public function sendCheckoutEmails(Order $order, ?Buyer $buyer = null): void
    {
        $order->loadMissing(['event', 'buyer', 'lines.ticketType', 'lines.seat']);

        if ($order->event) {
            $this->provisioner->ensureProvisioned($order->event);
        }

        if ($buyer === null) {
            $buyer = $order->buyer;
        }

        $buyerEmail = trim((string) ($buyer?->email ?? ''));
        if ($buyerEmail !== '') {
            $this->sendBuyerConfirmation($order, $buyerEmail);
        }

        try {
            $attendeesToNotify = Attendee::query()
                ->where('order_id', $order->id)
                ->whereNotNull('email')
                ->get();

            foreach ($attendeesToNotify as $attendee) {
                /** @var Attendee $attendee */
                $email = trim((string) ($attendee->email ?? ''));
                if ($email === '') {
                    continue;
                }

                try {
                    $this->sendAttendeeTicket($order, $attendee, $email);
                    $attendee->forceFill(['confirmation_sent_at' => now()])->save();
                } catch (Throwable $e) {
                    Log::error('Failed to send attendee ticket email.', [
                        'order_id' => $order->id,
                        'attendee_id' => $attendee->id,
                        'recipient' => $email,
                        'mailer' => config('mail.default'),
                        'message' => $e->getMessage(),
                    ]);
                    report($e);
                }
            }
        } catch (Throwable $e) {
            Log::error('Failed while sending attendee ticket emails.', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);
            report($e);
        }
    }

    /**
     * Notify a single attendee only (e.g. organiser added a virtual join link).
     * Avoids sending buyer order confirmation and duplicate emails to other attendees on the same order.
     */
    public function sendAttendeeTicketOnly(Order $order, Attendee $attendee): bool
    {
        $order->loadMissing(['event', 'buyer', 'lines.ticketType', 'lines.seat', 'lines.attendee']);
        $attendee->refresh();

        $email = trim((string) ($attendee->email ?? ''));
        if ($email === '') {
            return false;
        }

        try {
            $this->sendAttendeeTicket($order, $attendee, $email);
            $attendee->forceFill(['confirmation_sent_at' => now()])->save();

            return true;
        } catch (Throwable $e) {
            Log::error('Failed to send single attendee ticket email.', [
                'order_id' => $order->id,
                'attendee_id' => $attendee->id,
                'recipient' => $email,
                'mailer' => config('mail.default'),
                'message' => $e->getMessage(),
            ]);
            report($e);

            return false;
        }
    }

    private function sendBuyerConfirmation(Order $order, string $buyerEmail): void
    {
        $template = EmailTemplate::query()
            ->where('event_id', $order->event_id)
            ->where('type', EmailTemplate::TYPE_ORDER_CONFIRMATION)
            ->first();

        try {
            if ($template?->isUsable()) {
                $subject = $this->merge->mergeSubject($template->subject, $order);
                $preheader = strip_tags($subject);
                $html = $this->merge->renderWrappedHtml($template->body_html, $order, null, $preheader);
                Mail::to($buyerEmail)->send(new TemplatedTransactionalMail($subject, $html));
                $this->logSent(
                    order: $order,
                    template: $template,
                    recipientType: 'buyer',
                    recipientId: (string) ($order->buyer_id ?? ''),
                    recipientEmail: $buyerEmail,
                    notificationType: 'order_confirmation',
                );
            } else {
                Mail::to($buyerEmail)->send(new OrderConfirmed($order));
                $this->logSent(
                    order: $order,
                    template: null,
                    recipientType: 'buyer',
                    recipientId: (string) ($order->buyer_id ?? ''),
                    recipientEmail: $buyerEmail,
                    notificationType: 'order_confirmation',
                );
            }
        } catch (Throwable $e) {
            Log::error('Failed to send buyer order confirmation email.', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'recipient' => $buyerEmail,
                'mailer' => config('mail.default'),
                'message' => $e->getMessage(),
            ]);
            report($e);
        }
    }

    private function sendAttendeeTicket(Order $order, Attendee $attendee, string $email): void
    {
        $template = EmailTemplate::query()
            ->where('event_id', $order->event_id)
            ->where('type', EmailTemplate::TYPE_ATTENDEE_TICKET)
            ->first();

        if ($template?->isUsable()) {
            $subject = $this->merge->mergeSubject($template->subject, $order, $attendee);
            $preheader = strip_tags($subject);
            $html = $this->merge->renderWrappedHtml($template->body_html, $order, $attendee, $preheader);
            Mail::to($email)->send(new TemplatedTransactionalMail($subject, $html));
            $this->logSent(
                order: $order,
                template: $template,
                recipientType: 'attendee',
                recipientId: (string) $attendee->id,
                recipientEmail: $email,
                notificationType: 'payment_received',
            );

            return;
        }

        Mail::to($email)->send(new AttendeeTicketIssued($order, $attendee));
        $this->logSent(
            order: $order,
            template: null,
            recipientType: 'attendee',
            recipientId: (string) $attendee->id,
            recipientEmail: $email,
            notificationType: 'payment_received',
        );
    }

    private function logSent(
        Order $order,
        ?EmailTemplate $template,
        string $recipientType,
        string $recipientId,
        string $recipientEmail,
        string $notificationType,
    ): void {
        if ($recipientId === '') {
            return;
        }

        try {
            NotificationLog::query()->create([
                'id' => (string) Str::uuid(),
                'order_id' => $order->id,
                'template_id' => $template?->id,
                'recipient_type' => $recipientType,
                'recipient_id' => $recipientId,
                'recipient_email' => $recipientEmail,
                'notification_type' => $notificationType,
                'sent_at' => now(),
                'failed_at' => null,
                'provider_message_id' => null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Could not write notification log.', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
