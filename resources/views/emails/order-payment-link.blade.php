@php
    /** @var \App\Models\Order $order */
    $order = $order ?? null;
    $event = $order?->event;
    $buyer = $order?->buyer;
    $eventName = $event?->name ?? 'Event';
    $total = (int) ($order?->total_cents ?? 0);
    $paid = (int) ($order?->amount_paid_cents ?? 0);
    $due = max(0, $total - $paid);
    $dueFmt = '$' . number_format($due / 100, 2);
    $confirmUrl = $order ? route('checkout.confirmation', $order->id) : url('/');
@endphp

<p>Hello{{ $buyer?->first_name ? ' ' . e($buyer->first_name) : '' }},</p>

<p>
    This is a payment link for <strong>{{ e($eventName) }}</strong>.
    Your order <strong>{{ e($order?->order_number ?? '') }}</strong> has a balance due of <strong>{{ $dueFmt }}</strong>.
</p>

<p>
    View your order status and details here:
    <a href="{{ $confirmUrl }}">{{ $confirmUrl }}</a>
</p>

<p>
    If you have questions about payment, please contact the organizer.
</p>

