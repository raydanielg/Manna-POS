@extends('layouts.dashboard')
@section('page_title', __('app.loyalty_points'))

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1">

    {{-- Header --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#0f172a;letter-spacing:-0.02em;margin:0;">{{ __('app.loyalty_points') }}</h1>
            <p style="font-size:0.85rem;color:#64748b;margin:0.3rem 0 0;">Manage customer loyalty rewards — earn and redeem points</p>
        </div>
        <button class="btn btn-primary" onclick="openLoyaltyModal()">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Adjust Points
        </button>
    </div>

    {{-- KPI Cards --}}
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fef9c3;">
                <svg fill="none" stroke="#ca8a04" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-total-points">—</div>
                <div class="kpi-label">Total Points Issued</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#f0fdf4;">
                <svg fill="none" stroke="#16a34a" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-earned">—</div>
                <div class="kpi-label">Points Earned (All Time)</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#eff6ff;">
                <svg fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-redeemed">—</div>
                <div class="kpi-label">Points Redeemed (All Time)</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fdf4ff;">
                <svg fill="none" stroke="#a855f7" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-active-members">—</div>
                <div class="kpi-label">Members with Points</div>
            </div>
        </div>
    </div>

    {{-- Top Customers --}}
    <div class="page-card" style="margin-bottom:1.5rem;">
        <div class="card-header">
            <div class="card-title">Top Loyalty Members</div>
        </div>
        <div class="tbl-responsive">
            <table class="tbl">
                <thead>
                    <tr><th>Customer</th><th>Phone</th><th>Points Balance</th></tr>
                </thead>
                <tbody id="top-customers-body">
                    <tr><td colspan="3" class="tbl-empty">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Filters --}}
    <div class="page-card" style="margin-bottom:1.5rem;">
        <div class="card-body" style="padding:1rem 1.5rem;">
            <div class="filters-row">
                <div class="search-wrap">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="search-input" placeholder="Search by customer or reason..." class="form-control" style="width:280px;">
                </div>
                <select id="filter-type" class="form-control" style="width:140px;">
                    <option value="">All Types</option>
                    <option value="earn">Earn</option>
                    <option value="redeem">Redeem</option>
                    <option value="adjust">Adjust</option>
                </select>
                <button class="btn btn-secondary btn-sm" onclick="clearFilters()">Clear</button>
            </div>
        </div>
    </div>

    {{-- Transactions Table --}}
    <div class="page-card">
        <div class="card-header">
            <div class="card-title">Points History</div>
            <div id="page-info" style="font-size:0.78rem;color:#94a3b8;"></div>
        </div>
        <div class="tbl-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Points</th>
                        <th>Balance After</th>
                        <th>Reason</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="txn-body">
                    <tr><td colspan="7" class="tbl-empty">Loading...</td></tr>
                </tbody>
            </table>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
            <div id="page-info-bottom" style="font-size:0.78rem;color:#94a3b8;"></div>
            <div style="display:flex;gap:0.5rem;">
                <button class="btn btn-secondary btn-sm" id="prev-btn" onclick="changePage(-1)">Prev</button>
                <button class="btn btn-secondary btn-sm" id="next-btn" onclick="changePage(1)">Next</button>
            </div>
        </div>
    </div>
</div>

{{-- Adjust Points Modal --}}
<div class="modal-overlay" id="loyalty-modal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Adjust Loyalty Points</div>
            <button class="modal-close" onclick="closeLoyaltyModal()">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="loyalty-form" onsubmit="submitLoyalty(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Customer *</label>
                    <select id="loyalty-customer" class="form-control" required onchange="updateCurrentBalance()">
                        <option value="">Select customer...</option>
                    </select>
                    <div id="current-balance" style="font-size:0.78rem;color:#64748b;margin-top:0.3rem;"></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Type *</label>
                        <select id="loyalty-type" class="form-control" required>
                            <option value="earn">Earn (Add Points)</option>
                            <option value="redeem">Redeem (Use Points)</option>
                            <option value="adjust">Adjust (Manual)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Points *</label>
                        <input type="number" id="loyalty-points" class="form-control" step="0.01" min="0.01" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Reason</label>
                    <input type="text" id="loyalty-reason" class="form-control" placeholder="e.g. Purchase bonus, birthday reward, etc.">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeLoyaltyModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentPage = 1;
let lastPage = 1;
let customersData = [];

const fmtPts = v => Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';

async function loadKPIs() {
    try {
        const res = await fetch('/api/dashboard/loyalty-points?page=1&per_page=1', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        // Calculate from transactions
        const topRes = await fetch('/api/dashboard/loyalty-points/top-customers', { headers: { 'Accept': 'application/json' } });
        const topData = await topRes.json();

        document.getElementById('kpi-active-members').textContent = topData.length;

        // Load top customers table
        const tbody = document.getElementById('top-customers-body');
        if (topData.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="tbl-empty">No members with points yet</td></tr>';
        } else {
            tbody.innerHTML = topData.map(c => `
                <tr>
                    <td style="font-weight:600;color:#0f172a;">${c.name}</td>
                    <td>${c.phone || '—'}</td>
                    <td style="font-weight:700;color:#ca8a04;">${fmtPts(c.loyalty_points)} pts</td>
                </tr>
            `).join('');
        }
    } catch (e) {
        console.error('KPI load error', e);
    }
}

async function loadTransactions(page = 1) {
    currentPage = page;
    const search = document.getElementById('search-input').value;
    const type = document.getElementById('filter-type').value;

    const params = new URLSearchParams({ page, per_page: 20 });
    if (search) params.set('search', search);
    if (type) params.set('type', type);

    try {
        const res = await fetch('/api/dashboard/loyalty-points?' + params, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        lastPage = data.last_page || 1;

        const tbody = document.getElementById('txn-body');
        if (!data.data || data.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="tbl-empty">No transactions found</td></tr>';
        } else {
            tbody.innerHTML = data.data.map(t => {
                const typeBadge = t.type === 'earn' ? 'badge-success' : t.type === 'redeem' ? 'badge-danger' : 'badge-warning';
                const sign = t.type === 'redeem' ? '-' : '+';
                return `
                    <tr>
                        <td>${fmtDate(t.created_at)}</td>
                        <td style="font-weight:600;color:#0f172a;">${t.customer?.name || '—'}</td>
                        <td><span class="badge ${typeBadge}">${t.type}</span></td>
                        <td style="font-weight:700;color:${t.type === 'redeem' ? '#dc2626' : '#16a34a'};">${sign}${fmtPts(t.points)}</td>
                        <td>${fmtPts(t.balance_after)} pts</td>
                        <td style="font-size:0.78rem;color:#64748b;">${t.reason || '—'}</td>
                        <td>
                            <button class="btn btn-delete btn-sm" onclick="deleteTxn(${t.id})" title="Delete">
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:14px;height:14px;"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        document.getElementById('page-info-bottom').textContent = `Page ${data.current_page || 1} of ${lastPage}`;
        document.getElementById('prev-btn').disabled = currentPage <= 1;
        document.getElementById('next-btn').disabled = currentPage >= lastPage;
    } catch (e) {
        console.error('Load transactions error', e);
    }
}

function changePage(dir) {
    const next = currentPage + dir;
    if (next >= 1 && next <= lastPage) loadTransactions(next);
}

function clearFilters() {
    document.getElementById('search-input').value = '';
    document.getElementById('filter-type').value = '';
    loadTransactions(1);
}

async function loadCustomers() {
    try {
        const res = await fetch('/api/dashboard/customers', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        customersData = Array.isArray(data) ? data : [];
        const sel = document.getElementById('loyalty-customer');
        sel.innerHTML = '<option value="">Select customer...</option>';
        customersData.forEach(c => {
            sel.innerHTML += `<option value="${c.id}" data-points="${c.loyalty_points}">${c.name} — ${c.phone || c.email || ''} (${fmtPts(c.loyalty_points)} pts)</option>`;
        });
    } catch (e) {
        console.error('Load customers error', e);
    }
}

function updateCurrentBalance() {
    const sel = document.getElementById('loyalty-customer');
    const opt = sel.options[sel.selectedIndex];
    const pts = opt?.dataset?.points || 0;
    document.getElementById('current-balance').textContent = 'Current balance: ' + fmtPts(pts) + ' points';
}

function openLoyaltyModal() {
    document.getElementById('loyalty-form').reset();
    document.getElementById('current-balance').textContent = '';
    document.getElementById('loyalty-modal').classList.add('open');
}

function closeLoyaltyModal() {
    document.getElementById('loyalty-modal').classList.remove('open');
}

async function submitLoyalty(e) {
    e.preventDefault();
    const payload = {
        customer_id: document.getElementById('loyalty-customer').value,
        type:        document.getElementById('loyalty-type').value,
        points:      document.getElementById('loyalty-points').value,
        reason:      document.getElementById('loyalty-reason').value,
    };

    try {
        const res = await fetch('/api/dashboard/loyalty-points', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (res.ok) {
            Swal.fire({ icon: 'success', title: 'Points adjusted', text: 'New balance: ' + fmtPts(data.new_balance) + ' pts', timer: 2500, showConfirmButton: false });
            closeLoyaltyModal();
            loadTransactions(currentPage);
            loadKPIs();
            loadCustomers();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || JSON.stringify(data.errors || 'Unknown error') });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Network error' });
    }
}

async function deleteTxn(id) {
    const result = await Swal.fire({
        icon: 'warning', title: 'Delete this transaction?',
        text: 'This will reverse the points effect on the customer balance.',
        showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#ef4444',
    });
    if (!result.isConfirmed) return;

    try {
        await fetch(`/api/dashboard/loyalty-points/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        });
        Swal.fire({ icon: 'success', title: 'Transaction deleted', timer: 2000, showConfirmButton: false });
        loadTransactions(currentPage);
        loadKPIs();
        loadCustomers();
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Delete failed' });
    }
}

// Debounced search
let searchTimer;
document.getElementById('search-input').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadTransactions(1), 400);
});
document.getElementById('filter-type').addEventListener('change', () => loadTransactions(1));

// Init
loadKPIs();
loadTransactions(1);
loadCustomers();
</script>
@endsection
