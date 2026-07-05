<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Customer;
use App\Services\SnippeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SnippePaymentController extends Controller
{
    /**
     * Initiate a mobile money payment for a sale.
     * POST /api/dashboard/snippe/pay/mobile
     */
    public function payMobile(Request $req, SnippeService $snippe)
    {
        $data = $req->validate([
            'sale_id'     => 'required|exists:sales,id',
            'phone_number'=> 'required|string|min:10',
        ]);

        $sale = $this->getOwnedSale($data['sale_id']);
        $customer = $sale->customer;

        try {
            $result = $snippe->createMobilePayment([
                'amount'       => (int) $sale->total,
                'phone_number' => $data['phone_number'],
                'first_name'   => $customer?->name ?? 'Customer',
                'last_name'    => '',
                'email'        => $customer?->email ?? '',
                'metadata'     => [
                    'sale_id'      => (string) $sale->id,
                    'sale_ref'     => $sale->reference,
                    'business_id'  => (string) $sale->created_by,
                ],
                'idempotency_key' => substr('sale-' . $sale->id . '-' . time(), 0, 30),
            ]);

            $sale->update([
                'snippe_ref'      => $result['reference'] ?? null,
                'payment_status'  => 'pending',
                'payment_method'  => 'mobile_money',
            ]);

            return response()->json([
                'success'   => true,
                'reference' => $result['reference'] ?? null,
                'status'    => $result['status'] ?? 'pending',
                'message'   => 'USSD push sent to ' . $data['phone_number'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Snippe mobile payment failed', ['sale_id' => $sale->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Initiate a card payment for a sale.
     * POST /api/dashboard/snippe/pay/card
     */
    public function payCard(Request $req, SnippeService $snippe)
    {
        $data = $req->validate([
            'sale_id'    => 'required|exists:sales,id',
            'first_name' => 'required|string',
            'last_name'  => 'required|string',
            'email'      => 'required|email',
            'address'    => 'nullable|string',
            'city'       => 'nullable|string',
            'state'      => 'nullable|string',
            'postcode'   => 'nullable|string',
            'country'    => 'nullable|string|size:2',
        ]);

        $sale = $this->getOwnedSale($data['sale_id']);

        try {
            $result = $snippe->createCardPayment([
                'amount'       => (int) $sale->total,
                'first_name'   => $data['first_name'],
                'last_name'    => $data['last_name'],
                'email'        => $data['email'],
                'address'      => $data['address'] ?? '',
                'city'         => $data['city'] ?? '',
                'state'        => $data['state'] ?? '',
                'postcode'     => $data['postcode'] ?? '',
                'country'      => $data['country'] ?? 'TZ',
                'redirect_url' => $req->input('redirect_url', url('/dashboard/pos?payment=success')),
                'cancel_url'   => $req->input('cancel_url', url('/dashboard/pos?payment=failed')),
                'metadata'     => [
                    'sale_id'     => (string) $sale->id,
                    'sale_ref'    => $sale->reference,
                    'business_id' => (string) $sale->created_by,
                ],
                'idempotency_key' => substr('card-' . $sale->id . '-' . time(), 0, 30),
            ]);

            $sale->update([
                'snippe_ref'     => $result['reference'] ?? null,
                'payment_status' => 'pending',
                'payment_method' => 'card',
            ]);

            return response()->json([
                'success'      => true,
                'reference'    => $result['reference'] ?? null,
                'payment_url'  => $result['payment_url'] ?? null,
                'status'       => $result['status'] ?? 'pending',
                'message'      => 'Redirect customer to payment_url',
            ]);
        } catch (\Throwable $e) {
            Log::error('Snippe card payment failed', ['sale_id' => $sale->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Initiate a QR payment for a sale.
     * POST /api/dashboard/snippe/pay/qr
     */
    public function payQr(Request $req, SnippeService $snippe)
    {
        $data = $req->validate([
            'sale_id' => 'required|exists:sales,id',
        ]);

        $sale = $this->getOwnedSale($data['sale_id']);

        try {
            $result = $snippe->createQrPayment([
                'amount'       => (int) $sale->total,
                'first_name'   => $sale->customer?->name ?? 'Customer',
                'email'        => $sale->customer?->email ?? '',
                'metadata'     => [
                    'sale_id'     => (string) $sale->id,
                    'sale_ref'    => $sale->reference,
                    'business_id' => (string) $sale->created_by,
                ],
                'idempotency_key' => substr('qr-' . $sale->id . '-' . time(), 0, 30),
            ]);

            $sale->update([
                'snippe_ref'     => $result['reference'] ?? null,
                'payment_status' => 'pending',
                'payment_method' => 'qr',
            ]);

            return response()->json([
                'success'          => true,
                'reference'        => $result['reference'] ?? null,
                'payment_qr_code'  => $result['payment_qr_code'] ?? null,
                'payment_url'      => $result['payment_url'] ?? null,
                'status'           => $result['status'] ?? 'pending',
                'message'          => 'Display QR code for customer to scan',
            ]);
        } catch (\Throwable $e) {
            Log::error('Snippe QR payment failed', ['sale_id' => $sale->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Create a hosted checkout session for a sale.
     * POST /api/dashboard/snippe/checkout
     */
    public function checkout(Request $req, SnippeService $snippe)
    {
        $data = $req->validate([
            'sale_id' => 'required|exists:sales,id',
        ]);

        $sale = $this->getOwnedSale($data['sale_id']);
        $customer = $sale->customer;

        try {
            $session = $snippe->createSession([
                'amount'         => (int) $sale->total,
                'currency'       => 'TZS',
                'customer_name'  => $customer?->name ?? 'Customer',
                'customer_phone' => $customer?->phone ?? '',
                'customer_email' => $customer?->email ?? '',
                'description'    => 'Sale #' . $sale->reference,
                'metadata'       => [
                    'sale_id'     => (string) $sale->id,
                    'sale_ref'    => $sale->reference,
                    'business_id' => (string) $sale->created_by,
                ],
                'redirect_url'   => $req->input('redirect_url', url('/dashboard/pos?payment=success')),
            ]);

            $sale->update([
                'snippe_ref'     => $session['reference'] ?? null,
                'payment_status' => 'pending',
                'payment_method' => 'checkout',
            ]);

            return response()->json([
                'success'          => true,
                'checkout_url'     => $session['checkout_url'] ?? null,
                'payment_link_url' => $session['payment_link_url'] ?? null,
                'reference'        => $session['reference'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Snippe checkout failed', ['sale_id' => $sale->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Check payment status for a sale.
     * GET /api/dashboard/snippe/status/{sale}
     */
    public function status(Sale $sale, SnippeService $snippe)
    {
        $this->ensureOwnsSale($sale);

        if (!$sale->snippe_ref) {
            return response()->json(['status' => 'no_payment']);
        }

        try {
            $payment = $snippe->getPayment($sale->snippe_ref);
            $status = $payment['status'] ?? 'pending';

            if ($status === 'completed' && $sale->payment_status !== 'paid') {
                $amount = $payment['amount']['value'] ?? $sale->total;
                $sale->update([
                    'paid'           => $sale->paid + $amount,
                    'payment_status' => 'paid',
                    'status'         => 'completed',
                ]);
            }

            if ($status === 'failed' && $sale->payment_status === 'pending') {
                $sale->update(['payment_status' => 'failed']);
            }

            return response()->json([
                'status'   => $status,
                'sale'     => $sale->fresh(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Snippe status check failed', ['sale_id' => $sale->id, 'error' => $e->getMessage()]);
            return response()->json(['status' => 'pending']);
        }
    }

    /**
     * Re-trigger USSD push for a pending mobile payment.
     * POST /api/dashboard/snippe/push/{sale}
     */
    public function pushUssd(Sale $sale, SnippeService $snippe)
    {
        $this->ensureOwnsSale($sale);

        if (!$sale->snippe_ref) {
            return response()->json(['success' => false, 'message' => 'No payment reference'], 422);
        }

        try {
            $snippe->pushUssd($sale->snippe_ref);
            return response()->json(['success' => true, 'message' => 'USSD push re-sent']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Get Snippe account balance.
     * GET /api/dashboard/snippe/balance
     */
    public function balance(SnippeService $snippe)
    {
        try {
            $balance = $snippe->getBalance();
            return response()->json(['success' => true, 'balance' => $balance]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Calculate payout fee.
     * GET /api/dashboard/snippe/payout-fee?amount=5000
     */
    public function payoutFee(Request $req, SnippeService $snippe)
    {
        $req->validate(['amount' => 'required|integer|min:5000']);

        try {
            $fee = $snippe->calculatePayoutFee((int) $req->amount);
            return response()->json(['success' => true, 'fee' => $fee]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Send a mobile money payout.
     * POST /api/dashboard/snippe/payout/mobile
     */
    public function payoutMobile(Request $req, SnippeService $snippe)
    {
        $data = $req->validate([
            'amount'          => 'required|integer|min:5000',
            'recipient_phone' => 'required|string|min:10',
            'recipient_name'  => 'required|string|max:191',
            'narration'       => 'nullable|string|max:191',
        ]);

        try {
            $result = $snippe->sendMobilePayout([
                'amount'          => $data['amount'],
                'recipient_phone' => $data['recipient_phone'],
                'recipient_name'  => $data['recipient_name'],
                'narration'       => $data['narration'] ?? 'Payout',
                'metadata'        => [
                    'business_id' => (string) $this->currentBusinessId(),
                    'user_id'     => (string) auth()->id(),
                ],
                'idempotency_key' => substr('pmt-' . auth()->id() . '-' . time(), 0, 30),
            ]);

            return response()->json(['success' => true, 'payout' => $result]);
        } catch (\Throwable $e) {
            Log::error('Snippe mobile payout failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Send a bank transfer payout.
     * POST /api/dashboard/snippe/payout/bank
     */
    public function payoutBank(Request $req, SnippeService $snippe)
    {
        $data = $req->validate([
            'amount'            => 'required|integer|min:5000',
            'recipient_bank'    => 'required|string|max:50',
            'recipient_account' => 'required|string|max:50',
            'recipient_name'    => 'required|string|max:191',
            'narration'         => 'nullable|string|max:191',
        ]);

        try {
            $result = $snippe->sendBankPayout([
                'amount'            => $data['amount'],
                'recipient_bank'    => $data['recipient_bank'],
                'recipient_account' => $data['recipient_account'],
                'recipient_name'    => $data['recipient_name'],
                'narration'         => $data['narration'] ?? 'Bank transfer',
                'metadata'          => [
                    'business_id' => (string) $this->currentBusinessId(),
                    'user_id'     => (string) auth()->id(),
                ],
                'idempotency_key' => substr('bnk-' . auth()->id() . '-' . time(), 0, 30),
            ]);

            return response()->json(['success' => true, 'payout' => $result]);
        } catch (\Throwable $e) {
            Log::error('Snippe bank payout failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────

    protected function getOwnedSale(int $saleId): Sale
    {
        $sale = Sale::forCurrentUser($this->currentBusinessId())->findOrFail($saleId);
        return $sale;
    }

    protected function ensureOwnsSale(Sale $sale): void
    {
        if ($sale->created_by !== $this->currentBusinessId()) {
            abort(403, 'You do not own this sale.');
        }
    }
}
