<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyPointTransaction;
use Illuminate\Http\Request;

class LoyaltyPointController extends Controller
{
    public function index(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $q = LoyaltyPointTransaction::with('customer:id,name,phone')
            ->forCurrentUser($bizId);

        if ($req->search) {
            $q->where(function ($q2) use ($req) {
                $q2->where('reason', 'like', "%{$req->search}%")
                    ->orWhereHas('customer', function ($c) use ($req) {
                        $c->where('name', 'like', "%{$req->search}%")
                            ->orWhere('phone', 'like', "%{$req->search}%");
                    });
            });
        }
        if ($req->customer_id) {
            $q->where('customer_id', $req->customer_id);
        }
        if ($req->type) {
            $q->where('type', $req->type);
        }
        if ($req->from) {
            $q->whereDate('created_at', '>=', $req->from);
        }
        if ($req->to) {
            $q->whereDate('created_at', '<=', $req->to);
        }

        return response()->json($q->latest()->paginate($req->per_page ?? 20));
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'customer_id' => 'required|exists:customers,id',
            'type'        => 'required|in:earn,redeem,adjust',
            'points'      => 'required|numeric|min:0.01',
            'reason'      => 'nullable|string|max:191',
            'sale_id'     => 'nullable|exists:sales,id',
        ]);

        $bizId = $this->currentBusinessId();
        $customer = Customer::forCurrentUser($bizId)->findOrFail($data['customer_id']);
        $data['created_by'] = $bizId;

        $points = $data['points'];
        if ($data['type'] === 'redeem') {
            if ($customer->loyalty_points < $points) {
                return response()->json([
                    'message' => 'Insufficient loyalty points. Available: ' . $customer->loyalty_points,
                ], 422);
            }
            $customer->loyalty_points -= $points;
        } else {
            $customer->loyalty_points += $points;
        }
        $customer->save();

        $data['balance_after'] = $customer->loyalty_points;
        $txn = LoyaltyPointTransaction::create($data);

        return response()->json([
            'success'     => true,
            'transaction' => $txn->load('customer:id,name,phone'),
            'new_balance' => $customer->loyalty_points,
        ], 201);
    }

    public function destroy(LoyaltyPointTransaction $loyaltyPointTransaction)
    {
        $this->ensureOwns($loyaltyPointTransaction);

        // Reverse the effect
        $customer = $loyaltyPointTransaction->customer;
        if ($customer) {
            if ($loyaltyPointTransaction->type === 'redeem') {
                $customer->loyalty_points += $loyaltyPointTransaction->points;
            } else {
                $customer->loyalty_points = max(0, $customer->loyalty_points - $loyaltyPointTransaction->points);
            }
            $customer->save();
        }

        $loyaltyPointTransaction->delete();
        return response()->json(['success' => true]);
    }

    public function topCustomers(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $customers = Customer::forCurrentUser($bizId)
            ->where('loyalty_points', '>', 0)
            ->orderByDesc('loyalty_points')
            ->take($req->limit ?? 20)
            ->get(['id', 'name', 'phone', 'loyalty_points']);

        return response()->json($customers);
    }
}
