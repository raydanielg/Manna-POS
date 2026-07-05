<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SnippeService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected string $webhookSecret;

    public function __construct()
    {
        $this->apiKey        = config('snippe.api_key', '');
        $this->baseUrl       = rtrim(config('snippe.base_url', 'https://api.snippe.sh'), '/');
        $this->webhookSecret = config('snippe.webhook_secret', '');
    }

    /**
     * Create a Snippe hosted checkout session.
     * Amount must be an integer in TZS (no subunits — 5000 TZS = 5000).
     */
    public function createSession(array $data): array
    {
        $amount = (int) $data['amount'];

        // Idempotency key: subscription_id + timestamp, max 30 chars
        $subId        = $data['metadata']['subscription_id'] ?? uniqid();
        $idempotencyKey = substr('sub-' . $subId . '-' . time(), 0, 30);

        $payload = [
            'amount'          => $amount,
            'currency'        => $data['currency'] ?? 'TZS',
            'allowed_methods' => ['mobile_money', 'qr'],
            'customer'        => [
                'name'  => $data['customer_name'] ?? '',
                'phone' => $data['customer_phone'] ?? '',
                'email' => $data['customer_email'] ?? '',
            ],
            'description'  => $data['description'] ?? 'Subscription Payment',
            'metadata'     => $data['metadata'] ?? [],
            'redirect_url' => $data['redirect_url'] ?? url('/subscription/plans?payment=success'),
            'webhook_url'  => $data['webhook_url'] ?? url('/webhooks/snippe'),
            'expires_in'   => 3600,
        ];

        Log::info('Snippe createSession request', [
            'amount'         => $amount,
            'description'    => $payload['description'],
            'idempotency_key'=> $idempotencyKey,
        ]);

        $response = Http::withHeaders([
            'Authorization'  => 'Bearer ' . $this->apiKey,
            'Content-Type'   => 'application/json',
            'Idempotency-Key'=> $idempotencyKey,
        ])->post($this->baseUrl . '/api/v1/sessions', $payload);

        if (!$response->successful()) {
            Log::error('Snippe session creation failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \Exception(
                'Payment session creation failed: ' .
                ($response->json('message') ?? $response->body() ?? 'Unknown error')
            );
        }

        return $response->json('data', []);
    }

    /**
     * Get session details by reference.
     */
    public function getSession(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/api/v1/sessions/' . $reference);

        if (!$response->successful()) {
            Log::error('Snippe getSession failed', [
                'reference' => $reference,
                'status'    => $response->status(),
            ]);
            throw new \Exception('Failed to retrieve session: ' . $response->status());
        }

        return $response->json('data', []);
    }

    // ── PAYMENTS API ──────────────────────────────────────────────────

    /**
     * Create a mobile money payment intent.
     * Customer receives a USSD push to authorize on their phone.
     */
    public function createMobilePayment(array $data): array
    {
        $payload = [
            'payment_type'  => 'mobile',
            'details'       => [
                'amount'   => (int) $data['amount'],
                'currency' => $data['currency'] ?? 'TZS',
            ],
            'phone_number'  => $data['phone_number'],
            'customer'      => [
                'firstname' => $data['first_name'] ?? '',
                'lastname'  => $data['last_name'] ?? '',
                'email'     => $data['email'] ?? '',
            ],
            'webhook_url'   => $data['webhook_url'] ?? url('/webhooks/snippe'),
            'metadata'      => $data['metadata'] ?? [],
        ];

        return $this->postPayment($payload, $data['idempotency_key'] ?? null);
    }

    /**
     * Create a card payment intent.
     * Returns a payment_url to redirect the customer to.
     */
    public function createCardPayment(array $data): array
    {
        $payload = [
            'payment_type'  => 'card',
            'details'       => [
                'amount'      => (int) $data['amount'],
                'currency'    => $data['currency'] ?? 'TZS',
                'redirect_url'=> $data['redirect_url'] ?? url('/dashboard/pos?payment=success'),
                'cancel_url'  => $data['cancel_url'] ?? url('/dashboard/pos?payment=failed'),
            ],
            'phone_number'  => $data['phone_number'] ?? '',
            'customer'      => [
                'firstname' => $data['first_name'] ?? '',
                'lastname'  => $data['last_name'] ?? '',
                'email'     => $data['email'] ?? '',
                'address'   => $data['address'] ?? '',
                'city'      => $data['city'] ?? '',
                'state'     => $data['state'] ?? '',
                'postcode'  => $data['postcode'] ?? '',
                'country'   => $data['country'] ?? 'TZ',
            ],
            'webhook_url'   => $data['webhook_url'] ?? url('/webhooks/snippe'),
            'metadata'      => $data['metadata'] ?? [],
        ];

        return $this->postPayment($payload, $data['idempotency_key'] ?? null);
    }

    /**
     * Create a dynamic QR payment intent.
     * Returns payment_qr_code (data string to render as QR image) and payment_url.
     */
    public function createQrPayment(array $data): array
    {
        $payload = [
            'payment_type'  => 'dynamic-qr',
            'details'       => [
                'amount'      => (int) $data['amount'],
                'currency'    => $data['currency'] ?? 'TZS',
                'redirect_url'=> $data['redirect_url'] ?? url('/dashboard/pos?payment=success'),
                'cancel_url'  => $data['cancel_url'] ?? url('/dashboard/pos?payment=failed'),
            ],
            'phone_number'  => $data['phone_number'] ?? '',
            'customer'      => [
                'firstname' => $data['first_name'] ?? 'Customer',
                'lastname'  => $data['last_name'] ?? '',
                'email'     => $data['email'] ?? '',
            ],
            'webhook_url'   => $data['webhook_url'] ?? url('/webhooks/snippe'),
            'metadata'      => $data['metadata'] ?? [],
        ];

        return $this->postPayment($payload, $data['idempotency_key'] ?? null);
    }

    /**
     * Get payment status by payment reference.
     */
    public function getPayment(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payments/' . $reference);

        if (!$response->successful()) {
            throw new \Exception('Failed to retrieve payment: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * List all payments.
     */
    public function listPayments(int $perPage = 20): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payments', ['per_page' => $perPage]);

        if (!$response->successful()) {
            throw new \Exception('Failed to list payments: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * Search payments.
     */
    public function searchPayments(array $filters): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payments/search', $filters);

        if (!$response->successful()) {
            throw new \Exception('Failed to search payments: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * Trigger a USSD push for a pending mobile money payment.
     */
    public function pushUssd(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->post($this->baseUrl . '/v1/payments/' . $reference . '/push');

        if (!$response->successful()) {
            throw new \Exception('Failed to trigger USSD push: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * Get account balance.
     */
    public function getBalance(): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payments/balance');

        if (!$response->successful()) {
            throw new \Exception('Failed to retrieve balance: ' . $response->status());
        }

        return $response->json('data', []);
    }

    // ── CHECKOUT SESSIONS ─────────────────────────────────────────────

    /**
     * Cancel a checkout session.
     */
    public function cancelSession(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->post($this->baseUrl . '/api/v1/sessions/' . $reference . '/cancel');

        if (!$response->successful()) {
            throw new \Exception('Failed to cancel session: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * List checkout sessions.
     */
    public function listSessions(int $perPage = 20): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/api/v1/sessions', ['per_page' => $perPage]);

        if (!$response->successful()) {
            throw new \Exception('Failed to list sessions: ' . $response->status());
        }

        return $response->json('data', []);
    }

    // ── DISBURSEMENTS (PAYOUTS) ───────────────────────────────────────

    /**
     * Send a mobile money payout.
     */
    public function sendMobilePayout(array $data): array
    {
        $payload = [
            'amount'           => (int) $data['amount'],
            'channel'          => 'mobile',
            'recipient_phone'  => $data['recipient_phone'],
            'recipient_name'   => $data['recipient_name'],
            'narration'        => $data['narration'] ?? 'Payout',
            'webhook_url'      => $data['webhook_url'] ?? url('/webhooks/snippe'),
            'metadata'         => $data['metadata'] ?? [],
        ];

        return $this->postPayout($payload, $data['idempotency_key'] ?? null);
    }

    /**
     * Send a bank transfer payout.
     */
    public function sendBankPayout(array $data): array
    {
        $payload = [
            'amount'            => (int) $data['amount'],
            'channel'           => 'bank',
            'recipient_bank'    => $data['recipient_bank'],
            'recipient_account' => $data['recipient_account'],
            'recipient_name'    => $data['recipient_name'],
            'narration'         => $data['narration'] ?? 'Bank transfer',
            'webhook_url'       => $data['webhook_url'] ?? url('/webhooks/snippe'),
            'metadata'          => $data['metadata'] ?? [],
        ];

        return $this->postPayout($payload, $data['idempotency_key'] ?? null);
    }

    /**
     * Get payout status by reference.
     */
    public function getPayout(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payouts/' . $reference);

        if (!$response->successful()) {
            throw new \Exception('Failed to retrieve payout: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * List all payouts.
     */
    public function listPayouts(int $perPage = 20): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payouts', ['per_page' => $perPage]);

        if (!$response->successful()) {
            throw new \Exception('Failed to list payouts: ' . $response->status());
        }

        return $response->json('data', []);
    }

    /**
     * Calculate payout fee before sending.
     */
    public function calculatePayoutFee(int $amount): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->get($this->baseUrl . '/v1/payouts/fee', ['amount' => $amount]);

        if (!$response->successful()) {
            throw new \Exception('Failed to calculate fee: ' . $response->status());
        }

        return $response->json('data', []);
    }

    // ── WEBHOOK VERIFICATION ──────────────────────────────────────────

    /**
     * Verify incoming webhook signature.
     * Uses constant-time comparison and rejects stale timestamps (>5 min).
     */
    public function verifyWebhook(string $payload, array $headers): ?array
    {
        $timestamp = $headers['x-webhook-timestamp'] ?? '';
        $signature = $headers['x-webhook-signature'] ?? '';

        if (empty($timestamp) || empty($signature)) {
            Log::warning('Snippe webhook: missing signature headers');
            return null;
        }

        if ((time() - (int) $timestamp) > 300) {
            Log::warning('Snippe webhook: timestamp too old', ['ts' => $timestamp]);
            return null;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $this->webhookSecret);

        if (!hash_equals($expected, $signature)) {
            Log::warning('Snippe webhook: invalid signature');
            return null;
        }

        return json_decode($payload, true);
    }

    // ── INTERNAL HELPERS ──────────────────────────────────────────────

    /**
     * POST a payment intent with idempotency key.
     */
    protected function postPayment(array $payload, ?string $idempotencyKey): array
    {
        $key = $idempotencyKey ? substr($idempotencyKey, 0, 30) : substr('pay-' . uniqid() . '-' . time(), 0, 30);

        Log::info('Snippe createPayment request', [
            'payment_type'    => $payload['payment_type'],
            'amount'          => $payload['details']['amount'],
            'idempotency_key' => $key,
        ]);

        $response = Http::withHeaders([
            'Authorization'   => 'Bearer ' . $this->apiKey,
            'Content-Type'    => 'application/json',
            'Idempotency-Key' => $key,
        ])->post($this->baseUrl . '/v1/payments', $payload);

        if (!$response->successful()) {
            Log::error('Snippe payment creation failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \Exception(
                'Payment creation failed: ' .
                ($response->json('message') ?? $response->body() ?? 'Unknown error')
            );
        }

        return $response->json('data', []);
    }

    /**
     * POST a payout with idempotency key.
     */
    protected function postPayout(array $payload, ?string $idempotencyKey): array
    {
        $key = $idempotencyKey ? substr($idempotencyKey, 0, 30) : substr('pmt-' . uniqid() . '-' . time(), 0, 30);

        Log::info('Snippe createPayout request', [
            'amount'          => $payload['amount'],
            'channel'         => $payload['channel'],
            'idempotency_key' => $key,
        ]);

        $response = Http::withHeaders([
            'Authorization'   => 'Bearer ' . $this->apiKey,
            'Content-Type'    => 'application/json',
            'Idempotency-Key' => $key,
        ])->post($this->baseUrl . '/v1/payouts/send', $payload);

        if (!$response->successful()) {
            Log::error('Snippe payout creation failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \Exception(
                'Payout failed: ' .
                ($response->json('message') ?? $response->body() ?? 'Unknown error')
            );
        }

        return $response->json('data', []);
    }
}
