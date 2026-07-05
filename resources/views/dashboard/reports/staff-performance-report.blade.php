@extends('layouts.dashboard')
@section('page_title', 'Staff Performance Report')

@section('page_styles')
@include('dashboard.reports._styles')
@endsection

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1 rpt-page">

    {{-- Header --}}
    <div class="rpt-header">
        <div>
            <h1 style="margin:0;font-size:1.5rem;font-weight:800;color:#fff;letter-spacing:-0.02em;">Staff Performance Report</h1>
            <p style="margin:0.35rem 0 0;font-size:0.85rem;color:#94a3b8;">{{ $from->format('M d, Y') }} — {{ $to->format('M d, Y') }}</p>
        </div>
        <a href="{{ route('dashboard.reports.staff-performance-report.pdf', ['from_date' => $from->format('Y-m-d'), 'to_date' => $to->format('Y-m-d')]) }}" class="rpt-btn rpt-btn-primary" target="_blank">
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
                <div class="rpt-kpi-val">{{ $summary['total_staff'] }}</div>
                <div class="rpt-kpi-label">Active Staff</div>
            </div>
        </div>
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-green">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ $userCurrency }} {{ number_format($summary['total_revenue'], 0) }}</div>
                <div class="rpt-kpi-label">Total Revenue</div>
            </div>
        </div>
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-indigo">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ $summary['total_sales'] }}</div>
                <div class="rpt-kpi-label">Total Sales</div>
            </div>
        </div>
        <div class="rpt-kpi">
            <div class="rpt-kpi-icon rpt-kpi-icon-red">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:20px;height:20px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div>
                <div class="rpt-kpi-val">{{ $userCurrency }} {{ number_format($summary['avg_per_staff'], 0) }}</div>
                <div class="rpt-kpi-label">Avg Revenue / Staff</div>
            </div>
        </div>
    </div>

    {{-- Staff Performance Table --}}
    <div class="rpt-table-card">
        <div class="rpt-table-header">
            <h3 class="rpt-table-title">Per-Employee Performance</h3>
        </div>
        <div class="tbl-responsive">
            <table class="rpt-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Role</th>
                        <th>Sales</th>
                        <th>Completed</th>
                        <th>Drafts</th>
                        <th>Quotations</th>
                        <th>Revenue</th>
                        <th>Collected</th>
                        <th>Outstanding</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffPerformance as $i => $s)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="font-weight:600;color:#0f172a;">{{ $s['name'] }}</td>
                        <td><span class="rpt-badge rpt-badge-slate">{{ $s['role'] ?? 'staff' }}</span></td>
                        <td>{{ $s['sales_count'] }}</td>
                        <td>{{ $s['completed_sales'] }}</td>
                        <td>{{ $s['draft_sales'] }}</td>
                        <td>{{ $s['quotations'] }}</td>
                        <td style="font-weight:700;">{{ $userCurrency }} {{ number_format($s['total_revenue'], 0) }}</td>
                        <td><span class="rpt-badge rpt-badge-green">{{ $userCurrency }} {{ number_format($s['total_collected'], 0) }}</span></td>
                        <td>
                            @if($s['outstanding'] > 0)
                                <span class="rpt-badge rpt-badge-red">{{ $userCurrency }} {{ number_format($s['outstanding'], 0) }}</span>
                            @else
                                <span class="rpt-badge rpt-badge-slate">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="rpt-empty">No staff performance data in this period</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
