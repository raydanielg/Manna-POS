@extends('layouts.dashboard')
@section('page_title','CRM Activities')
@section('content')
<div class="page-card">
  <div class="card-header">
    <div class="card-title">CRM Activities</div>
    <div class="filters-row">
      <div class="search-wrap">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="text" id="searchInput" placeholder="Search customer or subject..." oninput="loadActivities()">
      </div>
      <select id="typeFilter" class="form-control" style="width:130px;" onchange="loadActivities()">
        <option value="">All Types</option>
      </select>
      <select id="statusFilter" class="form-control" style="width:130px;" onchange="loadActivities()">
        <option value="">All Status</option>
        <option value="pending">Pending</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
      <button class="btn btn-primary" onclick="openModal()">+ New Activity</button>
      <button class="btn btn-secondary" onclick="openTypeModal()">⚙ Manage Types</button>
    </div>
  </div>
  <div style="overflow-x:auto;">
    <table class="tbl">
      <thead><tr><th>#</th><th>Customer</th><th>Type</th><th>Subject</th><th>Description</th><th>Follow-up</th><th>Status</th><th>Created</th></tr></thead>
      <tbody id="tableBody"><tr><td colspan="8" class="tbl-empty">Loading...</td></tr></tbody>
    </table>
  </div>
</div>

{{-- Modal --}}
<div class="modal-overlay" id="modal">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">New CRM Activity</div><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Customer</label><select id="mCustomer" class="form-control"></select></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Type</label><select id="mType" class="form-control"></select></div>
        <div class="form-group"><label class="form-label">Status</label><select id="mStatus" class="form-control"><option value="pending">Pending</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div>
      </div>
      <div class="form-group"><label class="form-label">Subject</label><input type="text" id="mSubject" class="form-control" placeholder="Subject..."></div>
      <div class="form-group"><label class="form-label">Description</label><textarea id="mDescription" class="form-control" placeholder="Description..."></textarea></div>
      <div class="form-group"><label class="form-label">Follow-up Date</label><input type="datetime-local" id="mFollowUp" class="form-control"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveActivity()">Save Activity</button>
    </div>
  </div>
</div>

{{-- Type Management Modal --}}
<div class="modal-overlay" id="typeModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Manage Activity Types</div>
      <button class="modal-close" onclick="closeTypeModal()">&times;</button>
    </div>
    <div class="modal-body">
      <div style="margin-bottom:1rem;padding:1rem;background:#f8fafc;border-radius:8px;">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Type Name *</label>
            <input type="text" id="typeName" class="form-control" placeholder="e.g. WhatsApp, Telegram...">
          </div>
          <div class="form-group">
            <label class="form-label">Color</label>
            <input type="color" id="typeColor" class="form-control" style="height:38px;padding:2px;" value="#64748b">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Icon (emoji)</label>
            <input type="text" id="typeIcon" class="form-control" placeholder="📋" maxlength="4" style="font-size:1.2rem;">
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select id="typeStatus" class="form-control">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>
        <input type="hidden" id="typeEditId">
        <button class="btn btn-primary" style="width:100%;" onclick="saveType()" id="typeSaveBtn">+ Add Type</button>
      </div>
      <div id="typeList" style="max-height:300px;overflow-y:auto;">
        <div style="text-align:center;color:#94a3b8;padding:1rem;">Loading...</div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('scripts')
<script>
let activityTypes = [];

async function loadActivityTypes() {
  try {
    activityTypes = await apiFetch('/api/dashboard/crm-activity-types');
    // Populate filter dropdown
    const filter = document.getElementById('typeFilter');
    const curFilter = filter.value;
    filter.innerHTML = '<option value="">All Types</option>' + 
      activityTypes.map(t => `<option value="${t.key}" ${curFilter===t.key?'selected':''}>${t.icon||''} ${esc(t.name)}</option>`).join('');
    // Populate form dropdown
    const mType = document.getElementById('mType');
    mType.innerHTML = activityTypes.map(t => `<option value="${t.key}">${t.icon||''} ${esc(t.name)}</option>`).join('');
  } catch(e) { console.error('Failed to load types', e); }
}

async function loadActivities(){
  const params=new URLSearchParams();
  const s=document.getElementById('searchInput').value; if(s) params.append('search',s);
  const t=document.getElementById('typeFilter').value; if(t) params.append('type',t);
  const st=document.getElementById('statusFilter').value; if(st) params.append('status',st);
  try {
    const data = await apiFetch('/api/dashboard/crm-activities?'+params);
    const tbody=document.getElementById('tableBody');
    if(!data||!data.length){tbody.innerHTML='<tr><td colspan="8" class="tbl-empty">No activities found.</td></tr>';return;}
    const typeMap = {};
    activityTypes.forEach(t => typeMap[t.key] = t);
    const statuses={'pending':'badge-warning','completed':'badge-success','cancelled':'badge-gray'};
    tbody.innerHTML=data.map((a,i)=>{
      const t = typeMap[a.type];
      const badgeStyle = t ? `style="background:${t.color}22;color:${t.color};border:1px solid ${t.color}44;"` : '';
      const typeLabel = t ? `${t.icon||''} ${esc(t.name)}` : a.type;
      return `<tr>
        <td>${i+1}</td>
        <td><strong>${esc(a.customer?.name||'N/A')}</strong><br><span style="font-size:0.7rem;color:#94a3b8">${esc(a.customer?.phone||'')}</span></td>
        <td><span class="badge" ${badgeStyle}>${typeLabel}</span></td>
        <td>${esc(a.subject||'-')}</td>
        <td>${esc((a.description||'').substring(0,60))}${(a.description||'').length>60?'...':''}</td>
        <td>${a.follow_up_date?fmtDate(a.follow_up_date):'-'}</td>
        <td><span class="badge ${statuses[a.status]||'badge-gray'}">${a.status}</span></td>
        <td>${fmtDate(a.created_at)}</td>
      </tr>`;
    }).join('');
  } catch(e) {
    document.getElementById('tableBody').innerHTML='<tr><td colspan="8" class="tbl-empty">Error loading data.</td></tr>';
  }
}

async function loadCustomers(){
  try {
    const data = await apiFetch('/api/dashboard/customers');
    const sel=document.getElementById('mCustomer');
    sel.innerHTML=data.map(c=>`<option value="${c.id}">${esc(c.name)} ${c.phone?'('+esc(c.phone)+')':''}</option>`).join('');
  } catch(e) { showToast('Failed to load customers','error'); }
}

function openModal(){document.getElementById('modal').classList.add('open'); loadCustomers();}
function closeModal(){document.getElementById('modal').classList.remove('open');}

async function saveActivity(){
  const body={customer_id:document.getElementById('mCustomer').value,type:document.getElementById('mType').value,status:document.getElementById('mStatus').value,subject:document.getElementById('mSubject').value,description:document.getElementById('mDescription').value,follow_up_date:document.getElementById('mFollowUp').value||null};
  try {
    await apiFetch('/api/dashboard/crm-activities',{method:'POST',body:JSON.stringify(body)});
    closeModal(); loadActivities(); showToast('Activity saved successfully','success');
  } catch(e) { showToast(e.message||'Failed to save activity','error'); }
}

// ── Type Management ──
function openTypeModal(){
  document.getElementById('typeModal').classList.add('open');
  resetTypeForm();
  loadTypeList();
}
function closeTypeModal(){document.getElementById('typeModal').classList.remove('open');}

function resetTypeForm(){
  document.getElementById('typeEditId').value='';
  document.getElementById('typeName').value='';
  document.getElementById('typeColor').value='#64748b';
  document.getElementById('typeIcon').value='';
  document.getElementById('typeStatus').value='active';
  document.getElementById('typeSaveBtn').textContent='+ Add Type';
}

async function loadTypeList(){
  const list=document.getElementById('typeList');
  try {
    const types = await apiFetch('/api/dashboard/crm-activity-types');
    if(!types.length){list.innerHTML='<div style="text-align:center;color:#94a3b8;padding:1rem;">No types yet. Add one above.</div>';return;}
    list.innerHTML=types.map(t=>`<div style="display:flex;align-items:center;gap:0.75rem;padding:0.6rem 0.75rem;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:0.5rem;">
      <div style="width:32px;height:32px;border-radius:8px;background:${t.color}22;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">${t.icon||'📋'}</div>
      <div style="flex:1;">
        <div style="font-weight:600;font-size:0.85rem;color:#0f172a;">${esc(t.name)}</div>
        <div style="font-size:0.68rem;color:#94a3b8;">Key: ${t.key} · ${t.status}</div>
      </div>
      <button class="btn btn-sm btn-edit btn-icon" onclick="editType(${t.id})" title="Edit"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
      <button class="btn btn-sm btn-delete btn-icon" onclick="deleteType(${t.id},'${esc(t.name)}')" title="Delete"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
    </div>`).join('');
  } catch(e) { list.innerHTML='<div style="text-align:center;color:#ef4444;padding:1rem;">Failed to load types.</div>'; }
}

async function editType(id){
  try {
    const types = await apiFetch('/api/dashboard/crm-activity-types');
    const t = types.find(x=>x.id===id);
    if(!t) return;
    document.getElementById('typeEditId').value=t.id;
    document.getElementById('typeName').value=t.name;
    document.getElementById('typeColor').value=t.color||'#64748b';
    document.getElementById('typeIcon').value=t.icon||'';
    document.getElementById('typeStatus').value=t.status||'active';
    document.getElementById('typeSaveBtn').textContent='Update Type';
  } catch(e) { showToast('Failed to load type','error'); }
}

async function saveType(){
  const id=document.getElementById('typeEditId').value;
  const body={
    name:document.getElementById('typeName').value,
    color:document.getElementById('typeColor').value,
    icon:document.getElementById('typeIcon').value,
    status:document.getElementById('typeStatus').value,
  };
  if(!body.name){showToast('Type name is required','error');return;}
  const btn=document.getElementById('typeSaveBtn');
  btn.disabled=true; btn.textContent='Saving...';
  try {
    if(id) await apiFetch(`/api/dashboard/crm-activity-types/${id}`,{method:'PUT',body:JSON.stringify(body)});
    else await apiFetch('/api/dashboard/crm-activity-types',{method:'POST',body:JSON.stringify(body)});
    resetTypeForm(); loadTypeList(); loadActivityTypes();
    showToast(id?'Type updated!':'Type added!','success');
  } catch(e) { showToast(e.message||'Save failed','error'); }
  finally { btn.disabled=false; btn.textContent=id?'Update Type':'+ Add Type'; }
}

function deleteType(id,name){
  showConfirm('Delete Type',`Delete "${name}"? Existing activities with this type will keep their value.`,async()=>{
    try {
      await apiFetch(`/api/dashboard/crm-activity-types/${id}`,{method:'DELETE'});
      loadTypeList(); loadActivityTypes();
      showToast('Type deleted!','success');
    } catch(e) { showToast(e.message||'Delete failed','error'); }
  });
}

function esc(s){return(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
function fmtDate(d){return new Date(d).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});}

// Init
loadActivityTypes().then(()=>loadActivities());
</script>
@endsection
