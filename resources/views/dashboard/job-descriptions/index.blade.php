@extends('layouts.dashboard')
@section('page_title', __('app.job_descriptions'))

@section('content')
<div class="dash-content animate__animated animate__fadeInUp stagger-1">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h1 style="font-size:1.5rem;font-weight:800;color:#0f172a;letter-spacing:-0.02em;margin:0;">Job Descriptions</h1>
            <p style="font-size:0.85rem;color:#64748b;margin:0.3rem 0 0;">Define roles, responsibilities, and qualifications</p>
        </div>
        <button class="btn btn-primary" onclick="openJobModal()">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Job Description
        </button>
    </div>

    <div class="page-card" style="margin-bottom:1rem;">
        <div class="card-body" style="padding:1rem 1.5rem;">
            <div class="filters-row">
                <input type="text" id="search" class="form-control" placeholder="Search title or department..." style="flex:1;max-width:300px;">
                <select id="filter-dept" class="form-control" style="width:160px;"><option value="">All Departments</option></select>
                <select id="filter-type" class="form-control" style="width:140px;"><option value="">All Types</option><option value="full_time">Full Time</option><option value="part_time">Part Time</option><option value="contract">Contract</option><option value="internship">Internship</option></select>
                <select id="filter-status" class="form-control" style="width:120px;"><option value="">All Status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
            </div>
        </div>
    </div>

    <div class="page-card">
        <div class="card-header"><div class="card-title">Job Descriptions</div></div>
        <div class="tbl-responsive">
            <table class="tbl">
                <thead><tr><th>Title</th><th>Department</th><th>Type</th><th>Salary Range</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="job-body"><tr><td colspan="6" class="tbl-empty">Loading...</td></tr></tbody>
            </table>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
            <div id="page-info" style="font-size:0.78rem;color:#94a3b8;"></div>
            <div style="display:flex;gap:0.5rem;"><button class="btn btn-secondary btn-sm" id="prev-btn" onclick="changePage(-1)">Prev</button><button class="btn btn-secondary btn-sm" id="next-btn" onclick="changePage(1)">Next</button></div>
        </div>
    </div>
</div>

{{-- Job Modal --}}
<div class="modal-overlay" id="job-modal">
    <div class="modal modal-lg">
        <div class="modal-header"><div class="modal-title" id="job-modal-title">Add Job Description</div><button class="modal-close" onclick="closeJobModal()"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></div>
        <form id="job-form" onsubmit="submitJob(event)">
            <div class="modal-body">
                <input type="hidden" id="job-id">
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Title *</label><input type="text" id="job-title" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Department</label><input type="text" id="job-dept" class="form-control"></div>
                </div>
                <div class="form-group"><label class="form-label">Summary</label><textarea id="job-summary" class="form-control" rows="2"></textarea></div>
                <div class="form-group"><label class="form-label">Responsibilities</label><textarea id="job-resp" class="form-control" rows="4" placeholder="One per line"></textarea></div>
                <div class="form-group"><label class="form-label">Qualifications</label><textarea id="job-qual" class="form-control" rows="3" placeholder="One per line"></textarea></div>
                <div class="form-group"><label class="form-label">Skills</label><textarea id="job-skills" class="form-control" rows="2" placeholder="Comma-separated"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Employment Type *</label><select id="job-type" class="form-control"><option value="full_time">Full Time</option><option value="part_time">Part Time</option><option value="contract">Contract</option><option value="internship">Internship</option></select></div>
                    <div class="form-group"><label class="form-label">Min Salary</label><input type="number" id="job-min-salary" class="form-control" step="0.01" min="0"></div>
                    <div class="form-group"><label class="form-label">Max Salary</label><input type="number" id="job-max-salary" class="form-control" step="0.01" min="0"></div>
                </div>
                <div class="form-group"><label class="form-label">Status</label><select id="job-status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeJobModal()">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>

<script>
let currentPage = 1, lastPage = 1;
const fmt = v => Number(v || 0).toLocaleString();
const typeLabels = { full_time:'Full Time', part_time:'Part Time', contract:'Contract', internship:'Internship' };

async function loadJobs(page = 1) {
    currentPage = page;
    const params = new URLSearchParams({ page, per_page: 15 });
    const s = document.getElementById('search').value;
    const dept = document.getElementById('filter-dept').value;
    const type = document.getElementById('filter-type').value;
    const status = document.getElementById('filter-status').value;
    if (s) params.set('search', s);
    if (dept) params.set('department', dept);
    if (type) params.set('employment_type', type);
    if (status) params.set('status', status);

    try {
        const res = await fetch('/api/dashboard/job-descriptions?' + params, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        lastPage = data.last_page || 1;
        const tbody = document.getElementById('job-body');
        if (!data.data?.length) { tbody.innerHTML = '<tr><td colspan="6" class="tbl-empty">No job descriptions found</td></tr>'; }
        else {
            tbody.innerHTML = data.data.map(j => `<tr>
                <td style="font-weight:600;color:#0f172a;">${j.title}</td>
                <td>${j.department || '—'}</td>
                <td><span class="badge badge-info">${typeLabels[j.employment_type] || j.employment_type}</span></td>
                <td>${j.min_salary || j.max_salary ? (j.min_salary ? fmt(j.min_salary) : '0') + ' - ' + (j.max_salary ? fmt(j.max_salary) : '∞') : '—'}</td>
                <td>${j.status === 'active' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-gray">Inactive</span>'}</td>
                <td><button class="btn btn-view btn-sm" onclick="viewJob(${j.id})">View</button><button class="btn btn-edit btn-sm" onclick="editJob(${j.id})">Edit</button><button class="btn btn-delete btn-sm" onclick="deleteJob(${j.id})">Del</button></td>
            </tr>`).join('');
        }
        document.getElementById('page-info').textContent = `Page ${data.current_page || 1} of ${lastPage}`;
        document.getElementById('prev-btn').disabled = currentPage <= 1;
        document.getElementById('next-btn').disabled = currentPage >= lastPage;

        // Populate department filter
        const depts = [...new Set(data.data?.map(j => j.department).filter(Boolean)) || []];
        const deptSel = document.getElementById('filter-dept');
        const currentDept = deptSel.value;
        deptSel.innerHTML = '<option value="">All Departments</option>';
        depts.forEach(d => deptSel.innerHTML += `<option value="${d}" ${d===currentDept?'selected':''}>${d}</option>`);
    } catch (e) { console.error(e); }
}

function changePage(dir) { const n = currentPage + dir; if (n >= 1 && n <= lastPage) loadJobs(n); }

function openJobModal() {
    document.getElementById('job-form').reset();
    document.getElementById('job-id').value = '';
    document.getElementById('job-modal-title').textContent = 'Add Job Description';
    document.getElementById('job-modal').classList.add('open');
}
function closeJobModal() { document.getElementById('job-modal').classList.remove('open'); }

async function viewJob(id) {
    try {
        const res = await fetch(`/api/dashboard/job-descriptions/${id}`, { headers: { 'Accept': 'application/json' } });
        const j = await res.json();
        const resp = j.responsibilities ? j.responsibilities.split('\n').map(r => `<li>${r}</li>`).join('') : '';
        const qual = j.qualifications ? j.qualifications.split('\n').map(r => `<li>${r}</li>`).join('') : '';
        Swal.fire({
            title: j.title,
            html: `<div style="text-align:left;font-size:0.85rem;">
                <p><strong>Department:</strong> ${j.department || '—'}</p>
                <p><strong>Type:</strong> ${typeLabels[j.employment_type] || j.employment_type}</p>
                <p><strong>Salary:</strong> ${j.min_salary || j.max_salary ? (j.min_salary||0) + ' - ' + (j.max_salary||'∞') : '—'}</p>
                ${j.summary ? `<p><strong>Summary:</strong> ${j.summary}</p>` : ''}
                ${resp ? `<p><strong>Responsibilities:</strong><ul>${resp}</ul></p>` : ''}
                ${qual ? `<p><strong>Qualifications:</strong><ul>${qual}</ul></p>` : ''}
                ${j.skills ? `<p><strong>Skills:</strong> ${j.skills}</p>` : ''}
            </div>`,
            width: 600,
        });
    } catch (e) { Swal.fire({ icon:'error', title:'Failed' }); }
}

async function editJob(id) {
    try {
        const res = await fetch(`/api/dashboard/job-descriptions/${id}`, { headers: { 'Accept': 'application/json' } });
        const j = await res.json();
        document.getElementById('job-id').value = j.id;
        document.getElementById('job-title').value = j.title;
        document.getElementById('job-dept').value = j.department || '';
        document.getElementById('job-summary').value = j.summary || '';
        document.getElementById('job-resp').value = j.responsibilities || '';
        document.getElementById('job-qual').value = j.qualifications || '';
        document.getElementById('job-skills').value = j.skills || '';
        document.getElementById('job-type').value = j.employment_type;
        document.getElementById('job-min-salary').value = j.min_salary || '';
        document.getElementById('job-max-salary').value = j.max_salary || '';
        document.getElementById('job-status').value = j.status;
        document.getElementById('job-modal-title').textContent = 'Edit Job Description';
        document.getElementById('job-modal').classList.add('open');
    } catch (e) { Swal.fire({ icon:'error', title:'Failed to load' }); }
}

async function submitJob(e) {
    e.preventDefault();
    const id = document.getElementById('job-id').value;
    const payload = {
        title: document.getElementById('job-title').value,
        department: document.getElementById('job-dept').value || null,
        summary: document.getElementById('job-summary').value || null,
        responsibilities: document.getElementById('job-resp').value || null,
        qualifications: document.getElementById('job-qual').value || null,
        skills: document.getElementById('job-skills').value || null,
        employment_type: document.getElementById('job-type').value,
        min_salary: document.getElementById('job-min-salary').value || null,
        max_salary: document.getElementById('job-max-salary').value || null,
        status: document.getElementById('job-status').value,
    };
    const url = id ? `/api/dashboard/job-descriptions/${id}` : '/api/dashboard/job-descriptions';
    const method = id ? 'PUT' : 'POST';
    try {
        const res = await fetch(url, { method, headers: { 'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(payload) });
        const data = await res.json();
        if (res.ok) { Swal.fire({ icon:'success', title: id?'Updated':'Created', timer:2000, showConfirmButton:false }); closeJobModal(); loadJobs(currentPage); }
        else { Swal.fire({ icon:'error', title:'Error', text: JSON.stringify(data.errors||data.message||'Unknown') }); }
    } catch (e) { Swal.fire({ icon:'error', title:'Network error' }); }
}

async function deleteJob(id) {
    const r = await Swal.fire({ icon:'warning', title:'Delete this job description?', showCancelButton:true, confirmButtonText:'Delete', confirmButtonColor:'#ef4444' });
    if (!r.isConfirmed) return;
    try { await fetch(`/api/dashboard/job-descriptions/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } }); Swal.fire({ icon:'success', title:'Deleted', timer:1500, showConfirmButton:false }); loadJobs(currentPage); }
    catch (e) { Swal.fire({ icon:'error', title:'Failed' }); }
}

document.getElementById('search').addEventListener('input', () => { clearTimeout(window._t); window._t = setTimeout(() => loadJobs(1), 300); });
document.getElementById('filter-type').addEventListener('change', () => loadJobs(1));
document.getElementById('filter-status').addEventListener('change', () => loadJobs(1));
document.getElementById('filter-dept').addEventListener('change', () => loadJobs(1));

loadJobs(1);
</script>
@endsection
