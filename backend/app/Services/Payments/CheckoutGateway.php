<?php

namespace App\Services\Payments;

use App\Models\Payment;

/**
 * Collects money owed TO TrivCash (e.g. partner application fees). Travel bookings
 * are never paid through TrivCash.
 */
interface CheckoutGateway
{
    public function key(): string;

    public function label(): string;

    public function isConfigured(): bool;

    /**
     * Create the order at the gateway. Returns either
     *   ['type' => 'redirect', 'url' => '...']  or
     *   ['type' => 'razorpay', 'key_id' => ..., 'order_id' => ..., 'amount' => ..., 'currency' => ...]
     */
    public function createOrder(Payment $payment, array $customer): array;
}
