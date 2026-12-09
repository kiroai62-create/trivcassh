<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay Standard Checkout: server-side Orders API, client checkout.js, server
 * signature verification, and webhook (order.paid / payment.captured) reconciliation.
 * Note: charging USD requires International Payments to be enabled on the Razorpay account.
 */
class RazorpayCheckout implements CheckoutGateway
{
    private const API = 'https://api.razorpay.com/v1';

    public function key(): string
    {
        return 'razorpay';
    }

    public function label(): string
    {
        return 'Razorpay (UPI, cards, netbanking)';
    }

    public function keyId(): string
    {
        return (string) (Setting::get('payments.razorpay_key_id') ?: config('services.razorpay.key'));
    }

    private function secret(): string
    {
        return (string) (Setting::get('payments.razorpay_secret') ?: config('services.razorpay.secret'));
    }

    public function webhookSecret(): string
    {
        return (string) (Setting::get('payments.razorpay_webhook_secret') ?: config('services.razorpay.webhook_secret'));
    }

    public function isConfigured(): bool
    {
        return $this->keyId() !== '' && $this->secret() !== '';
    }

    public function createOrder(Payment $payment, array $customer): array
    {
        $response = Http::withBasicAuth($this->keyId(), $this->secret())->timeout(15)
            ->post(self::API.'/orders', [
                'amount' => $payment->minorAmount(),
                'currency' => $payment->currency,
                'receipt' => substr($payment->uuid, 0, 40),
                'notes' => ['payment_uuid' => $payment->uuid, 'purpose' => $payment->purpose],
            ]);

        if ($response->failed() || ! $response->json('id')) {
            throw new RuntimeException('Razorpay order failed: '.($response->json('error.description') ?? 'HTTP '.$response->status()));
        }

        $payment->update(['gateway_order_id' => $response->json('id'), 'status' => 'pending']);

        return [
            'type' => 'razorpay',
            'key_id' => $this->keyId(),
            'order_id' => $response->json('id'),
            'amount' => $payment->minorAmount(),
            'currency' => $payment->currency,
            'name' => config('tripcash.brand', 'TrivCash'),
            'description' => 'Partner application review fee',
            'prefill' => ['name' => $customer['name'] ?? '', 'email' => $customer['email'] ?? '', 'contact' => $customer['phone'] ?? ''],
        ];
    }

    /** Checkout handler signature: HMAC_SHA256(order_id|payment_id, key_secret). */
    public function verifyCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        if ($this->secret() === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $this->secret());

        return hash_equals($expected, $signature);
    }

    /** Webhook signature: HMAC_SHA256(raw body, webhook secret). */
    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = $this->webhookSecret();
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /** Ask Razorpay for the order state (source of truth before fulfilment). */
    public function fetchOrder(string $orderId): array
    {
        $response = Http::withBasicAuth($this->keyId(), $this->secret())->timeout(15)->get(self::API.'/orders/'.rawurlencode($orderId));
        if ($response->failed()) {
            throw new RuntimeException('Razorpay order lookup failed: HTTP '.$response->status());
        }

        return (array) $response->json();
    }
}
