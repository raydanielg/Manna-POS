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
.text-danger { color: #dc2626; }
.text-success { color: #16a34a; }
</style>
</head>
<body>
<div class="header">
    <h1>Staff Performance Report</h1>
    <p>{{ $from->format('M d, Y') }} — {{ $to->format('M d, Y') }}</p>
</div>

<div class="kpis">
    <div class="kpi"><div class="kpi-label">Active Staff</div><div class="kpi-val">{{ $summary['total_staff'] }}</div></div>
    <div class="kpi"><div class="kpi-label">Total Revenue</div><div class="kpi-val">{{ $userCurrency }} {{ number_format($summary['total_revenue'], 0) }}</div></div>
    <div class="kpi"><div class="kpi-label">Total Sales</div><div class="kpi-val">{{ $summary['total_sales'] }}</div></div>
    <div class="kpi"><div class="kpi-label">Avg / Staff</div><div class="kpi-val">{{ $userCurrency }} {{ number_format($summary['avg_per_staff'] ?? 0, 0) }}</div></div>
</div>

<div class="section">
    <h2>Per-Employee Performance</h2>
    <table>
        <thead><tr><th>#</th><th>Employee</th><th>Role</th><th>Sales</th><th>Revenue</th><th>Collected</th><th>Outstanding</th></tr></thead>
        <tbody>
            @forelse($staffPerformance as $i => $s)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $s['name'] }}</td>
                <td>{{ $s['role'] ?? 'staff' }}</td>
                <td>{{ $s['sales_count'] }}</td>
                <td class="text-right">{{ $userCurrency }} {{ number_format($s['total_revenue'], 0) }}</td>
                <td class="text-right text-success">{{ $userCurrency }} {{ number_format($s['total_collected'], 0) }}</td>
                <td class="text-right {{ $s['outstanding'] > 0 ? 'text-danger' : '' }}">{{ $userCurrency }} {{ number_format($s['outstanding'], 0) }}</td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;padding:20px;color:#94a3b8;">No data</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
