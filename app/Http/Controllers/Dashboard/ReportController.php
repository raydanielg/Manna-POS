<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\SaleItem;
use App\Models\PurchaseItem;
use App\Models\StockAdjustment;
use App\Models\ProductBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    private function userCurrency(): string
    {
        return auth()->user()->currency ?? 'TZS';
    }

    private function resolveDates(Request $request)
    {
        $from = $request->filled('from_date') ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $to = $request->filled('to_date') ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();
        return compact('from','to');
    }

    public function salesReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = $this->userCurrency();

        $summary = [
            'total_sales' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->count(),
            'total_revenue' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->sum('total'),
            'total_paid' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->sum('paid'),
            'total_outstanding' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->selectRaw('COALESCE(SUM(total - paid),0) as balance')->value('balance'),
        ];

        $dailySales = Sale::forCurrentUser($this->currentBusinessId())->selectRaw('DATE(sale_date) as date, COUNT(*) as count, SUM(total) as revenue')
            ->whereBetween('sale_date',[$from,$to])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $topProducts = SaleItem::selectRaw('product_name, SUM(quantity) as total_qty, SUM(total) as total_revenue')
            ->whereHas('sale', fn($q) => $q->forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to]))
            ->groupBy('product_name')
            ->orderByDesc('total_revenue')
            ->take(10)
            ->get();

        $sales = Sale::forCurrentUser($this->currentBusinessId())->with('customer')->whereBetween('sale_date',[$from,$to])->orderBy('sale_date','desc')->paginate(25);

        return view('dashboard.reports.sales-report', compact('summary','dailySales','topProducts','sales','from','to','userCurrency'));
    }

    public function purchaseReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = $this->userCurrency();

        $summary = [
            'total_purchases' => Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->count(),
            'total_amount' => Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->sum('total'),
            'total_paid' => Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->selectRaw('COALESCE(SUM(total),0) as total_paid')->value('total_paid'),
        ];

        $dailyPurchases = Purchase::forCurrentUser($this->currentBusinessId())->selectRaw('DATE(purchase_date) as date, COUNT(*) as count, SUM(total) as amount')
            ->whereBetween('purchase_date',[$from,$to])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $purchases = Purchase::forCurrentUser($this->currentBusinessId())->with('supplier')->whereBetween('purchase_date',[$from,$to])->orderBy('purchase_date','desc')->paginate(25);

        return view('dashboard.reports.purchase-report', compact('summary','dailyPurchases','purchases','from','to','userCurrency'));
    }

    public function inventoryReport(Request $request)
    {
        $userCurrency = $this->userCurrency();
        $lowStock = Product::forCurrentUser($this->currentBusinessId())->where(function($q){ $q->whereColumn('stock_quantity','<=','reorder_level')->orWhere('stock_quantity',0); })->count();
        $totalProducts = Product::forCurrentUser($this->currentBusinessId())->count();
        $totalStockValue = Product::forCurrentUser($this->currentBusinessId())->selectRaw('SUM(stock_quantity * purchase_price) as val')->value('val') ?? 0;
        $totalRetailValue = Product::forCurrentUser($this->currentBusinessId())->selectRaw('SUM(stock_quantity * selling_price) as val')->value('val') ?? 0;

        $products = Product::forCurrentUser($this->currentBusinessId())->with('category')->orderBy('stock_quantity','asc')->paginate(25);
        $categories = Product::forCurrentUser($this->currentBusinessId())->selectRaw('product_categories.name as category, COUNT(products.id) as count, SUM(products.stock_quantity) as stock')
            ->join('product_categories','products.category_id','=','product_categories.id')
            ->groupBy('product_categories.name')
            ->get();

        return view('dashboard.reports.inventory-report', compact('lowStock','totalProducts','totalStockValue','totalRetailValue','products','categories','userCurrency'));
    }

    public function expenseReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = $this->userCurrency();

        $summary = [
            'total_expenses' => Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$from,$to])->count(),
            'total_amount' => Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$from,$to])->sum('amount'),
        ];

        $byCategory = Expense::forCurrentUser($this->currentBusinessId())->selectRaw('expense_categories.name as category, COUNT(*) as count, SUM(expenses.amount) as total')
            ->join('expense_categories','expenses.expense_category_id','=','expense_categories.id')
            ->whereBetween('expense_date',[$from,$to])
            ->groupBy('expense_categories.name')
            ->orderByDesc('total')
            ->get();

        $dailyExpenses = Expense::forCurrentUser($this->currentBusinessId())->selectRaw('DATE(expense_date) as date, SUM(amount) as total')
            ->whereBetween('expense_date',[$from,$to])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $expenses = Expense::forCurrentUser($this->currentBusinessId())->with('category')->whereBetween('expense_date',[$from,$to])->orderBy('expense_date','desc')->paginate(25);

        return view('dashboard.reports.expense-report', compact('summary','byCategory','dailyExpenses','expenses','from','to','userCurrency'));
    }

    public function profitLossReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = $this->userCurrency();

        $totalRevenue = Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->sum('total');
        $totalCost = Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->sum('total');
        $totalExpenses = Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$from,$to])->sum('amount');
        $grossProfit = $totalRevenue - $totalCost;
        $netProfit = $grossProfit - $totalExpenses;

        $monthly = [];
        $current = $from->copy()->startOfMonth();
        while ($current <= $to) {
            $mStart = $current->copy();
            $mEnd = $current->copy()->endOfMonth();
            $rev = Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$mStart,$mEnd])->sum('total');
            $cost = Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$mStart,$mEnd])->sum('total');
            $exp = Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$mStart,$mEnd])->sum('amount');
            $monthly[] = [
                'month' => $current->format('M Y'),
                'revenue' => $rev,
                'cost' => $cost,
                'expenses' => $exp,
                'profit' => $rev - $cost - $exp,
            ];
            $current->addMonth();
        }

        return view('dashboard.reports.profit-loss-report', compact('totalRevenue','totalCost','totalExpenses','grossProfit','netProfit','monthly','from','to','userCurrency'));
    }

    public function suppliersReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = $this->userCurrency();

        $suppliers = Supplier::forCurrentUser($this->currentBusinessId())->withCount(['purchases as purchases_count'])
            ->withSum(['purchases as purchases_total'], 'total_amount')
            ->withSum(['purchases as paid_total'], 'paid_amount')
            ->get()
            ->map(function($s) {
                $s->balance = ($s->purchases_total ?? 0) - ($s->paid_total ?? 0);
                return $s;
            });

        return view('dashboard.reports.suppliers-report', compact('suppliers','from','to','userCurrency'));
    }

    public function supplierPriceComparison(Request $request)
    {
        $userCurrency = $this->userCurrency();
        $products = Product::forCurrentUser($this->currentBusinessId())->with(['purchaseItems' => function($q) {
            $q->selectRaw('product_id, supplier_id, AVG(unit_cost) as avg_price, MAX(unit_cost) as max_price, MIN(unit_cost) as min_price, COUNT(*) as purchases_count')
                ->groupBy('product_id','supplier_id');
        }, 'purchaseItems.supplier'])->take(50)->get();

        return view('dashboard.reports.supplier-price-comparison', compact('products','userCurrency'));
    }

    public function expiryReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $bizId = $this->currentBusinessId();
        $userCurrency = $this->userCurrency();

        $base = ProductBatch::whereHas('product', fn($q) => $q->forCurrentUser($bizId));

        $expired = (clone $base)->expired()->count();
        $expiringSoon = (clone $base)->expiringSoon(30)->count();

        $batches = (clone $base)->with(['product', 'supplier'])
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $to)
            ->orderBy('expiry_date')
            ->paginate(25);

        return view('dashboard.reports.expiry-report', compact('expired','expiringSoon','batches','from','to','userCurrency'));
    }

    public function productTrendsReport(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = $this->userCurrency();

        $trends = SaleItem::selectRaw('product_name, SUM(quantity) as total_qty, SUM(total) as total_revenue, COUNT(DISTINCT sale_id) as sales_count')
            ->whereHas('sale', fn($q) => $q->forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to]))
            ->groupBy('product_name')
            ->orderByDesc('total_revenue')
            ->take(20)
            ->get();

        return view('dashboard.reports.product-trends-report', compact('trends','from','to','userCurrency'));
    }

    // --- PDF Download Methods ---

    public function customerReport(Request $request)
    {
        $bizId = $this->currentBusinessId();
        $userCurrency = $this->userCurrency();
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];

        // Top customers by revenue
        $topCustomers = Customer::forCurrentUser($bizId)
            ->selectRaw('customers.id, customers.name, customers.phone, customers.email,
                COUNT(sales.id) as sales_count,
                COALESCE(SUM(sales.total), 0) as total_spent,
                COALESCE(SUM(sales.paid), 0) as total_paid,
                COALESCE(SUM(sales.total - sales.paid), 0) as outstanding')
            ->leftJoin('sales', function ($j) use ($from, $to) {
                $j->on('customers.id', '=', 'sales.customer_id')
                    ->whereBetween('sales.sale_date', [$from, $to]);
            })
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email')
            ->having('sales_count', '>', 0)
            ->orderByDesc('total_spent')
            ->take(20)
            ->get();

        // Customers with outstanding debt
        $debtors = Customer::forCurrentUser($bizId)
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->take(20)
            ->get(['id', 'name', 'phone', 'email', 'balance', 'credit_limit']);

        // Summary KPIs
        $summary = [
            'total_customers'   => Customer::forCurrentUser($bizId)->count(),
            'new_customers'     => Customer::forCurrentUser($bizId)->whereBetween('created_at', [$from, $to])->count(),
            'total_revenue'     => $topCustomers->sum('total_spent'),
            'total_outstanding' => $debtors->sum('balance'),
            'debtors_count'     => $debtors->count(),
        ];

        // Customer group distribution
        $groupDistribution = Customer::forCurrentUser($bizId)
            ->selectRaw('customer_groups.name as group_name, COUNT(customers.id) as count')
            ->leftJoin('customer_groups', 'customers.customer_group_id', '=', 'customer_groups.id')
            ->groupBy('customer_groups.name')
            ->get();

        return view('dashboard.reports.customer-report', compact(
            'topCustomers', 'debtors', 'summary', 'groupDistribution', 'from', 'to', 'userCurrency'
        ));
    }

    public function staffPerformanceReport(Request $request)
    {
        $bizId = $this->currentBusinessId();
        $userCurrency = $this->userCurrency();
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];

        // Get all staff + owner
        $staff = \App\Models\User::where(function ($q) use ($bizId) {
            $q->where('id', $bizId)->orWhere('owner_id', $bizId);
        })->where('status', 'active')->get(['id', 'name', 'email', 'role']);

        $staffIds = $staff->pluck('id');

        // Per-staff sales aggregates
        $performance = Sale::forCurrentUser($bizId)
            ->whereIn('sold_by', $staffIds)
            ->whereBetween('sale_date', [$from, $to])
            ->selectRaw('sold_by,
                COUNT(*) as sales_count,
                COALESCE(SUM(total), 0) as total_revenue,
                COALESCE(SUM(paid), 0) as total_collected,
                COALESCE(SUM(total - paid), 0) as outstanding,
                COALESCE(SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END), 0) as completed_sales,
                COALESCE(SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END), 0) as draft_sales,
                COALESCE(SUM(CASE WHEN status = "quotation" THEN 1 ELSE 0 END), 0) as quotations')
            ->groupBy('sold_by')
            ->get()
            ->keyBy('sold_by');

        // Merge with staff data
        $staffPerformance = $staff->map(function ($s) use ($performance) {
            $p = $performance->get($s->id);
            return [
                'id'              => $s->id,
                'name'            => $s->name,
                'email'           => $s->email,
                'role'            => $s->role,
                'sales_count'     => $p->sales_count ?? 0,
                'total_revenue'   => $p->total_revenue ?? 0,
                'total_collected' => $p->total_collected ?? 0,
                'outstanding'     => $p->outstanding ?? 0,
                'completed_sales' => $p->completed_sales ?? 0,
                'draft_sales'     => $p->draft_sales ?? 0,
                'quotations'      => $p->quotations ?? 0,
            ];
        })->sortByDesc('total_revenue')->values();

        // Summary
        $summary = [
            'total_staff'     => $staff->count(),
            'total_revenue'   => $staffPerformance->sum('total_revenue'),
            'total_collected' => $staffPerformance->sum('total_collected'),
            'total_sales'     => $staffPerformance->sum('sales_count'),
            'avg_per_staff'   => $staff->count() > 0 ? $staffPerformance->sum('total_revenue') / $staff->count() : 0,
        ];

        return view('dashboard.reports.staff-performance-report', compact(
            'staffPerformance', 'summary', 'from', 'to', 'userCurrency'
        ));
    }

    // --- PDF Download Methods ---

    public function salesReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $summary = [
            'total_sales' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->count(),
            'total_revenue' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->sum('total'),
            'total_paid' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->sum('paid'),
            'total_outstanding' => Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->selectRaw('COALESCE(SUM(total - paid),0) as balance')->value('balance'),
        ];
        $topProducts = SaleItem::selectRaw('product_name, SUM(quantity) as total_qty, SUM(total) as total_revenue')
            ->whereHas('sale', fn($q) => $q->forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to]))
            ->groupBy('product_name')->orderByDesc('total_revenue')->take(10)->get();
        $sales = Sale::forCurrentUser($this->currentBusinessId())->with('customer')
            ->whereBetween('sale_date',[$from,$to])->orderBy('sale_date','desc')->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.sales-report-pdf', compact('summary','topProducts','sales','from','to','userCurrency'));
        return $pdf->download('sales-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function purchaseReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $summary = [
            'total_purchases' => Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->count(),
            'total_amount' => Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->sum('total'),
            'total_paid' => Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->selectRaw('COALESCE(SUM(total),0) as total_paid')->value('total_paid'),
        ];
        $purchases = Purchase::forCurrentUser($this->currentBusinessId())->with('supplier')
            ->whereBetween('purchase_date',[$from,$to])->orderBy('purchase_date','desc')->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.purchase-report-pdf', compact('summary','purchases','from','to','userCurrency'));
        return $pdf->download('purchase-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function inventoryReportPdf(Request $request)
    {
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $lowStock = Product::forCurrentUser($this->currentBusinessId())->where(function($q){ $q->whereColumn('stock_quantity','<=','reorder_level')->orWhere('stock_quantity',0); })->count();
        $totalProducts = Product::forCurrentUser($this->currentBusinessId())->count();
        $totalStockValue = Product::forCurrentUser($this->currentBusinessId())->selectRaw('SUM(stock_quantity * purchase_price) as val')->value('val') ?? 0;
        $totalRetailValue = Product::forCurrentUser($this->currentBusinessId())->selectRaw('SUM(stock_quantity * selling_price) as val')->value('val') ?? 0;
        $products = Product::forCurrentUser($this->currentBusinessId())->with('category')->orderBy('stock_quantity','asc')->get();
        $categories = Product::forCurrentUser($this->currentBusinessId())->selectRaw('product_categories.name as category, COUNT(products.id) as count, SUM(products.stock_quantity) as stock')
            ->join('product_categories','products.category_id','=','product_categories.id')->groupBy('product_categories.name')->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.inventory-report-pdf', compact('lowStock','totalProducts','totalStockValue','totalRetailValue','products','categories','userCurrency'));
        return $pdf->download('inventory-report.pdf');
    }

    public function expenseReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $summary = [
            'total_expenses' => Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$from,$to])->count(),
            'total_amount' => Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$from,$to])->sum('amount'),
        ];
        $byCategory = Expense::forCurrentUser($this->currentBusinessId())->selectRaw('expense_categories.name as category, COUNT(*) as count, SUM(expenses.amount) as total')
            ->join('expense_categories','expenses.expense_category_id','=','expense_categories.id')
            ->whereBetween('expense_date',[$from,$to])->groupBy('expense_categories.name')->orderByDesc('total')->get();
        $expenses = Expense::forCurrentUser($this->currentBusinessId())->with('category')
            ->whereBetween('expense_date',[$from,$to])->orderBy('expense_date','desc')->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.expense-report-pdf', compact('summary','byCategory','expenses','from','to','userCurrency'));
        return $pdf->download('expense-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function profitLossReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $totalRevenue = Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to])->sum('total');
        $totalCost = Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$from,$to])->sum('total');
        $totalExpenses = Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$from,$to])->sum('amount');
        $grossProfit = $totalRevenue - $totalCost;
        $netProfit = $grossProfit - $totalExpenses;
        $monthly = [];
        $current = $from->copy()->startOfMonth();
        while ($current <= $to) {
            $mStart = $current->copy(); $mEnd = $current->copy()->endOfMonth();
            $rev = Sale::forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$mStart,$mEnd])->sum('total');
            $cost = Purchase::forCurrentUser($this->currentBusinessId())->whereBetween('purchase_date',[$mStart,$mEnd])->sum('total');
            $exp = Expense::forCurrentUser($this->currentBusinessId())->whereBetween('expense_date',[$mStart,$mEnd])->sum('amount');
            $monthly[] = ['month' => $current->format('M Y'), 'revenue' => $rev, 'cost' => $cost, 'expenses' => $exp, 'profit' => $rev - $cost - $exp];
            $current->addMonth();
        }
        $pdf = Pdf::loadView('dashboard.reports.pdf.profit-loss-report-pdf', compact('totalRevenue','totalCost','totalExpenses','grossProfit','netProfit','monthly','from','to','userCurrency'));
        return $pdf->download('profit-loss-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function suppliersReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $suppliers = Supplier::forCurrentUser($this->currentBusinessId())->withCount(['purchases as purchases_count'])
            ->withSum(['purchases as purchases_total'], 'total_amount')
            ->withSum(['purchases as paid_total'], 'paid_amount')
            ->get()->map(function($s) { $s->balance = ($s->purchases_total ?? 0) - ($s->paid_total ?? 0); return $s; });
        $pdf = Pdf::loadView('dashboard.reports.pdf.suppliers-report-pdf', compact('suppliers','from','to','userCurrency'));
        return $pdf->download('suppliers-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function supplierPriceComparisonPdf(Request $request)
    {
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $products = Product::forCurrentUser($this->currentBusinessId())->with(['purchaseItems' => function($q) {
            $q->selectRaw('product_id, supplier_id, AVG(unit_cost) as avg_price, MAX(unit_cost) as max_price, MIN(unit_cost) as min_price, COUNT(*) as purchases_count')
                ->groupBy('product_id','supplier_id');
        }, 'purchaseItems.supplier'])->take(50)->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.supplier-price-comparison-pdf', compact('products','userCurrency'));
        return $pdf->download('supplier-price-comparison.pdf');
    }

    public function expiryReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $bizId = $this->currentBusinessId();
        $base = ProductBatch::whereHas('product', fn($q) => $q->forCurrentUser($bizId));
        $expired = (clone $base)->expired()->count();
        $expiringSoon = (clone $base)->expiringSoon(30)->count();
        $batches = (clone $base)->with(['product', 'supplier'])
            ->whereNotNull('expiry_date')->where('expiry_date', '<=', $to)->orderBy('expiry_date')->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.expiry-report-pdf', compact('expired','expiringSoon','batches','from','to','userCurrency'));
        return $pdf->download('expiry-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function productTrendsReportPdf(Request $request)
    {
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];
        $userCurrency = auth()->user()->currency ?? 'TZS';
        $trends = SaleItem::selectRaw('product_name, SUM(quantity) as total_qty, SUM(total) as total_revenue, COUNT(DISTINCT sale_id) as sales_count')
            ->whereHas('sale', fn($q) => $q->forCurrentUser($this->currentBusinessId())->whereBetween('sale_date',[$from,$to]))
            ->groupBy('product_name')->orderByDesc('total_revenue')->take(20)->get();
        $pdf = Pdf::loadView('dashboard.reports.pdf.product-trends-report-pdf', compact('trends','from','to','userCurrency'));
        return $pdf->download('product-trends-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function customerReportPdf(Request $request)
    {
        $bizId = $this->currentBusinessId();
        $userCurrency = $this->userCurrency();
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];

        $topCustomers = Customer::forCurrentUser($bizId)
            ->selectRaw('customers.id, customers.name, customers.phone, customers.email,
                COUNT(sales.id) as sales_count,
                COALESCE(SUM(sales.total), 0) as total_spent,
                COALESCE(SUM(sales.paid), 0) as total_paid,
                COALESCE(SUM(sales.total - sales.paid), 0) as outstanding')
            ->leftJoin('sales', function ($j) use ($from, $to) {
                $j->on('customers.id', '=', 'sales.customer_id')
                    ->whereBetween('sales.sale_date', [$from, $to]);
            })
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email')
            ->having('sales_count', '>', 0)
            ->orderByDesc('total_spent')
            ->take(20)
            ->get();

        $debtors = Customer::forCurrentUser($bizId)
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->take(20)
            ->get(['id', 'name', 'phone', 'email', 'balance', 'credit_limit']);

        $summary = [
            'total_customers'   => Customer::forCurrentUser($bizId)->count(),
            'new_customers'     => Customer::forCurrentUser($bizId)->whereBetween('created_at', [$from, $to])->count(),
            'total_revenue'     => $topCustomers->sum('total_spent'),
            'total_outstanding' => $debtors->sum('balance'),
            'debtors_count'     => $debtors->count(),
        ];

        $pdf = Pdf::loadView('dashboard.reports.pdf.customer-report-pdf', compact(
            'topCustomers', 'debtors', 'summary', 'from', 'to', 'userCurrency'
        ));
        return $pdf->download('customer-report-'.$from->format('Y-m-d').'.pdf');
    }

    public function staffPerformanceReportPdf(Request $request)
    {
        $bizId = $this->currentBusinessId();
        $userCurrency = $this->userCurrency();
        $dates = $this->resolveDates($request);
        $from = $dates['from']; $to = $dates['to'];

        $staff = \App\Models\User::where(function ($q) use ($bizId) {
            $q->where('id', $bizId)->orWhere('owner_id', $bizId);
        })->where('status', 'active')->get(['id', 'name', 'email', 'role']);

        $staffIds = $staff->pluck('id');

        $performance = Sale::forCurrentUser($bizId)
            ->whereIn('sold_by', $staffIds)
            ->whereBetween('sale_date', [$from, $to])
            ->selectRaw('sold_by,
                COUNT(*) as sales_count,
                COALESCE(SUM(total), 0) as total_revenue,
                COALESCE(SUM(paid), 0) as total_collected,
                COALESCE(SUM(total - paid), 0) as outstanding')
            ->groupBy('sold_by')
            ->get()
            ->keyBy('sold_by');

        $staffPerformance = $staff->map(function ($s) use ($performance) {
            $p = $performance->get($s->id);
            return [
                'name'            => $s->name,
                'role'            => $s->role,
                'sales_count'     => $p->sales_count ?? 0,
                'total_revenue'   => $p->total_revenue ?? 0,
                'total_collected' => $p->total_collected ?? 0,
                'outstanding'     => $p->outstanding ?? 0,
            ];
        })->sortByDesc('total_revenue')->values();

        $summary = [
            'total_staff'     => $staff->count(),
            'total_revenue'   => $staffPerformance->sum('total_revenue'),
            'total_collected' => $staffPerformance->sum('total_collected'),
            'total_sales'     => $staffPerformance->sum('sales_count'),
        ];

        $pdf = Pdf::loadView('dashboard.reports.pdf.staff-performance-report-pdf', compact(
            'staffPerformance', 'summary', 'from', 'to', 'userCurrency'
        ));
        return $pdf->download('staff-performance-report-'.$from->format('Y-m-d').'.pdf');
    }
}
