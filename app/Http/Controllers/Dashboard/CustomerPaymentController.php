<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Sale;
use Illuminate\Http\Request;

class CustomerPaymentController extends Controller
{
    public function index(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $q = CustomerPayment::with(['customer:id,name,phone', 'sale:id,reference,total'])
            ->forCurrentUser($bizId);

        if ($req->search) {
            $q->where(function ($q2) use ($req) {
                $q2->where('reference', 'like', "%{$req->search}%")
                    ->orWhereHas('customer', function ($c) use ($req) {
                        $c->where('name', 'like', "%{$req->search}%")
                            ->orWhere('phone', 'like', "%{$req->search}%");
                    });
            });
        }
        if ($req->customer_id) {
            $q->where('customer_id', $req->customer_id);
        }
        if ($req->payment_method) {
            $q->where('payment_method', $req->payment_method);
        }
        if ($req->from) {
            $q->whereDate('payment_date', '>=', $req->from);
        }
        if ($req->to) {
            $q->whereDate('payment_date', '<=', $req->to);
        }

        $payments = $q->latest('payment_date')->paginate($req->per_page ?? 20);

        return response()->json($payments);
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'customer_id'   => 'required|exists:customers,id',
            'sale_id'       => 'nullable|exists:sales,id',
            'amount'        => 'required|numeric|min:0.01',
            'payment_date'  => 'required|date',
            'payment_method'=> 'required|in:cash,card,mobile_money,bank_transfer,cheque',
            'reference'     => 'nullable|string|max:191',
            'notes'         => 'nullable|string',
        ]);

        $bizId = $this->currentBusinessId();

        // Ensure customer belongs to this business
        $customer = Customer::forCurrentUser($bizId)->findOrFail($data['customer_id']);
        $data['created_by'] = $bizId;

        $payment = CustomerPayment::create($data);

        // Update sale paid amount if linked
        if (!empty($data['sale_id'])) {
            $sale = Sale::forCurrentUser($bizId)->find($data['sale_id']);
            if ($sale) {
                $sale->paid += $data['amount'];
                if ($sale->paid >= $sale->total) {
                    $sale->payment_status = 'paid';
                } elseif ($sale->paid > 0) {
                    $sale->payment_status = 'partial';
                }
                $sale->save();
            }
        }

        // Update customer balance
        $customer->balance = max(0, $customer->balance - $data['amount']);
        $customer->save();

        return response()->json([
            'success' => true,
            'payment' => $payment->load(['customer:id,name,phone', 'sale:id,reference,total']),
        ], 201);
    }

    public function show(CustomerPayment $customerPayment)
    {
        $this->ensureOwns($customerPayment);
        return response()->json($customerPayment->load(['customer', 'sale']));
    }

    public function update(Request $req, CustomerPayment $customerPayment)
    {
        $this->ensureOwns($customerPayment);

        $data = $req->validate([
            'customer_id'   => 'sometimes|exists:customers,id',
            'sale_id'       => 'nullable|exists:sales,id',
            'amount'        => 'sometimes|numeric|min:0.01',
            'payment_date'  => 'sometimes|date',
            'payment_method'=> 'sometimes|in:cash,card,mobile_money,bank_transfer,cheque',
            'reference'     => 'nullable|string|max:191',
            'notes'         => 'nullable|string',
        ]);

        $customerPayment->update($data);
        return response()->json([
            'success' => true,
            'payment' => $customerPayment->load(['customer:id,name,phone', 'sale:id,reference,total']),
        ]);
    }

    public function destroy(CustomerPayment $customerPayment)
    {
        $this->ensureOwns($customerPayment);

        // Reverse the effect on sale and customer
        $customer = $customerPayment->customer;
        if ($customer) {
            $customer->balance += $customerPayment->amount;
            $customer->save();
        }
        if ($customerPayment->sale_id) {
            $sale = $customerPayment->sale;
            $sale->paid = max(0, $sale->paid - $customerPayment->amount);
            if ($sale->paid <= 0) {
                $sale->payment_status = 'unpaid';
            } elseif ($sale->paid < $sale->total) {
                $sale->payment_status = 'partial';
            }
            $sale->save();
        }

        $customerPayment->delete();
        return response()->json(['success' => true]);
    }

    public function outstanding(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $customers = Customer::forCurrentUser($bizId)
            ->where('balance', '>', 0)
            ->withSum(['sales' => function ($q) {
                $q->whereIn('payment_status', ['partial', 'unpaid']);
            }], 'total')
            ->withSum(['sales' => function ($q) {
                $q->whereIn('payment_status', ['partial', 'unpaid']);
            }], 'paid')
            ->orderByDesc('balance')
            ->get(['id', 'name', 'phone', 'email', 'balance', 'credit_limit']);

        return response()->json($customers);
    }
}
