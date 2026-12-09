<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayPal Orders v2 (intent CAPTURE) with redirect approval and server-side capture.
 */
class PayPalCheckout implements CheckoutGateway
{
    public function key(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal (international cards)';
    }

    private function base(): string
    {
        $mode = (string) (Setting::get('payments.paypal_mode') ?: config('services.paypal.mode', 'sandbox'));

        return $mode === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private function clientId(): string
    {
        return (string) (Setting::get('payments.paypal_client_id') ?: config('services.paypal.client_id'));
    }

    private function secret(): string
    {
        return (string) (Setting::get('payments.paypal_secret') ?: config('services.paypal.secret'));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->secret() !== '';
    }

    private function token(): string
    {
        $response = Http::asForm()->withBasicAuth($this->clientId(), $this->secret())->timeout(15)
            ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if ($response->failed() || ! $response->json('access_token')) {
            throw new RuntimeException('PayPal authentication failed');
        }

        return (string) $response->json('access_token');
    }

    public function createOrder(Payment $payment, array $customer): array
    {
        $response = Http::withToken($this->token())->timeout(15)
            ->withHeaders(['PayPal-Request-Id' => $payment->uuid])
            ->post($this->base().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $payment->uuid,
                    'description' => 'TrivCash partner application review fee',
                    'amount' => ['currency_code' => $payment->currency, 'value' => number_format((float) $payment->amount, 2, '.', '')],
                ]],
                'application_context' => [
                    'brand_name' => config('tripcash.brand', 'TrivCash'),
                    'user_action' => 'PAY_NOW',
                    'shipping_preference' => 'NO_SHIPPING',
                    'return_url' => route('partners.pay.paypal.return', $payment),
                    'cancel_url' => route('partners.pay.paypal.cancel', $payment),
                ],
            ]);

        $approve = collect($response->json('links', []))->firstWhere('rel', 'approve')['href']
            ?? collect($response->json('links', []))->firstWhere('rel', 'payer-action')['href'] ?? null;

        if ($response->failed() || ! $response->json('id') || ! $approve) {
            throw new RuntimeException('PayPal order failed: HTTP '.$response->status());
        }

        $payment->update(['gateway_order_id' => $response->json('id'), 'status' => 'pending']);

        return ['type' => 'redirect', 'url' => $approve];
    }

    /** Capture after buyer approval. Returns the capture response. */
    public function capture(string $orderId): array
    {
        $response = Http::withToken($this->token())->timeout(20)
            ->withHeaders(['PayPal-Request-Id' => 'capture-'.$orderId])
            ->withBody('{}', 'application/json')
            ->post($this->base().'/v2/checkout/orders/'.rawurlencode($orderId).'/capture');

        $data = (array) $response->json();
        // Already captured earlier (e.g. user refreshed): read the order instead.
        if ($response->status() === 422 && str_contains(json_encode($data), 'ORDER_ALREADY_CAPTURED')) {
            $data = (array) Http::withToken($this->token())->timeout(15)->get($this->base().'/v2/checkout/orders/'.rawurlencode($orderId))->json();
        } elseif ($response->failed()) {
            throw new RuntimeException('PayPal capture failed: HTTP '.$response->status());
        }

        return $data;
    }
}
