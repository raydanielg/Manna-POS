@extends('layouts.dashboard')
@section('page_title', __('app.customer_reports'))

@section('page_styles')
@include('dashboard.reports._styles')
@endsection

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1 rpt-page">

    {{-- Header --}}
    <div class="rpt-header">
        <div>
            <h1 style="margin:0;font-size:1.5rem;font-weight:800;color:#fff;letter-spacing:-0.02em;">Customer Report</h1>
            <p style="margin:0.35rem 0 0;font-size:0.85rem;color:#94a3b8;">{{ $from->format('M d, Y') }} — {{ $to->format('M d, Y') }}</p>
        </div>
        <a href="{{ route('dashboard.reports.customer-report.pdf', ['from_date' => $from->format('Y-m-d'), 'to_date' => $to->format('Y-m-d')]) }}" class="rpt-btn rpt-btn-primary" target="_blank">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Download PDF
        </a>
    </div>

    {{-- Date Filter --}}
    <form method="GET" class="rpt-filter" style="margin-bottom:1.5rem;">
        <input type="date" name="from_date" value="{{ $from->format('Y-m-d') }}" class="form-control" style="width:auto;">
        <input type="date" name="to_date" value="{{ $to->format('Y-m-d') }}" class="form-control" style="width:auto;">
        <button type="submit" class="rpt-btn rpt-btn-primary">Apply</button>
    </form>

    {{-- KPIs --}}
    <div class="rpt-kpis rpt-kpis-cols-4">
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-blue">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ number_format($summary['total_customers']) }}</div>
                <div class="rpt-kpi-label">Total Customers</div>
            </div>
        </div>
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-green">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ number_format($summary['new_customers']) }}</div>
                <div class="rpt-kpi-label">New This Period</div>
            </div>
        </div>
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-indigo">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ $userCurrency }} {{ number_format($summary['total_revenue'], 0) }}</div>
                <div class="rpt-kpi-label">Revenue from Top 20</div>
            </div>
        </div>
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-red">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ $userCurrency }} {{ number_format($summary['total_outstanding'], 0) }}</div>
                <div class="rpt-kpi-label">Outstanding Debt ({{ $summary['debtors_count'] }})</div>
            </div>
        </div>
    </div>

    {{-- Top Customers Table --}}
    <div class="rpt-table-card" style="margin-bottom:1.5rem;">
        <div class="rpt-table-header">
            <h3 class="rpt-table-title">Top Customers by Revenue</h3>
        </div>
        <div class="tbl-responsive">
            <table class="rpt-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Sales Count</th>
                        <th>Total Spent</th>
                        <th>Paid</th>
                        <th>Outstanding</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topCustomers as $i => $c)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="font-weight:600;color:#0f172a;">{{ $c->name }}</td>
                        <td>{{ $c->phone ?: '—' }}</td>
                        <td>{{ $c->sales_count }}</td>
                        <td style="font-weight:700;">{{ $userCurrency }} {{ number_format($c->total_spent, 0) }}</td>
                        <td><span class="rpt-badge rpt-badge-green">{{ $userCurrency }} {{ number_format($c->total_paid, 0) }}</span></td>
                        <td>
                            @if($c->outstanding > 0)
                                <span class="rpt-badge rpt-badge-red">{{ $userCurrency }} {{ number_format($c->outstanding, 0) }}</span>
                            @else
                                <span class="rpt-badge rpt-badge-slate">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="rpt-empty">No customer sales in this period</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Outstanding Debts Table --}}
    <div class="rpt-table-card" style="margin-bottom:1.5rem;">
        <div class="rpt-table-header">
            <h3 class="rpt-table-title">Customers with Outstanding Debt</h3>
        </div>
        <div class="tbl-responsive">
            <table class="rpt-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Balance Due</th>
                        <th>Credit Limit</th>
                        <th>Utilization</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($debtors as $i => $d)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="font-weight:600;color:#0f172a;">{{ $d->name }}</td>
                        <td>{{ $d->phone ?: '—' }}</td>
                        <td>{{ $d->email ?: '—' }}</td>
                        <td style="font-weight:700;color:#dc2626;">{{ $userCurrency }} {{ number_format($d->balance, 0) }}</td>
                        <td>{{ $d->credit_limit > 0 ? $userCurrency . ' ' . number_format($d->credit_limit, 0) : 'Unlimited' }}</td>
                        <td>
                            @if($d->credit_limit > 0)
                                @php $pct = min(100, round($d->balance / $d->credit_limit * 100)); @endphp
                                <div class="rpt-bar-bg" style="width:100px;">
                                    <div class="rpt-bar-fill" style="width:{{ $pct }}%;background:{{ $pct > 80 ? '#ef4444' : ($pct > 50 ? '#f59e0b' : '#10b981') }};"></div>
                                </div>
                                <span style="font-size:0.72rem;color:#64748b;margin-left:0.4rem;">{{ $pct }}%</span>
                            @else
                                <span class="rpt-badge rpt-badge-slate">N/A</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="rpt-empty">No outstanding debts — all customers are settled</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Customer Group Distribution --}}
    <div class="rpt-table-card">
        <div class="rpt-table-header">
            <h3 class="rpt-table-title">Customer Group Distribution</h3>
        </div>
        <div class="tbl-responsive">
            <table class="rpt-table">
                <thead>
                    <tr>
                        <th>Group</th>
                        <th>Customer Count</th>
                        <th>Distribution</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalGrouped = $groupDistribution->sum('count') ?: 1; @endphp
                    @forelse($groupDistribution as $g)
                    <tr>
                        <td style="font-weight:600;color:#0f172a;">{{ $g->group_name ?: 'Ungrouped' }}</td>
                        <td>{{ $g->count }}</td>
                        <td>
                            <div class="rpt-bar-bg" style="width:200px;">
                                <div class="rpt-bar-fill" style="width:{{ round($g->count / $totalGrouped * 100) }}%;"></div>
                            </div>
                            <span style="font-size:0.72rem;color:#64748b;margin-left:0.4rem;">{{ round($g->count / $totalGrouped * 100) }}%</span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="rpt-empty">No customer groups data</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
