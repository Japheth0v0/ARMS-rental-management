<!-- MaintenanceView.vue -->
<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">🔧 Maintenance</h1>
      <button @click="openAdd" class="btn-primary">+ New Request</button>
    </div>
    <div class="card mb-4 flex flex-wrap gap-3 items-end">
      <div><label class="form-label">Status</label>
        <select v-model="filters.status" class="form-select w-36" @change="load">
          <option value="">All</option><option value="pending">Pending</option><option value="in_progress">In Progress</option><option value="resolved">Resolved</option><option value="cancelled">Cancelled</option>
        </select>
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Title</th><th>Unit</th><th>Apartment</th><th>Priority</th><th>Status</th><th>Reported By</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-for="m in requests" :key="m.id">
            <td class="font-medium">{{ m.title }}</td>
            <td><span class="badge-blue">{{ m.unit?.unit_number }}</span></td>
            <td class="text-sm text-muted">{{ m.apartment?.name }}</td>
            <td><span :class="{ 'badge-red':m.priority==='urgent', 'badge-amber':m.priority==='high', 'badge-blue':m.priority==='medium', 'badge-slate':m.priority==='low' }">{{ m.priority }}</span></td>
            <td><span :class="{ 'badge-amber':m.status==='pending', 'badge-blue':m.status==='in_progress', 'badge-green':m.status==='resolved', 'badge-slate':m.status==='cancelled' }">{{ m.status.replace('_',' ') }}</span></td>
            <td class="text-sm text-muted">{{ m.reported_by?.name }}</td>
            <td class="text-xs text-muted">{{ m.created_at?.split('T')[0] }}</td>
            <td><button @click="openUpdate(m)" class="btn btn-sm btn-outline">Update</button></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- New Request -->
    <AppModal v-model="showAdd" title="New Maintenance Request">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div><label class="form-label">Unit *</label>
          <select v-model="form.unit_id" class="form-select" required>
            <option value="">Select unit…</option>
            <option v-for="u in units" :key="u.id" :value="u.id">{{ u.unit_number }} — {{ u.apartment?.name }}</option>
          </select>
        </div>
        <div><label class="form-label">Title *</label><input v-model="form.title" class="form-input" required /></div>
        <div><label class="form-label">Description *</label><textarea v-model="form.description" class="form-input" rows="3" required /></div>
        <div><label class="form-label">Priority *</label>
          <select v-model="form.priority" class="form-select" required>
            <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option>
          </select>
        </div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Submitting…' : 'Submit Request' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Update Status -->
    <AppModal v-model="showUpdate" title="Update Maintenance Request">
      <form v-if="selected" @submit.prevent="submitUpdate" class="space-y-4">
        <div class="bg-slate-50 rounded-lg p-3 text-sm"><strong>{{ selected.title }}</strong><br/><span class="text-muted">Unit {{ selected.unit?.unit_number }}</span></div>
        <div><label class="form-label">Status</label>
          <select v-model="updateForm.status" class="form-select">
            <option value="pending">Pending</option><option value="in_progress">In Progress</option><option value="resolved">Resolved</option><option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div><label class="form-label">Repair Cost (KSh)</label><input v-model.number="updateForm.repair_cost" type="number" min="0" class="form-input" /></div>
        <div><label class="form-label">Resolution Notes</label><textarea v-model="updateForm.resolution_notes" class="form-input" rows="2" /></div>
        <div v-if="updateForm.status==='resolved'"><label class="form-label">Resolved Date</label><input v-model="updateForm.resolved_date" type="date" class="form-input" /></div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showUpdate=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Save Update' }}</button>
        </div>
      </form>
    </AppModal>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import AppModal from '@/components/shared/AppModal.vue'
import { useToastStore } from '@/stores/notifications'

const toast      = useToastStore()
const requests   = ref([]); const units = ref([])
const loading    = ref(true); const showAdd=ref(false); const showUpdate=ref(false)
const submitting = ref(false); const formError=ref(''); const selected=ref(null)
const filters    = ref({ status:'' })
const form       = ref({ unit_id:'', title:'', description:'', priority:'medium' })
const updateForm = ref({ status:'', repair_cost:'', resolution_notes:'', resolved_date:'' })

async function load() {
  loading.value=true
  const params = Object.fromEntries(Object.entries(filters.value).filter(([,v])=>v))
  const { data }=await api.get('/maintenance',{params}); requests.value=data; loading.value=false
}
async function openAdd() {
  const { data }=await api.get('/units'); units.value=data
  form.value={ unit_id:'', title:'', description:'', priority:'medium' }
  formError.value=''; showAdd.value=true
}
async function submitAdd() {
  submitting.value=true; formError.value=''
  try { await api.post('/maintenance', form.value); toast.success('Request submitted.'); showAdd.value=false; load() }
  catch(e) { formError.value=e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
function openUpdate(m) { selected.value=m; updateForm.value={ status:m.status, repair_cost:m.repair_cost||'', resolution_notes:m.resolution_notes||'', resolved_date:m.resolved_date||'' }; showUpdate.value=true }
async function submitUpdate() {
  submitting.value=true
  try { await api.put(`/maintenance/${selected.value.id}`, updateForm.value); toast.success('Updated.'); showUpdate.value=false; load() }
  finally { submitting.value=false }
}
onMounted(load)
</script>
