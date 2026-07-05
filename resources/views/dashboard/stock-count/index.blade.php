@extends('layouts.dashboard')
@section('page_title', __('app.stock_levels'))

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1">

    {{-- Header --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#0f172a;letter-spacing:-0.02em;margin:0;">Stock Count & Position</h1>
            <p style="font-size:0.85rem;color:#64748b;margin:0.3rem 0 0;">Count stock by category, by location, and record physical quantities</p>
        </div>
        <button class="btn btn-primary" onclick="openCountModal()">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New Stock Count
        </button>
    </div>

    {{-- Tab Navigation --}}
    <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;border-bottom:1px solid #e9edf5;">
        <button class="tab-btn active" data-tab="counts" onclick="switchTab('counts')">Stock Counts</button>
        <button class="tab-btn" data-tab="category" onclick="switchTab('category')">Count by Category</button>
        <button class="tab-btn" data-tab="location" onclick="switchTab('location')">Count by Location</button>
    </div>
    <style>
        .tab-btn { padding:0.6rem 1.2rem; font-size:0.82rem; font-weight:600; color:#64748b; border:none; background:none; cursor:pointer; border-bottom:2px solid transparent; transition:all 0.15s; }
        .tab-btn:hover { color:#0f172a; }
        .tab-btn.active { color:#2563eb; border-bottom-color:#2563eb; }
        .tab-content { display:none; }
        .tab-content.active { display:block; }
    </style>

    {{-- Tab: Stock Counts --}}
    <div class="tab-content active" id="tab-counts">
        <div class="page-card">
            <div class="card-header">
                <div class="card-title">Stock Count Sessions</div>
            </div>
            <div class="tbl-responsive">
                <table class="tbl">
                    <thead>
                        <tr><th>Reference</th><th>Date</th><th>Location</th><th>Items</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="counts-body">
                        <tr><td colspan="6" class="tbl-empty">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tab: Count by Category --}}
    <div class="tab-content" id="tab-category">
        <div class="page-card">
            <div class="card-header"><div class="card-title">Stock Distribution by Category</div></div>
            <div class="tbl-responsive">
                <table class="tbl">
                    <thead><tr><th>Category</th><th>Products</th><th>Total Stock Qty</th><th>Stock Value</th></tr></thead>
                    <tbody id="category-body">
                        <tr><td colspan="4" class="tbl-empty">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tab: Count by Location --}}
    <div class="tab-content" id="tab-location">
        <div class="page-card">
            <div class="card-header"><div class="card-title">Stock Distribution by Location</div></div>
            <div class="tbl-responsive">
                <table class="tbl">
                    <thead><tr><th>Location</th><th>Products</th><th>Total Stock Qty</th><th>Stock Value</th></tr></thead>
                    <tbody id="location-body">
                        <tr><td colspan="4" class="tbl-empty">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- New Count Modal --}}
<div class="modal-overlay" id="count-modal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">New Stock Count</div>
            <button class="modal-close" onclick="closeCountModal()">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="count-form" onsubmit="submitCount(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Location (optional)</label>
                    <select id="count-location" class="form-control">
                        <option value="">— All Locations —</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Count Date *</label>
                    <input type="date" id="count-date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Filter by Category (optional)</label>
                    <select id="count-category" class="form-control">
                        <option value="">— All Categories —</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea id="count-notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeCountModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Start Count</button>
            </div>
        </form>
    </div>
</div>

{{-- Count Detail Modal --}}
<div class="modal-overlay" id="detail-modal">
    <div class="modal modal-xl">
        <div class="modal-header">
            <div class="modal-title" id="detail-title">Stock Count Details</div>
            <button class="modal-close" onclick="closeDetailModal()">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body" style="max-height:75vh;">
            <div id="detail-summary" style="display:flex;gap:1rem;margin-bottom:1rem;flex-wrap:wrap;"></div>
            <div class="tbl-responsive">
                <table class="tbl">
                    <thead>
                        <tr><th>Product</th><th>SKU</th><th>System Qty</th><th>Physical Qty</th><th>Variance</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="detail-body"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDetailModal()">Close</button>
            <button type="button" class="btn btn-success" id="complete-btn" onclick="completeCount()">Complete & Update Stock</button>
        </div>
    </div>
</div>

<script>
const fmt = v => {
    const cur = window.__USER_CURRENCY || 'TZS';
    return cur + ' ' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
};
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');
    if (tab === 'category') loadByCategory();
    if (tab === 'location') loadByLocation();
}

async function loadCounts() {
    try {
        const res = await fetch('/api/dashboard/stock-counts', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const tbody = document.getElementById('counts-body');
        const counts = data.data || data;
        if (!counts.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="tbl-empty">No stock counts yet</td></tr>';
            return;
        }
        tbody.innerHTML = counts.map(c => {
            const statusBadge = {
                draft: '<span class="badge badge-gray">Draft</span>',
                in_progress: '<span class="badge badge-warning">In Progress</span>',
                completed: '<span class="badge badge-success">Completed</span>',
                cancelled: '<span class="badge badge-danger">Cancelled</span>',
            }[c.status] || c.status;
            const counted = c.items?.filter(i => i.physical_qty !== null).length || 0;
            return `<tr>
                <td style="font-weight:600;color:#0f172a;">${c.reference}</td>
                <td>${fmtDate(c.count_date)}</td>
                <td>${c.location?.name || 'All'}</td>
                <td>${counted}/${c.items?.length || 0}</td>
                <td>${statusBadge}</td>
                <td>
                    <button class="btn btn-view btn-sm" onclick="viewCount(${c.id})">View</button>
                    ${c.status !== 'completed' ? `<button class="btn btn-delete btn-sm" onclick="deleteCount(${c.id})">Delete</button>` : ''}
                </td>
            </tr>`;
        }).join('');
    } catch (e) { console.error(e); }
}

async function loadByCategory() {
    try {
        const res = await fetch('/api/dashboard/stock-counts/by-category', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const tbody = document.getElementById('category-body');
        if (!data.length) { tbody.innerHTML = '<tr><td colspan="4" class="tbl-empty">No data</td></tr>'; return; }
        tbody.innerHTML = data.map(c => `<tr>
            <td style="font-weight:600;color:#0f172a;">${c.name}</td>
            <td>${c.product_count}</td>
            <td>${Number(c.total_stock).toLocaleString()}</td>
            <td style="font-weight:700;">${fmt(c.stock_value)}</td>
        </tr>`).join('');
    } catch (e) { console.error(e); }
}

async function loadByLocation() {
    try {
        const res = await fetch('/api/dashboard/stock-counts/by-location', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const tbody = document.getElementById('location-body');
        if (!data.length) { tbody.innerHTML = '<tr><td colspan="4" class="tbl-empty">No locations</td></tr>'; return; }
        tbody.innerHTML = data.map(l => `<tr>
            <td style="font-weight:600;color:#0f172a;">${l.name}</td>
            <td>${l.product_count}</td>
            <td>${Number(l.total_stock).toLocaleString()}</td>
            <td style="font-weight:700;">${fmt(l.stock_value)}</td>
        </tr>`).join('');
    } catch (e) { console.error(e); }
}

async function loadLocations() {
    try {
        const res = await fetch('/api/dashboard/business-locations', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const sel = document.getElementById('count-location');
        const items = Array.isArray(data) ? data : (data.data || []);
        items.forEach(l => sel.innerHTML += `<option value="${l.id}">${l.name}</option>`);
    } catch (e) { /* no locations API — skip */ }
}

async function loadCategories() {
    try {
        const res = await fetch('/api/dashboard/categories', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const sel = document.getElementById('count-category');
        const items = Array.isArray(data) ? data : (data.data || []);
        items.forEach(c => sel.innerHTML += `<option value="${c.id}">${c.name}</option>`);
    } catch (e) { /* skip */ }
}

function openCountModal() {
    document.getElementById('count-form').reset();
    document.getElementById('count-date').value = new Date().toISOString().split('T')[0];
    document.getElementById('count-modal').classList.add('open');
}
function closeCountModal() { document.getElementById('count-modal').classList.remove('open'); }

async function submitCount(e) {
    e.preventDefault();
    const payload = {
        count_date:  document.getElementById('count-date').value,
        notes:       document.getElementById('count-notes').value,
        category_id: document.getElementById('count-category').value || null,
    };
    const loc = document.getElementById('count-location').value;
    if (loc) payload.business_location_id = loc;

    try {
        const res = await fetch('/api/dashboard/stock-counts', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (res.ok) {
            Swal.fire({ icon: 'success', title: 'Stock count created', timer: 2000, showConfirmButton: false });
            closeCountModal();
            loadCounts();
            viewCount(data.count.id);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: JSON.stringify(data.errors || data.message || 'Unknown') });
        }
    } catch (e) { Swal.fire({ icon: 'error', title: 'Network error' }); }
}

let currentCountId = null;

async function viewCount(id) {
    currentCountId = id;
    try {
        const res = await fetch(`/api/dashboard/stock-counts/${id}`, { headers: { 'Accept': 'application/json' } });
        const c = await res.json();

        document.getElementById('detail-title').textContent = c.reference + ' — ' + fmtDate(c.count_date);

        const counted = c.items?.filter(i => i.physical_qty !== null).length || 0;
        const total = c.items?.length || 0;
        const variance = c.items?.reduce((s, i) => s + Number(i.variance || 0), 0) || 0;

        document.getElementById('detail-summary').innerHTML = `
            <div class="kpi-card" style="min-width:140px;"><div><div class="kpi-val">${counted}/${total}</div><div class="kpi-label">Items Counted</div></div></div>
            <div class="kpi-card" style="min-width:140px;"><div><div class="kpi-val" style="color:${variance < 0 ? '#dc2626' : '#16a34a'};">${variance > 0 ? '+' : ''}${variance}</div><div class="kpi-label">Total Variance</div></div></div>
        `;

        const tbody = document.getElementById('detail-body');
        tbody.innerHTML = c.items?.map(i => {
            const v = Number(i.variance || 0);
            const vColor = v < 0 ? '#dc2626' : v > 0 ? '#16a34a' : '#64748b';
            return `<tr>
                <td style="font-weight:600;color:#0f172a;">${i.product?.name || '—'}</td>
                <td>${i.product?.sku || '—'}</td>
                <td>${Number(i.system_qty).toLocaleString()}</td>
                <td>${i.physical_qty !== null ? Number(i.physical_qty).toLocaleString() : '<input type="number" step="0.001" class="form-control" style="width:100px;" id="phy-' + i.id + '" placeholder="0">'} </td>
                <td style="font-weight:700;color:${vColor};">${i.physical_qty !== null ? (v > 0 ? '+' : '') + v : '—'}</td>
                <td>${i.physical_qty === null ? `<button class="btn btn-primary btn-sm" onclick="recordQty(${i.id})">Save</button>` : '<span class="badge badge-success">Done</span>'}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="6" class="tbl-empty">No items</td></tr>';

        document.getElementById('complete-btn').style.display = c.status === 'completed' ? 'none' : 'block';
        document.getElementById('detail-modal').classList.add('open');
    } catch (e) { Swal.fire({ icon: 'error', title: 'Failed to load' }); }
}

function closeDetailModal() { document.getElementById('detail-modal').classList.remove('open'); }

async function recordQty(itemId) {
    const input = document.getElementById('phy-' + itemId);
    const qty = input?.value;
    if (qty === '' || qty === null) { Swal.fire({ icon: 'warning', title: 'Enter quantity' }); return; }

    try {
        const res = await fetch(`/api/dashboard/stock-counts/${currentCountId}/items`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ item_id: itemId, physical_qty: qty }),
        });
        const data = await res.json();
        if (res.ok) {
            viewCount(currentCountId);
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: JSON.stringify(data.errors || data.message) });
        }
    } catch (e) { Swal.fire({ icon: 'error', title: 'Network error' }); }
}

async function completeCount() {
    const result = await Swal.fire({
        icon: 'question', title: 'Complete stock count?',
        text: 'This will update system stock quantities to match physical counts.',
        showCancelButton: true, confirmButtonText: 'Complete & Update', confirmButtonColor: '#10b981',
    });
    if (!result.isConfirmed) return;

    try {
        const res = await fetch(`/api/dashboard/stock-counts/${currentCountId}/complete`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ update_stock: true }),
        });
        const data = await res.json();
        if (res.ok) {
            Swal.fire({ icon: 'success', title: 'Count completed!', text: data.message, timer: 2500, showConfirmButton: false });
            closeDetailModal();
            loadCounts();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Failed' });
        }
    } catch (e) { Swal.fire({ icon: 'error', title: 'Network error' }); }
}

async function deleteCount(id) {
    const r = await Swal.fire({ icon: 'warning', title: 'Delete this stock count?', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#ef4444' });
    if (!r.isConfirmed) return;
    try {
        await fetch(`/api/dashboard/stock-counts/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
        Swal.fire({ icon: 'success', title: 'Deleted', timer: 1500, showConfirmButton: false });
        loadCounts();
    } catch (e) { Swal.fire({ icon: 'error', title: 'Failed' }); }
}

// Init
loadCounts();
loadLocations();
loadCategories();
</script>
@endsection
