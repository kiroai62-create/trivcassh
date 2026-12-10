<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RazorpayCheckout;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Razorpay webhook (configure the URL /api/v1/payments/razorpay/webhook with
 * events order.paid and payment.failed). Verified with the raw-body HMAC and
 * de-duplicated by event id, so retries are safe.
 */
class PaymentWebhookController extends Controller
{
    public function razorpay(Request $request, RazorpayCheckout $razorpay, PaymentService $payments): JsonResponse
    {
        $raw = $request->getContent();
        if (! $razorpay->verifyWebhookSignature($raw, (string) $request->header('X-Razorpay-Signature'))) {
            return response()->json(['error' => ['code' => 'invalid_signature', 'message' => 'Invalid signature']], 401);
        }

        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            return response()->json(['error' => ['code' => 'bad_payload', 'message' => 'Invalid JSON']], 400);
        }

        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: hash('sha256', $raw));
        try {
            $event = PaymentWebhookEvent::create([
                'gateway' => 'razorpay',
                'event_id' => $eventId,
                'event_type' => (string) ($payload['event'] ?? ''),
                'payload' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['data' => ['ok' => true, 'duplicate' => true]]);
        }

        $type = (string) ($payload['event'] ?? '');
        $paymentEntity = data_get($payload, 'payload.payment.entity', []);
        $orderId = (string) (data_get($payload, 'payload.order.entity.id') ?: ($paymentEntity['order_id'] ?? ''));
        $payment = $orderId !== '' ? Payment::where('gateway', 'razorpay')->where('gateway_order_id', $orderId)->first() : null;

        try {
            if ($payment) {
                if (in_array($type, ['order.paid', 'payment.captured'], true) && ($paymentEntity['status'] ?? '') === 'captured') {
                    $payments->markPaid($payment, (string) ($paymentEntity['id'] ?? ''), (int) ($paymentEntity['amount'] ?? 0), (string) ($paymentEntity['currency'] ?? ''), ['webhook' => $type]);
                } elseif ($type === 'payment.failed') {
                    $payments->markFailed($payment, (string) ($paymentEntity['error_description'] ?? 'Payment failed'));
                }
            }
        } catch (\Throwable $e) {
            // Forget the event so Razorpay's retry is processed instead of being
            // swallowed as a "duplicate" of an event that never completed.
            $event->delete();

            throw $e;
        }

        $event->update(['processed_at' => now()]);

        return response()->json(['data' => ['ok' => true]]);
    }
}
