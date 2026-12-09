<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\SponsorApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class PaymentService
{
    /** @return array<string, CheckoutGateway> configured gateways */
    public function gateways(): array
    {
        $all = ['razorpay' => app(RazorpayCheckout::class), 'paypal' => app(PayPalCheckout::class)];
        $enabled = array_filter(array_map('trim', explode(',', (string) (Setting::get('payments.enabled_gateways') ?: 'razorpay,paypal'))));

        return array_filter($all, fn (CheckoutGateway $g, $k) => in_array($k, $enabled, true) && $g->isConfigured(), ARRAY_FILTER_USE_BOTH);
    }

    public function gateway(string $key): CheckoutGateway
    {
        $g = $this->gateways()[$key] ?? null;
        if (! $g) {
            throw new InvalidArgumentException('Payment method not available.');
        }

        return $g;
    }

    public function startForApplication(SponsorApplication $app, string $gatewayKey): array
    {
        $gateway = $this->gateway($gatewayKey);

        $payment = Payment::create([
            'payable_type' => $app->getMorphClass(),
            'payable_id' => $app->id,
            'user_id' => $app->user_id,
            'gateway' => $gateway->key(),
            'amount' => $app->fee_amount,
            'currency' => $app->fee_currency,
            'status' => 'created',
            'purpose' => 'sponsor_application_fee',
        ]);

        $checkout = $gateway->createOrder($payment, ['name' => $app->contact_name, 'email' => $app->email, 'phone' => $app->phone]);
        $app->update(['payment_status' => 'pending']);

        return ['payment' => $payment, 'checkout' => $checkout];
    }

    /**
     * Idempotently mark a payment paid after the gateway CONFIRMED it (server-side
     * verification or signed webhook). Amount and currency must match exactly.
     */
    public function markPaid(Payment $payment, string $gatewayPaymentId, int $paidMinorAmount, string $paidCurrency, array $raw = []): bool
    {
        return DB::transaction(function () use ($payment, $gatewayPaymentId, $paidMinorAmount, $paidCurrency, $raw) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status === 'paid') {
                return true;
            }
            if ($paidMinorAmount !== $payment->minorAmount() || strtoupper($paidCurrency) !== strtoupper($payment->currency)) {
                Log::error('Payment amount mismatch', ['payment' => $payment->uuid, 'paid' => $paidMinorAmount, 'expected' => $payment->minorAmount()]);
                $payment->update(['status' => 'failed', 'failure_reason' => 'Amount or currency mismatch', 'gateway_response' => $raw]);

                return false;
            }

            $payment->update([
                'status' => 'paid',
                'gateway_payment_id' => $gatewayPaymentId,
                'paid_at' => now(),
                'gateway_response' => $raw ?: $payment->gateway_response,
            ]);

            $payable = $payment->payable;
            if ($payable instanceof SponsorApplication) {
                $payable->update([
                    'payment_status' => 'paid',
                    'status' => in_array($payable->status, ['draft', 'submitted'], true) ? 'submitted' : $payable->status,
                    'submitted_at' => $payable->submitted_at ?? now(),
                ]);
            }

            return true;
        });
    }

    public function markFailed(Payment $payment, string $reason, array $raw = []): void
    {
        if ($payment->status === 'paid') {
            return;
        }
        $payment->update(['status' => 'failed', 'failure_reason' => mb_substr($reason, 0, 250), 'gateway_response' => $raw ?: $payment->gateway_response]);
        $payable = $payment->payable;
        if ($payable instanceof SponsorApplication && $payable->payment_status === 'pending') {
            $payable->update(['payment_status' => 'failed']);
        }
    }
}
