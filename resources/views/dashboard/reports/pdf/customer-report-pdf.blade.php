<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: sans-serif; font-size: 12px; color: #1e293b; margin: 0; padding: 20px; }
.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #2563eb; padding-bottom: 10px; }
.header h1 { margin: 0; font-size: 20px; color: #0f172a; }
.header p { margin: 4px 0 0; color: #64748b; font-size: 11px; }
.section { margin-bottom: 20px; }
.section h2 { font-size: 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px; }
table { width: 100%; border-collapse: collapse; }
th { background: #f1f5f9; padding: 6px 8px; text-align: left; font-size: 10px; text-transform: uppercase; color: #64748b; }
td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; }
.kpis { display: flex; gap: 15px; margin-bottom: 20px; }
.kpi { flex: 1; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; }
.kpi-label { font-size: 9px; color: #94a3b8; text-transform: uppercase; }
.kpi-val { font-size: 16px; font-weight: 700; color: #0f172a; }
.text-right { text-align: right; }
.text-danger { color: #dc2626; font-weight: 600; }
.text-success { color: #16a34a; }
</style>
</head>
<body>
<div class="header">
    <h1>Customer Report</h1>
    <p>{{ $from->format('M d, Y') }} — {{ $to->format('M d, Y') }}</p>
</div>

<div class="kpis">
    <div class="kpi"><div class="kpi-label">Total Customers</div><div class="kpi-val">{{ number_format($summary['total_customers']) }}</div></div>
    <div class="kpi"><div class="kpi-label">New This Period</div><div class="kpi-val">{{ number_format($summary['new_customers']) }}</div></div>
    <div class="kpi"><div class="kpi-label">Revenue (Top 20)</div><div class="kpi-val">{{ $userCurrency }} {{ number_format($summary['total_revenue'], 0) }}</div></div>
    <div class="kpi"><div class="kpi-label">Outstanding Debt</div><div class="kpi-val">{{ $userCurrency }} {{ number_format($summary['total_outstanding'], 0) }}</div></div>
</div>

<div class="section">
    <h2>Top Customers by Revenue</h2>
    <table>
        <thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Sales</th><th>Total Spent</th><th>Paid</th><th>Outstanding</th></tr></thead>
        <tbody>
            @forelse($topCustomers as $i => $c)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $c->name }}</td>
                <td>{{ $c->phone ?: '—' }}</td>
                <td>{{ $c->sales_count }}</td>
                <td class="text-right">{{ $userCurrency }} {{ number_format($c->total_spent, 0) }}</td>
                <td class="text-right text-success">{{ $userCurrency }} {{ number_format($c->total_paid, 0) }}</td>
                <td class="text-right {{ $c->outstanding > 0 ? 'text-danger' : '' }}">{{ $userCurrency }} {{ number_format($c->outstanding, 0) }}</td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;padding:20px;color:#94a3b8;">No data</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="section">
    <h2>Customers with Outstanding Debt</h2>
    <table>
        <thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Balance Due</th><th>Credit Limit</th></tr></thead>
        <tbody>
            @forelse($debtors as $i => $d)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $d->name }}</td>
                <td>{{ $d->phone ?: '—' }}</td>
                <td class="text-right text-danger">{{ $userCurrency }} {{ number_format($d->balance, 0) }}</td>
                <td class="text-right">{{ $d->credit_limit > 0 ? $userCurrency . ' ' . number_format($d->credit_limit, 0) : 'Unlimited' }}</td>
            </tr>
            @empty
            <tr><td colspan="5" style="text-align:center;padding:20px;color:#94a3b8;">No outstanding debts</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
