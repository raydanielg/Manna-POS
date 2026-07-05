@php
$company = $company ?? [
    'name' => 'Manna Company LTD', 'slogan' => '', 'address' => '', 'box' => '',
    'city' => '', 'country' => 'Tanzania', 'phone' => '', 'fax' => '', 'email' => '',
    'tin' => '', 'logo' => asset('logo.png'), 'currency' => 'TZS',
];
$customer = $customer ?? [
    'name' => 'Walk-in Customer', 'tin' => '', 'phone' => '', 'fax' => '',
    'email' => '', 'address' => '', 'box' => '', 'city' => '', 'country' => '',
];
$items = $items ?? [];
$subtotal = $subtotal ?? 0;
$discount = $discount ?? 0;
$tax = $tax ?? 0;
$taxRate = $taxRate ?? 18;
$total = $total ?? 0;
$paid = $paid ?? 0;
$balance = $total - $paid;
$reference = $reference ?? 'INV-001';
$saleDate = $saleDate ?? now()->format('d/m/Y');
$status = $status ?? 'PAID';
$paymentMethod = $paymentMethod ?? '';
$currency = $company['currency'] ?? 'TZS';
$nowStr = now()->format('d/m/Y H:i:s');
@endphp
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice {{ $reference }} — {{ $company['name'] }}</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap');

  :root{
    --ink:#17181A; --muted:#6B7177; --line:#E5E7EA; --line-strong:#17181A;
    --paper:#F2F1ED; --card:#FFFFFF; --teal:#0F3D3E; --gold:#C9A227;
  }
  *{box-sizing:border-box;}
  body{
    margin:0; background:var(--paper); color:var(--ink);
    font-family:'Inter',sans-serif;
    min-height:100vh; display:flex; flex-direction:column;
    align-items:center; padding:34px 16px 60px;
  }

  .toolbar{
    width:100%;max-width:760px;
    display:flex;justify-content:space-between;align-items:center;
    margin-bottom:18px;flex-wrap:wrap;gap:10px;
  }
  .toolbar .label{font-size:12.5px;color:var(--muted);}
  .toolbar .label b{color:var(--ink);}
  .toolbar .actions{display:flex;gap:8px;flex-wrap:wrap;}
  .btn-primary{
    all:unset;cursor:pointer;background:var(--gold);color:#23270F;
    font-weight:700;font-size:13px;padding:10px 18px;border-radius:8px;
  }
  .btn-primary:hover{background:#B8941F;}
  .btn-ghost{
    all:unset;cursor:pointer;background:transparent;border:1px solid var(--line);
    color:var(--ink);font-weight:600;font-size:13px;padding:9px 16px;border-radius:8px;
  }
  .btn-ghost:hover{background:#f5f5f3;}

  .sheet{
    width:100%;max-width:760px;
    background:var(--card); border-radius:4px;
    box-shadow:0 18px 40px -10px rgba(15,61,62,.18), 0 0 0 1px var(--line);
    padding:48px 52px 40px;
  }

  .top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:30px;}
  .top .co-mark{display:flex;align-items:center;gap:12px;}
  .top .co-logo{width:52px;height:52px;border-radius:10px;object-fit:contain;}
  .top .co-name{font-size:20px;font-weight:800;letter-spacing:-.01em;color:var(--teal);}
  .top .co-slogan{font-size:12px;color:var(--muted);margin-top:1px;}
  .top h1{font-size:26px;font-weight:800;margin:0;letter-spacing:-.01em;}

  .meta{font-size:13px;margin-bottom:28px;}
  .meta-row{display:flex;gap:8px;padding:2px 0;}
  .meta-row .k{width:150px;color:var(--muted);}
  .meta-row .v{color:var(--ink);font-weight:600;}

  .parties{display:flex;gap:60px;margin-bottom:30px;}
  .party b{display:block;font-size:13px;margin-bottom:6px;color:var(--teal);}
  .party .lines{font-size:13px;color:var(--ink);line-height:1.65;}
  .party .lines .muted{color:var(--muted);}

  .paid-line{font-size:16px;font-weight:700;margin-bottom:18px;padding:10px 14px;border-radius:8px;}
  .paid-line.paid{background:#ecfdf5;color:#065f46;}
  .paid-line.partial{background:#fffbeb;color:#92400e;}
  .paid-line.unpaid{background:#fef2f2;color:#991b1b;}

  table.items{width:100%;border-collapse:collapse;font-size:13px;margin-bottom:4px;}
  table.items thead th{
    text-align:left;font-weight:600;color:var(--ink);
    border-bottom:1.5px solid var(--line-strong);
    padding:0 4px 10px;
  }
  table.items thead th.r{text-align:right;}
  table.items thead th.c{text-align:center;}
  table.items tbody td{
    padding:12px 4px;border-bottom:1px solid var(--line);
    vertical-align:top;
  }
  table.items tbody td.r{text-align:right;}
  table.items tbody td.c{text-align:center;}
  table.items .sub{color:var(--muted);font-size:12px;}
  table.items .mono{font-family:'JetBrains Mono',monospace;font-size:12.5px;}

  .summary{margin-left:auto;width:280px;margin-top:8px;}
  .summary-row{display:flex;justify-content:space-between;font-size:13px;padding:8px 4px;border-bottom:1px solid var(--line);}
  .summary-row.final{font-weight:800;font-size:15px;border-bottom:none;padding-top:12px;}
  .summary-row.balance{color:#dc2626;font-weight:700;}

  .pay-info{margin-top:20px;font-size:13px;color:var(--muted);}
  .pay-info b{color:var(--ink);}

  .signatures{display:flex;justify-content:space-between;margin-top:50px;}
  .sig-box{width:42%;text-align:center;}
  .sig-label{font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px;}
  .sig-line{border-bottom:1px solid var(--line-strong);height:36px;margin-bottom:4px;}
  .sig-date{font-size:11px;color:var(--muted);}

  .foot{
    margin-top:36px;padding-top:14px;border-top:1px solid var(--line);
    font-size:11.5px;color:var(--muted);text-align:right;
  }
  .foot .stamp{font-family:'JetBrains Mono',monospace;font-size:11px;}

  @media print{
    body{background:#fff;padding:0;}
    .toolbar{display:none;}
    .sheet{box-shadow:none;max-width:100%;border-radius:0;}
  }
  @media (max-width:600px){
    .sheet{padding:30px 22px;}
    .top{flex-direction:column;gap:14px;}
    .parties{flex-direction:column;gap:18px;}
    .summary{width:100%;}
  }
</style>
</head>
<body>

  <div class="toolbar">
    <div class="label">Invoice <b>#{{ $reference }}</b> · {{ $company['name'] }}</div>
    <div class="actions">
      <button class="btn-ghost" onclick="window.print()">Print</button>
      <a class="btn-primary" href="{{ route('invoice.pdf', ['ref' => $reference]) }}" target="_blank" style="text-decoration:none;">Download PDF ⤓</a>
    </div>
  </div>

  <div class="sheet">
    {{-- Top: Title + Company Logo --}}
    <div class="top">
      <h1>Invoice</h1>
      <div class="co-mark">
        @if($company['logo'])
        <img src="{{ $company['logo'] }}" alt="Logo" class="co-logo" onerror="this.style.display='none'">
        @endif
        <div>
          <div class="co-name">{{ $company['name'] }}</div>
          @if($company['slogan'])
          <div class="co-slogan">{{ $company['slogan'] }}</div>
          @endif
        </div>
      </div>
    </div>

    {{-- Meta --}}
    <div class="meta">
      <div class="meta-row"><div class="k">Invoice number</div><div class="v">{{ $reference }}</div></div>
      <div class="meta-row"><div class="k">Date</div><div class="v">{{ $saleDate }}</div></div>
      @if($paymentMethod)
      <div class="meta-row"><div class="k">Payment method</div><div class="v">{{ ucfirst(str_replace('_', ' ', $paymentMethod)) }}</div></div>
      @endif
      <div class="meta-row"><div class="k">Status</div><div class="v">{{ strtoupper($status) }}</div></div>
    </div>

    {{-- Parties: Company + Customer --}}
    <div class="parties">
      <div class="party">
        <b>Seller</b>
        <div class="lines">
          {{ $company['name'] }}<br>
          @if($company['address'])<span class="muted">{{ $company['address'] }}</span><br>@endif
          @if($company['box'])<span class="muted">P.O. Box {{ $company['box'] }}</span><br>@endif
          @if($company['city'])<span class="muted">{{ $company['city'] }}{{ $company['country'] ? ', ' . $company['country'] : '' }}</span><br>@endif
          @if($company['phone'])<span class="muted">Mobile: {{ $company['phone'] }}</span><br>@endif
          @if($company['fax'])<span class="muted">Fax: {{ $company['fax'] }}</span><br>@endif
          @if($company['email'])<span class="muted">Email: {{ $company['email'] }}</span><br>@endif
          @if($company['tin'])<span class="muted">TIN: {{ $company['tin'] }}</span>@endif
        </div>
      </div>
      <div class="party">
        <b>Bill to</b>
        <div class="lines">
          {{ $customer['name'] }}<br>
          @if($customer['address'])<span class="muted">{{ $customer['address'] }}</span><br>@endif
          @if($customer['box'])<span class="muted">P.O. Box {{ $customer['box'] }}</span><br>@endif
          @if($customer['city'])<span class="muted">{{ $customer['city'] }}{{ $customer['country'] ? ', ' . $customer['country'] : '' }}</span><br>@endif
          @if($customer['phone'])<span class="muted">Mobile: {{ $customer['phone'] }}</span><br>@endif
          @if($customer['fax'])<span class="muted">Fax: {{ $customer['fax'] }}</span><br>@endif
          @if($customer['email'])<span class="muted">Email: {{ $customer['email'] }}</span><br>@endif
          @if($customer['tin'])<span class="muted">TIN: {{ $customer['tin'] }}</span>@endif
        </div>
      </div>
    </div>

    {{-- Paid Line --}}
    @php
      $statusClass = strtolower($status) === 'paid' ? 'paid' : (strtolower($status) === 'partial' ? 'partial' : 'unpaid');
      $statusText = strtolower($status) === 'paid' ? number_format($paid, 2) . ' ' . $currency . ' paid on ' . $saleDate
        : (strtolower($status) === 'partial' ? number_format($paid, 2) . ' ' . $currency . ' paid (partial) — Balance: ' . number_format(max(0, $balance), 2) . ' ' . $currency
        : 'Unpaid — ' . number_format($total, 2) . ' ' . $currency . ' due');
    @endphp
    <div class="paid-line {{ $statusClass }}">{{ $statusText }}</div>

    {{-- Items Table --}}
    <table class="items">
      <thead>
        <tr>
          <th>#</th>
          <th>Item</th>
          <th class="c">Qty</th>
          <th class="r">Unit Price</th>
          <th class="r">Disc</th>
          <th class="r">VAT ({{ $taxRate }}%)</th>
          <th class="r">Total</th>
        </tr>
      </thead>
      <tbody>
        @forelse($items as $i => $item)
        @php
          $itemTotal = ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0) - ($item['discount'] ?? 0);
          $itemTax = $taxRate > 0 ? ($itemTotal * $taxRate / 100) : 0;
        @endphp
        <tr>
          <td class="c mono">{{ $i + 1 }}</td>
          <td>
            {{ $item['product_name'] ?? $item['name'] ?? '-' }}
            @if(!empty($item['description']))<br><span class="sub">{{ $item['description'] }}</span>@endif
          </td>
          <td class="c mono">{{ number_format($item['quantity'] ?? 0, 2) }}</td>
          <td class="r mono">{{ number_format($item['unit_price'] ?? 0, 2) }}</td>
          <td class="r mono">{{ number_format($item['discount'] ?? 0, 2) }}</td>
          <td class="r mono">{{ number_format($itemTax, 2) }}</td>
          <td class="r mono">{{ number_format($item['total'] ?? $itemTotal, 2) }}</td>
        </tr>
        @empty
        <tr><td colspan="7" style="padding:20px;text-align:center;color:var(--muted);">No items</td></tr>
        @endforelse
      </tbody>
    </table>

    {{-- Summary --}}
    <div class="summary">
      <div class="summary-row"><span>Subtotal</span><span>{{ number_format($subtotal, 2) }} {{ $currency }}</span></div>
      @if($discount > 0)
      <div class="summary-row"><span>Discount</span><span>-{{ number_format($discount, 2) }} {{ $currency }}</span></div>
      @endif
      <div class="summary-row"><span>VAT ({{ $taxRate }}%)</span><span>{{ number_format($tax, 2) }} {{ $currency }}</span></div>
      <div class="summary-row final"><span>Total</span><span>{{ number_format($total, 2) }} {{ $currency }}</span></div>
      <div class="summary-row"><span>Amount paid</span><span>{{ number_format($paid, 2) }} {{ $currency }}</span></div>
      @if($balance > 0)
      <div class="summary-row balance"><span>Balance due</span><span>{{ number_format($balance, 2) }} {{ $currency }}</span></div>
      @endif
    </div>

    {{-- Payment Info --}}
    @if($paymentMethod)
    <div class="pay-info">Paid via <b>{{ ucfirst(str_replace('_', ' ', $paymentMethod)) }}</b> on {{ $saleDate }}</div>
    @endif

    {{-- Signatures --}}
    <div class="signatures">
      <div class="sig-box">
        <div class="sig-label">Customer Signature</div>
        <div class="sig-line"></div>
        <div class="sig-date">Date: ___________</div>
      </div>
      <div class="sig-box">
        <div class="sig-label">Authorized Signature</div>
        <div class="sig-line"></div>
        <div class="sig-date">Date: ___________</div>
      </div>
    </div>

    {{-- Footer with timestamp --}}
    <div class="foot">
      <span class="stamp">Printed: {{ $nowStr }}</span> · Page 1 of 1
    </div>
  </div>

</body>
</html>
