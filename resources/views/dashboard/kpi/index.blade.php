@extends('layouts.dashboard')
@section('page_title', __('app.kpi'))

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1">

    {{-- Header --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#0f172a;letter-spacing:-0.02em;margin:0;">KPI Management</h1>
            <p style="font-size:0.85rem;color:#64748b;margin:0.3rem 0 0;">Set and track KPIs per employee and branch</p>
        </div>
        <button class="btn btn-primary" onclick="openKpiModal()">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add KPI
        </button>
    </div>

    {{-- Summary KPIs --}}
    <div class="kpi-grid" id="kpi-summary-cards">
        <div class="kpi-card"><div class="kpi-icon" style="background:#eff6ff;"><svg fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></div><div><div class="kpi-val" id="sum-total">—</div><div class="kpi-label">Total KPIs</div></div></div>
        <div class="kpi-card"><div class="kpi-icon" style="background:#f0fdf4;"><svg fill="none" stroke="#16a34a" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div><div><div class="kpi-val" id="sum-achieved" style="color:#16a34a;">—</div><div class="kpi-label">Achieved</div></div></div>
        <div class="kpi-card"><div class="kpi-icon" style="background:#eff6ff;"><svg fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg></div><div><div class="kpi-val" id="sum-ontrack" style="color:#2563eb;">—</div><div class="kpi-label">On Track</div></div></div>
        <div class="kpi-card"><div class="kpi-icon" style="background:#fef9c3;"><svg fill="none" stroke="#ca8a04" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg></div><div><div class="kpi-val" id="sum-atrisk" style="color:#ca8a04;">—</div><div class="kpi-label">At Risk</div></div></div>
        <div class="kpi-card"><div class="kpi-icon" style="background:#fef2f2;"><svg fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></div><div><div class="kpi-val" id="sum-missed" style="color:#dc2626;">—</div><div class="kpi-label">Missed</div></div></div>
    </div>

    {{-- Tab Navigation --}}
    <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;border-bottom:1px solid #e9edf5;">
        <button class="tab-btn active" data-tab="all" onclick="switchTab('all')">All KPIs</button>
        <button class="tab-btn" data-tab="employee" onclick="switchTab('employee')">By Employee</button>
        <button class="tab-btn" data-tab="branch" onclick="switchTab('branch')">By Branch</button>
    </div>
    <style>
        .tab-btn { padding:0.6rem 1.2rem; font-size:0.82rem; font-weight:600; color:#64748b; border:none; background:none; cursor:pointer; border-bottom:2px solid transparent; transition:all 0.15s; }
        .tab-btn:hover { color:#0f172a; }
        .tab-btn.active { color:#2563eb; border-bottom-color:#2563eb; }
        .tab-content { display:none; }
        .tab-content.active { display:block; }
    </style>

    {{-- Tab: All KPIs --}}
    <div class="tab-content active" id="tab-all">
        <div class="page-card" style="margin-bottom:1rem;">
            <div class="card-body" style="padding:1rem 1.5rem;">
                <div class="filters-row">
                    <select id="filter-user" class="form-control" style="width:180px;"><option value="">All Employees</option></select>
                    <select id="filter-status" class="form-control" style="width:140px;"><option value="">All Status</option><option value="pending">Pending</option><option value="on_track">On Track</option><option value="at_risk">At Risk</option><option value="achieved">Achieved</option><option value="missed">Missed</option></select>
                    <select id="filter-period" class="form-control" style="width:140px;"><option value="">All Periods</option><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="yearly">Yearly</option></select>
                    <button class="btn btn-secondary btn-sm" onclick="clearFilters()">Clear</button>
                </div>
            </div>
        </div>
        <div class="page-card">
            <div class="card-header"><div class="card-title">KPI Records</div><div id="page-info" style="font-size:0.78rem;color:#94a3b8;"></div></div>
            <div class="tbl-responsive">
                <table class="tbl">
                    <thead><tr><th>Employee</th><th>Metric</th><th>Target</th><th>Actual</th><th>Progress</th><th>Period</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody id="kpi-body"><tr><td colspan="8" class="tbl-empty">Loading...</td></tr></tbody>
                </table>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
                <div id="page-info-bottom" style="font-size:0.78rem;color:#94a3b8;"></div>
                <div style="display:flex;gap:0.5rem;"><button class="btn btn-secondary btn-sm" id="prev-btn" onclick="changePage(-1)">Prev</button><button class="btn btn-secondary btn-sm" id="next-btn" onclick="changePage(1)">Next</button></div>
            </div>
        </div>
    </div>

    {{-- Tab: By Employee --}}
    <div class="tab-content" id="tab-employee">
        <div class="page-card"><div class="card-header"><div class="card-title">KPI Summary by Employee</div></div>
            <div class="tbl-responsive"><table class="tbl"><thead><tr><th>Employee</th><th>Role</th><th>Total</th><th>Achieved</th><th>On Track</th><th>At Risk</th><th>Missed</th><th>Avg Progress</th></tr></thead><tbody id="emp-body"><tr><td colspan="8" class="tbl-empty">Loading...</td></tr></tbody></table></div>
        </div>
    </div>

    {{-- Tab: By Branch --}}
    <div class="tab-content" id="tab-branch">
        <div class="page-card"><div class="card-header"><div class="card-title">KPI Summary by Branch</div></div>
            <div class="tbl-responsive"><table class="tbl"><thead><tr><th>Branch</th><th>Total</th><th>Achieved</th><th>On Track</th><th>At Risk</th><th>Missed</th></tr></thead><tbody id="branch-body"><tr><td colspan="6" class="tbl-empty">Loading...</td></tr></tbody></table></div>
        </div>
    </div>
</div>

{{-- KPI Modal --}}
<div class="modal-overlay" id="kpi-modal">
    <div class="modal">
        <div class="modal-header"><div class="modal-title" id="kpi-modal-title">Add KPI</div><button class="modal-close" onclick="closeKpiModal()"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></div>
        <form id="kpi-form" onsubmit="submitKpi(event)">
            <div class="modal-body">
                <input type="hidden" id="kpi-id">
                <div class="form-group"><label class="form-label">Employee *</label><select id="kpi-user" class="form-control" required><option value="">Select employee...</option></select></div>
                <div class="form-group"><label class="form-label">Branch (optional)</label><select id="kpi-location" class="form-control"><option value="">— None —</option></select></div>
                <div class="form-group"><label class="form-label">Metric Name *</label><input type="text" id="kpi-metric" class="form-control" placeholder="e.g. Monthly Sales Revenue, Customer Satisfaction" required></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Target Value *</label><input type="number" id="kpi-target" class="form-control" step="0.01" min="0.01" required></div>
                    <div class="form-group"><label class="form-label">Actual Value</label><input type="number" id="kpi-actual" class="form-control" step="0.01" min="0" value="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Period Type *</label><select id="kpi-period-type" class="form-control" required><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly" selected>Monthly</option><option value="quarterly">Quarterly</option><option value="yearly">Yearly</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Period Start *</label><input type="date" id="kpi-start" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Period End *</label><input type="date" id="kpi-end" class="form-control" required></div>
                </div>
                <div class="form-group"><label class="form-label">Notes</label><textarea id="kpi-notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeKpiModal()">Cancel</button><button type="submit" class="btn btn-primary">Save KPI</button></div>
        </form>
    </div>
</div>

<script>
let currentPage = 1, lastPage = 1;
const fmt = v => Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-GB', { day:'2-digit', month:'short', year:'numeric' }) : '—';

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');
    if (tab === 'employee') loadByEmployee();
    if (tab === 'branch') loadByBranch();
}

async function loadSummary() {
    try {
        const res = await fetch('/api/dashboard/employee-kpis/summary', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const s = data.summary || {};
        document.getElementById('sum-total').textContent = s.total || 0;
        document.getElementById('sum-achieved').textContent = s.achieved || 0;
        document.getElementById('sum-ontrack').textContent = s.on_track || 0;
        document.getElementById('sum-atrisk').textContent = s.at_risk || 0;
        document.getElementById('sum-missed').textContent = s.missed || 0;
    } catch (e) { console.error(e); }
}

async function loadKpis(page = 1) {
    currentPage = page;
    const params = new URLSearchParams({ page, per_page: 15 });
    const user = document.getElementById('filter-user').value;
    const status = document.getElementById('filter-status').value;
    const period = document.getElementById('filter-period').value;
    if (user) params.set('user_id', user);
    if (status) params.set('status', status);
    if (period) params.set('period_type', period);

    try {
        const res = await fetch('/api/dashboard/employee-kpis?' + params, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        lastPage = data.last_page || 1;
        const tbody = document.getElementById('kpi-body');
        if (!data.data?.length) { tbody.innerHTML = '<tr><td colspan="8" class="tbl-empty">No KPIs found</td></tr>'; }
        else {
            tbody.innerHTML = data.data.map(k => {
                const pct = k.target_value > 0 ? Math.min(100, Math.round(k.actual_value / k.target_value * 100)) : 0;
                const barColor = pct >= 100 ? '#10b981' : pct >= 75 ? '#2563eb' : pct >= 50 ? '#f59e0b' : '#ef4444';
                const statusBadge = {
                    pending: '<span class="badge badge-gray">Pending</span>',
                    on_track: '<span class="badge badge-info">On Track</span>',
                    at_risk: '<span class="badge badge-warning">At Risk</span>',
                    achieved: '<span class="badge badge-success">Achieved</span>',
                    missed: '<span class="badge badge-danger">Missed</span>',
                }[k.status] || k.status;
                return `<tr>
                    <td style="font-weight:600;color:#0f172a;">${k.user?.name || '—'}<div style="font-size:0.72rem;color:#94a3b8;">${k.user?.role || ''}</div></td>
                    <td>${k.metric_name}</td>
                    <td style="font-weight:600;">${fmt(k.target_value)}</td>
                    <td>${fmt(k.actual_value)}</td>
                    <td><div style="display:flex;align-items:center;gap:0.4rem;"><div style="width:80px;height:6px;background:#f1f5f9;border-radius:3px;"><div style="width:${pct}%;height:100%;background:${barColor};border-radius:3px;"></div></div><span style="font-size:0.72rem;color:#64748b;">${pct}%</span></div></td>
                    <td><span style="font-size:0.72rem;color:#64748b;">${k.period_type}</span><div style="font-size:0.68rem;color:#94a3b8;">${fmtDate(k.period_start)} - ${fmtDate(k.period_end)}</div></td>
                    <td>${statusBadge}</td>
                    <td><button class="btn btn-edit btn-sm" onclick="editKpi(${k.id})">Edit</button><button class="btn btn-delete btn-sm" onclick="deleteKpi(${k.id})">Del</button></td>
                </tr>`;
            }).join('');
        }
        document.getElementById('page-info-bottom').textContent = `Page ${data.current_page || 1} of ${lastPage}`;
        document.getElementById('prev-btn').disabled = currentPage <= 1;
        document.getElementById('next-btn').disabled = currentPage >= lastPage;
    } catch (e) { console.error(e); }
}

function changePage(dir) { const n = currentPage + dir; if (n >= 1 && n <= lastPage) loadKpis(n); }
function clearFilters() { document.getElementById('filter-user').value=''; document.getElementById('filter-status').value=''; document.getElementById('filter-period').value=''; loadKpis(1); }

async function loadByEmployee() {
    try {
        const res = await fetch('/api/dashboard/employee-kpis/summary', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const tbody = document.getElementById('emp-body');
        const emp = data.byEmployee || [];
        if (!emp.length) { tbody.innerHTML = '<tr><td colspan="8" class="tbl-empty">No data</td></tr>'; return; }
        tbody.innerHTML = emp.map(e => `<tr>
            <td style="font-weight:600;color:#0f172a;">${e.name}</td><td>${e.role || '—'}</td><td>${e.total}</td><td style="color:#16a34a;font-weight:600;">${e.achieved}</td><td style="color:#2563eb;">${e.on_track}</td><td style="color:#ca8a04;">${e.at_risk}</td><td style="color:#dc2626;">${e.missed}</td>
            <td><div style="display:flex;align-items:center;gap:0.4rem;"><div style="width:80px;height:6px;background:#f1f5f9;border-radius:3px;"><div style="width:${Math.round(e.avg_progress||0)}%;height:100%;background:#2563eb;border-radius:3px;"></div></div><span style="font-size:0.72rem;color:#64748b;">${Math.round(e.avg_progress||0)}%</span></div></td>
        </tr>`).join('');
    } catch (e) { console.error(e); }
}

async function loadByBranch() {
    try {
        const res = await fetch('/api/dashboard/employee-kpis/summary', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const tbody = document.getElementById('branch-body');
        const br = data.byBranch || [];
        if (!br.length) { tbody.innerHTML = '<tr><td colspan="6" class="tbl-empty">No branch KPIs</td></tr>'; return; }
        tbody.innerHTML = br.map(b => `<tr>
            <td style="font-weight:600;color:#0f172a;">${b.name}</td><td>${b.total}</td><td style="color:#16a34a;font-weight:600;">${b.achieved}</td><td style="color:#2563eb;">${b.on_track}</td><td style="color:#ca8a04;">${b.at_risk}</td><td style="color:#dc2626;">${b.missed}</td>
        </tr>`).join('');
    } catch (e) { console.error(e); }
}

async function loadStaff() {
    try {
        const bizId = window.__BIZ_ID || null;
        const res = await fetch('/api/dashboard/staff', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        const staff = Array.isArray(data) ? data : (data.data || []);
        const sel = document.getElementById('kpi-user');
        const filterSel = document.getElementById('filter-user');
        staff.forEach(s => {
            sel.innerHTML += `<option value="${s.id}">${s.name} (${s.role || 'staff'})</option>`;
            filterSel.innerHTML += `<option value="${s.id}">${s.name}</option>`;
        });
    } catch (e) { /* staff API may not exist */ }
}

async function loadLocations() {
    try {
        const res = await fetch('/api/dashboard/business-locations', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        const items = Array.isArray(data) ? data : (data.data || []);
        const sel = document.getElementById('kpi-location');
        items.forEach(l => sel.innerHTML += `<option value="${l.id}">${l.name}</option>`);
    } catch (e) { /* skip */ }
}

function openKpiModal() {
    document.getElementById('kpi-form').reset();
    document.getElementById('kpi-id').value = '';
    document.getElementById('kpi-modal-title').textContent = 'Add KPI';
    const now = new Date(), end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    document.getElementById('kpi-start').value = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
    document.getElementById('kpi-end').value = end.toISOString().split('T')[0];
    document.getElementById('kpi-modal').classList.add('open');
}
function closeKpiModal() { document.getElementById('kpi-modal').classList.remove('open'); }

async function editKpi(id) {
    try {
        const res = await fetch(`/api/dashboard/employee-kpis/${id}`, { headers: { 'Accept': 'application/json' } });
        const k = await res.json();
        document.getElementById('kpi-id').value = k.id;
        document.getElementById('kpi-user').value = k.user_id;
        document.getElementById('kpi-location').value = k.business_location_id || '';
        document.getElementById('kpi-metric').value = k.metric_name;
        document.getElementById('kpi-target').value = k.target_value;
        document.getElementById('kpi-actual').value = k.actual_value;
        document.getElementById('kpi-period-type').value = k.period_type;
        document.getElementById('kpi-start').value = k.period_start;
        document.getElementById('kpi-end').value = k.period_end;
        document.getElementById('kpi-notes').value = k.notes || '';
        document.getElementById('kpi-modal-title').textContent = 'Edit KPI';
        document.getElementById('kpi-modal').classList.add('open');
    } catch (e) { Swal.fire({ icon:'error', title:'Failed to load' }); }
}

async function submitKpi(e) {
    e.preventDefault();
    const id = document.getElementById('kpi-id').value;
    const payload = {
        user_id: document.getElementById('kpi-user').value,
        business_location_id: document.getElementById('kpi-location').value || null,
        metric_name: document.getElementById('kpi-metric').value,
        target_value: document.getElementById('kpi-target').value,
        actual_value: document.getElementById('kpi-actual').value || 0,
        period_type: document.getElementById('kpi-period-type').value,
        period_start: document.getElementById('kpi-start').value,
        period_end: document.getElementById('kpi-end').value,
        notes: document.getElementById('kpi-notes').value,
    };
    const url = id ? `/api/dashboard/employee-kpis/${id}` : '/api/dashboard/employee-kpis';
    const method = id ? 'PUT' : 'POST';
    try {
        const res = await fetch(url, { method, headers: { 'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(payload) });
        const data = await res.json();
        if (res.ok) { Swal.fire({ icon:'success', title: id?'KPI updated':'KPI created', timer:2000, showConfirmButton:false }); closeKpiModal(); loadKpis(currentPage); loadSummary(); }
        else { Swal.fire({ icon:'error', title:'Error', text: JSON.stringify(data.errors||data.message||'Unknown') }); }
    } catch (e) { Swal.fire({ icon:'error', title:'Network error' }); }
}

async function deleteKpi(id) {
    const r = await Swal.fire({ icon:'warning', title:'Delete this KPI?', showCancelButton:true, confirmButtonText:'Delete', confirmButtonColor:'#ef4444' });
    if (!r.isConfirmed) return;
    try { await fetch(`/api/dashboard/employee-kpis/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } }); Swal.fire({ icon:'success', title:'Deleted', timer:1500, showConfirmButton:false }); loadKpis(currentPage); loadSummary(); }
    catch (e) { Swal.fire({ icon:'error', title:'Failed' }); }
}

document.getElementById('filter-user').addEventListener('change', () => loadKpis(1));
document.getElementById('filter-status').addEventListener('change', () => loadKpis(1));
document.getElementById('filter-period').addEventListener('change', () => loadKpis(1));

loadSummary(); loadKpis(1); loadStaff(); loadLocations();
</script>
@endsection
