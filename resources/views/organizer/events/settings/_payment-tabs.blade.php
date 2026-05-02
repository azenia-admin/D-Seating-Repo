@php
    /** @var \App\Models\Event $event */
    /** @var string $paymentTab 'payment'|'taxes' */
    $paymentTab = $paymentTab ?? 'payment';
    $paymentIndexUrl = route('organizer.events.settings.payment', ['event' => $event]);
    $taxesUrl = route('organizer.events.settings.payment.taxes', ['event' => $event]);
@endphp
<div class="pay-tabs">
    <a href="{{ $paymentIndexUrl }}" class="pay-tab {{ $paymentTab === 'payment' ? 'pay-tab-active' : '' }}">Payment Options</a>
    <a href="{{ $taxesUrl }}" class="pay-tab {{ $paymentTab === 'taxes' ? 'pay-tab-active' : '' }}">Taxes</a>
</div>
