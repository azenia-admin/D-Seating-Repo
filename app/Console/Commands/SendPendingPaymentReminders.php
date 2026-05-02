<?php

namespace App\Console\Commands;

use App\Mail\TemplatedTransactionalMail;
use App\Models\EmailTemplate;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Services\EmailTemplateMergeService;
use App\Services\EventEmailTemplateProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendPendingPaymentReminders extends Command
{
    protected $signature = 'orders:send-payment-reminders';

    protected $description = 'Send payment reminder emails for pending orders (respects template, throttling, and caps).';

    public function handle(
        EventEmailTemplateProvisioner $provisioner,
        EmailTemplateMergeService $merge,
    ): int {
        $processed = 0;
        foreach (
            Order::query()
                ->where('status', 'pending_payment')
                ->whereColumn('amount_paid_cents', '<', 'total_cents')
                ->where('total_cents', '>', 0)
                ->where(function ($q): void {
                    $q->whereNull('payment_reminder_sent_at')
                        ->orWhere('payment_reminder_sent_at', '<', now()->subHours(72));
                })
                ->where('payment_reminder_count', '<', 5)
                ->whereNotNull('buyer_id')
                ->with(['event', 'buyer'])
                ->orderBy('created_at')
                ->cursor() as $order
        ) {
            $this->processOrder($order, $provisioner, $merge);
            $processed++;
            if ($processed >= 500) {
                break;
            }
        }

        return self::SUCCESS;
    }

    private function processOrder(Order $order, EventEmailTemplateProvisioner $provisioner, EmailTemplateMergeService $merge): void
    {
        if (! $order->event || ! $order->buyer) {
            return;
        }

        $buyerEmail = trim((string) ($order->buyer->email ?? ''));
        if ($buyerEmail === '') {
            return;
        }

        $provisioner->ensureProvisioned($order->event);

        $template = EmailTemplate::query()
            ->where('event_id', $order->event_id)
            ->where('type', EmailTemplate::TYPE_PAYMENT_REMINDER)
            ->first();

        if (! $template?->isUsable()) {
            return;
        }

        try {
            $subject = $merge->mergeSubject($template->subject, $order);
            $preheader = strip_tags($subject);
            $html = $merge->renderWrappedHtml($template->body_html, $order, null, $preheader);
            Mail::to($buyerEmail)->send(new TemplatedTransactionalMail($subject, $html));

            $order->forceFill([
                'payment_reminder_sent_at' => now(),
                'payment_reminder_count' => (int) $order->payment_reminder_count + 1,
            ])->save();

            NotificationLog::query()->create([
                'id' => (string) Str::uuid(),
                'order_id' => $order->id,
                'template_id' => $template->id,
                'recipient_type' => 'buyer',
                'recipient_id' => (string) $order->buyer_id,
                'recipient_email' => $buyerEmail,
                'notification_type' => 'payment_reminder',
                'sent_at' => now(),
                'failed_at' => null,
                'provider_message_id' => null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('Payment reminder send failed.', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);
            report($e);
        }
    }
}
