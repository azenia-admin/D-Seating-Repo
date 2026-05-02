<?php

namespace App\Services;

use App\Models\Order;
use InvalidArgumentException;
use RuntimeException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\CardException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

class StripeCheckoutService
{
    public function publishableKeyConfigured(): bool
    {
        return $this->isPlausiblePublishableKey(config('services.stripe.key'));
    }

    public function secretConfigured(): bool
    {
        return $this->isPlausibleSecretKey(config('services.stripe.secret'));
    }

    private function isPlausiblePublishableKey(mixed $key): bool
    {
        if (! is_string($key)) {
            return false;
        }
        $k = trim($key);
        if ($k === '') {
            return false;
        }
        if (! str_starts_with($k, 'pk_test_') && ! str_starts_with($k, 'pk_live_')) {
            return false;
        }

        // Real keys are long; `.env.example` placeholders like `pk_test_` must not count as configured.
        return strlen($k) >= 40;
    }

    private function isPlausibleSecretKey(mixed $secret): bool
    {
        if (! is_string($secret)) {
            return false;
        }
        $s = trim($secret);
        if ($s === '') {
            return false;
        }
        if (! str_starts_with($s, 'sk_test_') && ! str_starts_with($s, 'sk_live_')) {
            return false;
        }

        return strlen($s) >= 40;
    }

    /**
     * Create or verify a PaymentIntent so the order can be marked paid.
     *
     * @return array{done: true, payment_intent_id: string}|array{requires_action: true, client_secret: string, payment_intent_id: string}
     *
     * @throws CardException
     * @throws ApiErrorException
     */
    public function processCheckoutPayment(Order $order, ?string $paymentMethodId, ?string $paymentIntentId, ?string $stripeConnectAccountId = null): array
    {
        if (! $this->secretConfigured()) {
            throw new RuntimeException('stripe_not_configured');
        }

        $stripe = new StripeClient(config('services.stripe.secret'));
        $currency = config('services.stripe.currency', 'usd');
        $connectOpts = $this->stripeConnectRequestOptions($stripeConnectAccountId);

        if ($paymentIntentId !== null && $paymentIntentId !== '') {
            $intent = $stripe->paymentIntents->retrieve($paymentIntentId, [], $connectOpts);
            $this->assertIntentMatchesOrder($intent, $order, $currency);

            return $this->mapIntentToResult($intent);
        }

        if ($paymentMethodId === null || $paymentMethodId === '') {
            throw new InvalidArgumentException('Payment method is required.');
        }

        $intent = $stripe->paymentIntents->create(
            [
                'amount' => $order->total_cents,
                'currency' => $currency,
                'payment_method' => $paymentMethodId,
                'payment_method_types' => ['card'],
                'confirm' => true,
                'return_url' => route('checkout.confirmation', $order->id),
                'metadata' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                ],
            ],
            array_merge(['idempotency_key' => 'order-pi-create-'.$order->id], $connectOpts)
        );

        return $this->mapIntentToResult($intent);
    }

    /**
     * Create or verify a PaymentIntent for a partial/balance payment.
     *
     * @return array{done: true, payment_intent_id: string}|array{requires_action: true, client_secret: string, payment_intent_id: string}
     *
     * @throws CardException
     * @throws ApiErrorException
     */
    public function processBalancePayment(Order $order, int $amountCents, ?string $paymentMethodId, ?string $paymentIntentId, ?string $stripeConnectAccountId = null): array
    {
        if (! $this->secretConfigured()) {
            throw new RuntimeException('stripe_not_configured');
        }
        if ($amountCents < 1) {
            throw new InvalidArgumentException('Invalid payment amount.');
        }

        $stripe = new StripeClient(config('services.stripe.secret'));
        $currency = config('services.stripe.currency', 'usd');
        $connectOpts = $this->stripeConnectRequestOptions($stripeConnectAccountId);

        if ($paymentIntentId !== null && $paymentIntentId !== '') {
            $intent = $stripe->paymentIntents->retrieve($paymentIntentId, [], $connectOpts);
            $this->assertIntentMatchesOrderAmount($intent, $order, $amountCents, $currency);

            return $this->mapIntentToResult($intent);
        }

        if ($paymentMethodId === null || $paymentMethodId === '') {
            throw new InvalidArgumentException('Payment method is required.');
        }

        $intent = $stripe->paymentIntents->create(
            [
                'amount' => $amountCents,
                'currency' => $currency,
                'payment_method' => $paymentMethodId,
                'payment_method_types' => ['card'],
                'confirm' => true,
                'return_url' => route('checkout.confirmation', $order->id),
                'metadata' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'type' => 'balance',
                ],
            ],
            array_merge(['idempotency_key' => 'order-balance-pi-create-'.$order->id.'-'.$amountCents], $connectOpts)
        );

        return $this->mapIntentToResult($intent);
    }

    /**
     * @return array<string, string>
     */
    private function stripeConnectRequestOptions(?string $stripeConnectAccountId): array
    {
        if (! is_string($stripeConnectAccountId)) {
            return [];
        }
        $acct = trim($stripeConnectAccountId);
        if ($acct === '' || ! str_starts_with($acct, 'acct_')) {
            return [];
        }

        return ['stripe_account' => $acct];
    }

    private function assertIntentMatchesOrder(PaymentIntent $intent, Order $order, string $currency): void
    {
        if ((string) ($intent->metadata['order_id'] ?? '') !== (string) $order->id) {
            throw new InvalidArgumentException('Invalid payment for this order.');
        }

        if ((int) $intent->amount !== $order->total_cents) {
            throw new InvalidArgumentException('Payment amount mismatch.');
        }

        if ($intent->currency !== $currency) {
            throw new InvalidArgumentException('Payment currency mismatch.');
        }
    }

    private function assertIntentMatchesOrderAmount(PaymentIntent $intent, Order $order, int $amountCents, string $currency): void
    {
        if ((string) ($intent->metadata['order_id'] ?? '') !== (string) $order->id) {
            throw new InvalidArgumentException('Invalid payment for this order.');
        }

        if ((int) $intent->amount !== $amountCents) {
            throw new InvalidArgumentException('Payment amount mismatch.');
        }

        if ($intent->currency !== $currency) {
            throw new InvalidArgumentException('Payment currency mismatch.');
        }
    }

    /**
     * @return array{done: true, payment_intent_id: string}|array{requires_action: true, client_secret: string, payment_intent_id: string}
     */
    private function mapIntentToResult(PaymentIntent $intent): array
    {
        if (in_array($intent->status, ['requires_action', 'requires_confirmation'], true)) {
            $secret = $intent->client_secret;
            if (! is_string($secret) || $secret === '') {
                throw new InvalidArgumentException('Payment could not be completed. Please try again.');
            }

            return ['requires_action' => true, 'client_secret' => $secret, 'payment_intent_id' => (string) $intent->id];
        }

        if ($intent->status === 'succeeded') {
            return ['done' => true, 'payment_intent_id' => (string) $intent->id];
        }

        throw new InvalidArgumentException('Payment could not be completed. Please try again.');
    }
}
