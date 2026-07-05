<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\UserSubscription;
use App\Models\Sale;
use App\Services\SnippeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SnippeWebhookController extends Controller
{
    public function __invoke(Request $request, SnippeService $snippe)
    {
        $payload = $request->getContent();
        $headers = [
            'x-webhook-timestamp' => $request->header('X-Webhook-Timestamp'),
            'x-webhook-signature' => $request->header('X-Webhook-Signature'),
        ];

        $event = $snippe->verifyWebhook($payload, $headers);

        if (!$event) {
            Log::warning('Snippe webhook verification failed', [
                'headers' => $request->headers->all(),
            ]);
            return response('Invalid signature', 400);
        }

        $type = $event['type'] ?? '';
        $data = $event['data'] ?? [];

        Log::info('Snippe webhook received', [
            'type' => $type,
            'reference' => $data['reference'] ?? null,
        ]);

        try {
            match ($type) {
                'payment.completed' => $this->handlePaymentCompleted($data),
                'payment.failed'    => $this->handlePaymentFailed($data),
                'payment.voided'    => $this->handlePaymentVoided($data),
                'payment.expired'   => $this->handlePaymentExpired($data),
                'payout.completed'  => $this->handlePayoutCompleted($data),
                'payout.failed'     => $this->handlePayoutFailed($data),
                'payout.reversed'   => $this->handlePayoutReversed($data),
                default => Log::info('Snippe unhandled event type', ['type' => $type]),
            };
        } catch (\Throwable $e) {
            Log::error('Snippe webhook processing error', [
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }

        return response('OK');
    }

    protected function handlePaymentCompleted(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $subscriptionId = $metadata['subscription_id'] ?? null;
        $saleId = $metadata['sale_id'] ?? null;

        // ── Subscription payment ──
        if ($subscriptionId) {
            $subscription = UserSubscription::find($subscriptionId);

            if (!$subscription) {
                Log::warning('Snippe webhook: subscription not found', ['id' => $subscriptionId]);
                return;
            }

            if ($subscription->status !== 'pending') {
                Log::info('Snippe webhook: subscription already processed', [
                    'id' => $subscriptionId,
                    'status' => $subscription->status,
                ]);
                return;
            }

            $cycle = $subscription->billing_cycle ?? 'monthly';
            $days = $cycle === 'yearly' ? 365 : 30;

            $subscription->update([
                'status' => 'active',
                'payment_status' => 'completed',
                'paid_at' => now(),
                'transaction_ref' => $data['reference'] ?? $data['external_reference'] ?? null,
                'starts_at' => now(),
                'expires_at' => now()->addDays($days),
            ]);

            Log::info('Snippe: subscription activated', [
                'subscription_id' => $subscriptionId,
                'user_id' => $subscription->user_id,
            ]);
            return;
        }

        // ── Sale payment ──
        if ($saleId) {
            $sale = Sale::find($saleId);
            if (!$sale) {
                Log::warning('Snippe webhook: sale not found', ['id' => $saleId]);
                return;
            }

            $amount = $data['amount']['value'] ?? 0;

            $sale->update([
                'paid'           => $sale->paid + $amount,
                'payment_status' => 'paid',
                'status'         => 'completed',
                'snippe_ref'     => $data['reference'] ?? null,
            ]);

            Log::info('Snippe: sale payment completed', [
                'sale_id' => $saleId,
                'amount'  => $amount,
            ]);
            return;
        }

        Log::info('Snippe webhook: no subscription_id or sale_id in metadata', ['data' => $data]);
    }

    protected function handlePaymentFailed(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $subscriptionId = $metadata['subscription_id'] ?? null;
        $saleId = $metadata['sale_id'] ?? null;

        if ($subscriptionId) {
            $subscription = UserSubscription::find($subscriptionId);
            if ($subscription && $subscription->status === 'pending') {
                $subscription->update([
                    'payment_status' => 'failed',
                    'notes' => 'Payment failed: ' . ($data['failure_reason'] ?? 'Unknown reason'),
                ]);
            }
        }

        if ($saleId) {
            $sale = Sale::find($saleId);
            if ($sale && $sale->payment_status === 'pending') {
                $sale->update([
                    'payment_status' => 'failed',
                    'notes' => 'Snippe payment failed: ' . ($data['failure_reason'] ?? 'Unknown'),
                ]);
            }
        }
    }

    protected function handlePaymentVoided(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $saleId = $metadata['sale_id'] ?? null;

        if ($saleId) {
            $sale = Sale::find($saleId);
            if ($sale && $sale->payment_status === 'pending') {
                $sale->update(['payment_status' => 'voided']);
            }
        }

        Log::info('Snippe: payment voided', ['reference' => $data['reference'] ?? null]);
    }

    protected function handlePaymentExpired(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $saleId = $metadata['sale_id'] ?? null;

        if ($saleId) {
            $sale = Sale::find($saleId);
            if ($sale && $sale->payment_status === 'pending') {
                $sale->update(['payment_status' => 'expired']);
            }
        }

        Log::info('Snippe: payment expired', ['reference' => $data['reference'] ?? null]);
    }

    protected function handlePayoutCompleted(array $data): void
    {
        Log::info('Snippe: payout completed', [
            'reference' => $data['reference'] ?? null,
            'amount'    => $data['amount']['value'] ?? null,
        ]);
    }

    protected function handlePayoutFailed(array $data): void
    {
        Log::warning('Snippe: payout failed', [
            'reference'       => $data['reference'] ?? null,
            'failure_reason'  => $data['failure_reason'] ?? null,
        ]);
    }

    protected function handlePayoutReversed(array $data): void
    {
        Log::warning('Snippe: payout reversed', [
            'reference' => $data['reference'] ?? null,
        ]);
    }
}
