<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StockCountController extends Controller
{
    public function index(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $q = StockCount::with(['location:id,name', 'items:id,stock_count_id'])
            ->forCurrentUser($bizId);

        if ($req->search) {
            $q->where('reference', 'like', "%{$req->search}%");
        }
        if ($req->status) {
            $q->where('status', $req->status);
        }
        if ($req->location_id) {
            $q->where('business_location_id', $req->location_id);
        }

        return response()->json($q->latest()->paginate($req->per_page ?? 15));
    }

    public function store(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $data = $req->validate([
            'business_location_id' => 'nullable|exists:business_locations,id',
            'count_date'            => 'required|date',
            'notes'                 => 'nullable|string',
            'category_id'           => 'nullable|exists:product_categories,id',
        ]);

        $data['reference']  = 'SC-' . date('Ymd') . '-' . Str::upper(Str::random(4));
        $data['status']     = 'in_progress';
        $data['created_by'] = $bizId;

        $count = StockCount::create($data);

        // Populate items with current system stock
        $products = Product::forCurrentUser($bizId);
        if (!empty($data['category_id'])) {
            $products->where('category_id', $data['category_id']);
        }
        $products->chunk(200, function ($prods) use ($count) {
            foreach ($prods as $p) {
                StockCountItem::create([
                    'stock_count_id' => $count->id,
                    'product_id'     => $p->id,
                    'system_qty'     => $p->stock_quantity,
                    'physical_qty'   => null,
                    'variance'       => 0,
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'count'   => $count->load(['location', 'items.product']),
        ], 201);
    }

    public function show(StockCount $stockCount)
    {
        $this->ensureOwns($stockCount);
        return response()->json($stockCount->load(['location', 'items.product:id,name,sku,stock_quantity,category_id']));
    }

    public function updateItem(Request $req, StockCount $stockCount)
    {
        $this->ensureOwns($stockCount);

        $data = $req->validate([
            'item_id'     => 'required|exists:stock_count_items,id',
            'physical_qty'=> 'required|numeric',
            'notes'       => 'nullable|string',
        ]);

        $item = StockCountItem::where('stock_count_id', $stockCount->id)
            ->findOrFail($data['item_id']);

        $item->physical_qty = $data['physical_qty'];
        $item->variance     = $data['physical_qty'] - $item->system_qty;
        $item->notes        = $data['notes'] ?? $item->notes;
        $item->save();

        return response()->json(['success' => true, 'item' => $item]);
    }

    public function complete(Request $req, StockCount $stockCount)
    {
        $this->ensureOwns($stockCount);

        if ($stockCount->status === 'completed') {
            return response()->json(['message' => 'Count already completed'], 422);
        }

        $updateStock = $req->boolean('update_stock', true);

        foreach ($stockCount->items as $item) {
            if ($item->physical_qty !== null && $updateStock) {
                $product = $item->product;
                if ($product) {
                    $product->stock_quantity = $item->physical_qty;
                    $product->save();
                }
            }
        }

        $stockCount->status = 'completed';
        $stockCount->save();

        return response()->json([
            'success' => true,
            'message' => 'Stock count completed. System stock updated.',
        ]);
    }

    public function destroy(StockCount $stockCount)
    {
        $this->ensureOwns($stockCount);
        $stockCount->delete();
        return response()->json(['success' => true]);
    }

    public function byCategory(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $data = ProductCategory::forCurrentUser($bizId)
            ->selectRaw('product_categories.id, product_categories.name,
                COUNT(products.id) as product_count,
                COALESCE(SUM(products.stock_quantity), 0) as total_stock,
                COALESCE(SUM(products.stock_quantity * products.purchase_price), 0) as stock_value')
            ->leftJoin('products', 'products.category_id', '=', 'product_categories.id')
            ->groupBy('product_categories.id', 'product_categories.name')
            ->orderByDesc('stock_value')
            ->get();

        return response()->json($data);
    }

    public function byLocation(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $locations = BusinessLocation::forCurrentUser($bizId)
            ->selectRaw('business_locations.id, business_locations.name,
                COUNT(products.id) as product_count,
                COALESCE(SUM(products.stock_quantity), 0) as total_stock,
                COALESCE(SUM(products.stock_quantity * products.purchase_price), 0) as stock_value')
            ->leftJoin('products', 'products.created_by', '=', 'business_locations.created_by')
            ->groupBy('business_locations.id', 'business_locations.name')
            ->orderByDesc('stock_value')
            ->get();

        return response()->json($locations);
    }
}
