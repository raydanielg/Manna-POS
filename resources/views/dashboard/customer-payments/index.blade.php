@extends('layouts.dashboard')
@section('page_title', __('app.customer_payments'))

@section('head_scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endsection

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1">

    {{-- Header --}}
    <div class="rpt-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#0f172a;letter-spacing:-0.02em;margin:0;">{{ __('app.customer_payments') }}</h1>
            <p style="font-size:0.85rem;color:#64748b;margin:0.3rem 0 0;">Track and record payments from customers</p>
        </div>
        <button class="btn btn-primary" onclick="openPaymentModal()">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Record Payment
        </button>
    </div>

    {{-- KPI Cards --}}
    <div class="kpi-grid" id="payment-kpis">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#eff6ff;">
                <svg fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-total-received">—</div>
                <div class="kpi-label">Total Received</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#f0fdf4;">
                <svg fill="none" stroke="#16a34a" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-this-month">—</div>
                <div class="kpi-label">Received This Month</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fef9c3;">
                <svg fill="none" stroke="#ca8a04" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-outstanding">—</div>
                <div class="kpi-label">Outstanding Balance</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#fdf4ff;">
                <svg fill="none" stroke="#a855f7" stroke-width="2" viewBox="0 0 24 24" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <div>
                <div class="kpi-val" id="kpi-debtors">—</div>
                <div class="kpi-label">Customers in Debt</div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="page-card" style="margin-bottom:1.5rem;">
        <div class="card-body" style="padding:1rem 1.5rem;">
            <div class="filters-row">
                <div class="search-wrap">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="search-input" placeholder="Search by customer or reference..." class="form-control" style="width:280px;">
                </div>
                <select id="filter-method" class="form-control" style="width:160px;">
                    <option value="">All Methods</option>
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="mobile_money">Mobile Money</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cheque">Cheque</option>
                </select>
                <input type="date" id="filter-from" class="form-control" style="width:150px;">
                <input type="date" id="filter-to" class="form-control" style="width:150px;">
                <button class="btn btn-secondary btn-sm" onclick="clearFilters()">Clear</button>
            </div>
        </div>
    </div>

    {{-- Payments Table --}}
    <div class="page-card">
        <div class="card-header">
            <div class="card-title">Payment History</div>
            <div id="pagination-info" style="font-size:0.78rem;color:#94a3b8;"></div>
        </div>
        <div class="tbl-responsive">
            <table class="tbl" id="payments-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Sale Ref</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="payments-body">
                    <tr><td colspan="7" class="tbl-empty">Loading payments...</td></tr>
                </tbody>
            </table>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
            <div id="page-info" style="font-size:0.78rem;color:#94a3b8;"></div>
            <div style="display:flex;gap:0.5rem;">
                <button class="btn btn-secondary btn-sm" id="prev-btn" onclick="changePage(-1)">Prev</button>
                <button class="btn btn-secondary btn-sm" id="next-btn" onclick="changePage(1)">Next</button>
            </div>
        </div>
    </div>
</div>

{{-- Record Payment Modal --}}
<div class="modal-overlay" id="payment-modal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Record Customer Payment</div>
            <button class="modal-close" onclick="closePaymentModal()">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="payment-form" onsubmit="submitPayment(event)">
            <div class="modal-body">
                <input type="hidden" id="payment-id">
                <div class="form-group">
                    <label class="form-label">Customer *</label>
                    <select id="payment-customer" class="form-control" required onchange="loadCustomerSales(this.value)">
                        <option value="">Select customer...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Linked Sale (optional)</label>
                    <select id="payment-sale" class="form-control">
                        <option value="">— None —</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Amount *</label>
                        <input type="number" id="payment-amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Payment Date *</label>
                        <input type="date" id="payment-date" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Payment Method *</label>
                        <select id="payment-method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Reference</label>
                        <input type="text" id="payment-reference" class="form-control" placeholder="Transaction ref / cheque no">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea id="payment-notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closePaymentModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentPage = 1;
let lastPage = 1;
let customerSales = {};

const fmt = v => {
    const cur = window.__USER_CURRENCY || 'TZS';
    return cur + ' ' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
};
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';

async function loadKPIs() {
    try {
        const [payRes, outRes] = await Promise.all([
            fetch('/api/dashboard/customer-payments?page=1&per_page=1', { headers: { 'Accept': 'application/json' } }),
            fetch('/api/dashboard/customer-payments/outstanding', { headers: { 'Accept': 'application/json' } }),
        ]);
        const payData = await payRes.json();
        const outData = await outRes.json();

        const totalReceived = (payData.total_amount || 0);
        document.getElementById('kpi-total-received').textContent = fmt(totalReceived);
        document.getElementById('kpi-this-month').textContent = fmt(payData.month_amount || 0);
        const totalOutstanding = outData.reduce((s, c) => s + Number(c.balance || 0), 0);
        document.getElementById('kpi-outstanding').textContent = fmt(totalOutstanding);
        document.getElementById('kpi-debtors').textContent = outData.length;
    } catch (e) {
        console.error('KPI load error', e);
    }
}

async function loadPayments(page = 1) {
    currentPage = page;
    const search = document.getElementById('search-input').value;
    const method = document.getElementById('filter-method').value;
    const from = document.getElementById('filter-from').value;
    const to = document.getElementById('filter-to').value;

    const params = new URLSearchParams({ page, per_page: 20 });
    if (search) params.set('search', search);
    if (method) params.set('payment_method', method);
    if (from) params.set('from', from);
    if (to) params.set('to', to);

    try {
        const res = await fetch('/api/dashboard/customer-payments?' + params, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();

        lastPage = data.last_page || 1;
        const tbody = document.getElementById('payments-body');

        if (!data.data || data.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="tbl-empty">No payments found</td></tr>';
        } else {
            tbody.innerHTML = data.data.map(p => `
                <tr>
                    <td>${fmtDate(p.payment_date)}</td>
                    <td style="font-weight:600;color:#0f172a;">${p.customer?.name || '—'}<div style="font-size:0.72rem;color:#94a3b8;">${p.customer?.phone || ''}</div></td>
                    <td>${p.sale?.reference || '—'}</td>
                    <td style="font-weight:700;color:#16a34a;">${fmt(p.amount)}</td>
                    <td><span class="badge badge-info">${p.payment_method.replace('_', ' ')}</span></td>
                    <td style="font-size:0.78rem;color:#64748b;">${p.reference || '—'}</td>
                    <td>
                        <button class="btn btn-edit btn-sm" onclick="editPayment(${p.id})" title="Edit">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:14px;height:14px;"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button class="btn btn-delete btn-sm" onclick="deletePayment(${p.id})" title="Delete">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:14px;height:14px;"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        document.getElementById('page-info').textContent = `Page ${data.current_page || 1} of ${lastPage}`;
        document.getElementById('prev-btn').disabled = currentPage <= 1;
        document.getElementById('next-btn').disabled = currentPage >= lastPage;
    } catch (e) {
        console.error('Load payments error', e);
    }
}

function changePage(dir) {
    const next = currentPage + dir;
    if (next >= 1 && next <= lastPage) loadPayments(next);
}

function clearFilters() {
    document.getElementById('search-input').value = '';
    document.getElementById('filter-method').value = '';
    document.getElementById('filter-from').value = '';
    document.getElementById('filter-to').value = '';
    loadPayments(1);
}

async function loadCustomers() {
    try {
        const res = await fetch('/api/dashboard/customers', { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const sel = document.getElementById('payment-customer');
        sel.innerHTML = '<option value="">Select customer...</option>';
        (Array.isArray(data) ? data : []).forEach(c => {
            sel.innerHTML += `<option value="${c.id}">${c.name} — ${c.phone || c.email || ''}</option>`;
        });
    } catch (e) {
        console.error('Load customers error', e);
    }
}

async function loadCustomerSales(customerId) {
    if (!customerId) {
        document.getElementById('payment-sale').innerHTML = '<option value="">— None —</option>';
        return;
    }
    try {
        const res = await fetch(`/api/dashboard/sales?customer_id=${customerId}&payment_status=partial,unpaid`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const sel = document.getElementById('payment-sale');
        sel.innerHTML = '<option value="">— None —</option>';
        const sales = Array.isArray(data) ? data : (data.data || []);
        sales.forEach(s => {
            const due = Number(s.total || 0) - Number(s.paid || 0);
            sel.innerHTML += `<option value="${s.id}">${s.reference} — Due: ${fmt(due)}</option>`;
        });
    } catch (e) {
        console.error('Load sales error', e);
    }
}

function openPaymentModal() {
    document.getElementById('payment-form').reset();
    document.getElementById('payment-id').value = '';
    document.getElementById('payment-date').value = new Date().toISOString().split('T')[0];
    document.getElementById('payment-modal').classList.add('open');
}

function closePaymentModal() {
    document.getElementById('payment-modal').classList.remove('open');
}

async function editPayment(id) {
    try {
        const res = await fetch(`/api/dashboard/customer-payments/${id}`, { headers: { 'Accept': 'application/json' } });
        const p = await res.json();
        document.getElementById('payment-id').value = p.id;
        document.getElementById('payment-customer').value = p.customer_id;
        await loadCustomerSales(p.customer_id);
        document.getElementById('payment-sale').value = p.sale_id || '';
        document.getElementById('payment-amount').value = p.amount;
        document.getElementById('payment-date').value = p.payment_date;
        document.getElementById('payment-method').value = p.payment_method;
        document.getElementById('payment-reference').value = p.reference || '';
        document.getElementById('payment-notes').value = p.notes || '';
        document.getElementById('payment-modal').classList.add('open');
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Failed to load payment' });
    }
}

async function submitPayment(e) {
    e.preventDefault();
    const id = document.getElementById('payment-id').value;
    const payload = {
        customer_id:   document.getElementById('payment-customer').value,
        sale_id:       document.getElementById('payment-sale').value || null,
        amount:        document.getElementById('payment-amount').value,
        payment_date:  document.getElementById('payment-date').value,
        payment_method:document.getElementById('payment-method').value,
        reference:     document.getElementById('payment-reference').value,
        notes:         document.getElementById('payment-notes').value,
    };

    const url = id ? `/api/dashboard/customer-payments/${id}` : '/api/dashboard/customer-payments';
    const method = id ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (res.ok) {
            Swal.fire({ icon: 'success', title: id ? 'Payment updated' : 'Payment recorded', timer: 2000, showConfirmButton: false });
            closePaymentModal();
            loadPayments(currentPage);
            loadKPIs();
        } else {
            Swal.fire({ icon: 'error', title: 'Validation error', text: JSON.stringify(data.errors || data.message || 'Unknown error') });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Network error' });
    }
}

async function deletePayment(id) {
    const result = await Swal.fire({
        icon: 'warning', title: 'Delete this payment?',
        text: 'This will reverse the effect on the linked sale and customer balance.',
        showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#ef4444',
    });
    if (!result.isConfirmed) return;

    try {
        await fetch(`/api/dashboard/customer-payments/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        });
        Swal.fire({ icon: 'success', title: 'Payment deleted', timer: 2000, showConfirmButton: false });
        loadPayments(currentPage);
        loadKPIs();
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Delete failed' });
    }
}

// Debounced search
let searchTimer;
document.getElementById('search-input').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadPayments(1), 400);
});
document.getElementById('filter-method').addEventListener('change', () => loadPayments(1));
document.getElementById('filter-from').addEventListener('change', () => loadPayments(1));
document.getElementById('filter-to').addEventListener('change', () => loadPayments(1));

// Init
loadKPIs();
loadPayments(1);
loadCustomers();
</script>
@endsection
