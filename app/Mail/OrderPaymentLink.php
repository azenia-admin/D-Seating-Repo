<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderPaymentLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function build(): self
    {
        $eventName = (string) ($this->order->event?->name ?? 'Event');
        $subject = "Payment link for {$eventName} (Order {$this->order->order_number})";

        return $this
            ->subject($subject)
            ->view('emails.order-payment-link');
    }
}

