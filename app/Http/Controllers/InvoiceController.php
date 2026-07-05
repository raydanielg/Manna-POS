<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function show(Request $request, $ref = null)
    {
        $viewData = $this->getInvoiceData($ref);
        return view('invoice', $viewData);
    }

    public function pdf(Request $request, $ref = null)
    {
        if (!class_exists('\Barryvdh\DomPDF\Facade\Pdf')) {
            return response()->json(['error' => 'PDF library not installed. Run: composer require barryvdh/laravel-dompdf'], 500);
        }

        $viewData = $this->getInvoiceData($ref);
        // For PDF, convert logo URL to absolute path
        if (str_starts_with($viewData['company']['logo'], '/')) {
            $viewData['company']['logo'] = public_path(ltrim($viewData['company']['logo'], '/'));
        }
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoice', $viewData);
        return $pdf->download('invoice-' . ($ref ?? '001') . '.pdf');
    }

    private function getInvoiceData($ref = null)
    {
        $user = auth()->user();

        $company = [
            'name'      => $user->business_name ?? 'Manna Company LTD',
            'slogan'    => $user->business_slogan ?? '',
            'address'   => $user->business_address ?? '',
            'box'       => $user->business_box ?? '',
            'city'      => $user->business_city ?? '',
            'country'   => $user->business_country ?? 'Tanzania',
            'phone'     => $user->phone ?? '',
            'fax'       => $user->business_fax ?? '',
            'email'     => $user->email ?? '',
            'tin'       => $user->tax_number ?? '',
            'logo'      => $user->business_logo_url ?? asset('logo.png'),
            'currency'  => $user->currency ?? 'TZS',
        ];

        $taxRate = floatval($user->tax_percentage ?? 18);

        if ($ref) {
            $sale = Sale::with(['customer', 'items.product'])
                ->where('reference', $ref)
                ->where('created_by', $this->currentBusinessId() ?? auth()->id())
                ->first();

            if (!$sale) {
                abort(404, 'Invoice not found');
            }

            $customer = [
                'name'    => $sale->customer?->name ?? 'Walk-in Customer',
                'tin'     => $sale->customer?->tin ?? '',
                'phone'   => $sale->customer?->phone ?? '',
                'fax'     => $sale->customer?->fax ?? '',
                'email'   => $sale->customer?->email ?? '',
                'address' => $sale->customer?->address ?? '',
                'box'     => $sale->customer?->box_number ?? '',
                'city'    => $sale->customer?->city ?? '',
                'country' => $sale->customer?->country ?? '',
            ];

            $items = $sale->items->map(fn($item) => [
                'product_name' => $item->product_name ?? ($item->product?->name ?? 'Unknown'),
                'description'  => $item->product?->description ?? '',
                'quantity'     => $item->quantity,
                'unit_price'   => $item->unit_price,
                'discount'     => $item->discount ?? 0,
                'total'        => $item->total ?? (($item->quantity * $item->unit_price) - ($item->discount ?? 0)),
            ])->toArray();

            $subtotal  = floatval($sale->subtotal ?? 0);
            $discount  = floatval($sale->discount ?? 0);
            $tax       = floatval($sale->tax ?? 0);
            $total     = floatval($sale->total ?? 0);
            $paid      = floatval($sale->paid ?? 0);
            $reference = $sale->reference;
            $saleDate  = $sale->sale_date ? $sale->sale_date->format('d/m/Y') : now()->format('d/m/Y');
            $status    = $sale->payment_status ?? 'unpaid';
            $paymentMethod = $sale->payment_method ?? '';
        } else {
            $customer = [
                'name' => 'Walk-in Customer', 'tin' => '', 'phone' => '', 'fax' => '',
                'email' => '', 'address' => '', 'box' => '', 'city' => '', 'country' => '',
            ];
            $items = [];
            $subtotal = 0; $discount = 0; $tax = 0; $total = 0; $paid = 0;
            $reference = 'INV-001';
            $saleDate = now()->format('d/m/Y');
            $status = 'paid';
            $paymentMethod = '';
        }

        return compact(
            'company', 'customer', 'items', 'subtotal', 'discount', 'tax', 'taxRate',
            'total', 'paid', 'reference', 'saleDate', 'status', 'paymentMethod'
        );
    }
}
