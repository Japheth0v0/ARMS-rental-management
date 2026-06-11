<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">🔍 Inspections</h1>
      <button @click="openAdd" class="btn-primary">+ New Inspection</button>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Type</th><th>Unit</th><th>Tenant</th><th>Date</th><th>Conducted By</th><th>Damage Notes</th><th>Repair Cost</th><th>Status</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-for="i in inspections" :key="i.id">
            <td><span :class="i.type==='check_in' ? 'badge-green' : 'badge-amber'" class="capitalize">{{ i.type.replace('_',' ') }}</span></td>
            <td><span class="badge-blue">{{ i.unit?.unit_number }}</span></td>
            <td class="font-medium">{{ i.tenant?.name }}</td>
            <td class="text-xs text-muted">{{ i.inspection_date }}</td>
            <td class="text-sm text-muted">{{ i.conducted_by?.name }}</td>
            <td class="text-xs max-w-xs truncate">{{ i.damage_notes || '—' }}</td>
            <td :class="i.repair_cost>0 ? 'text-red-600 font-semibold' : 'text-muted'">{{ i.repair_cost > 0 ? 'KSh '+fmt(i.repair_cost) : '—' }}</td>
            <td><span :class="i.is_complete ? 'badge-green' : 'badge-amber'">{{ i.is_complete ? 'Complete' : 'Draft' }}</span></td>
          </tr>
        </tbody>
      </table>
    </div>

    <AppModal v-model="showAdd" title="New Inspection" max-width="640px">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Unit *</label>
            <select v-model="form.unit_id" class="form-select" required @change="loadTenants">
              <option value="">Select unit…</option>
              <option v-for="u in units" :key="u.id" :value="u.id">{{ u.unit_number }} — {{ u.apartment?.name }}</option>
            </select>
          </div>
          <div><label class="form-label">Tenant *</label>
            <select v-model="form.tenant_id" class="form-select" required>
              <option value="">{{ form.unit_id ? 'Select tenant…' : 'Choose unit first' }}</option>
              <option v-for="t in tenantsByUnit" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </div>
          <div><label class="form-label">Type *</label>
            <select v-model="form.type" class="form-select" required>
              <option value="check_in">Check In</option><option value="check_out">Check Out</option>
            </select>
          </div>
          <div><label class="form-label">Date *</label><input v-model="form.inspection_date" type="date" class="form-input" required /></div>
        </div>

        <div class="section-title text-sm mt-2">Unit Condition</div>
        <div class="grid grid-cols-2 gap-3">
          <div v-for="item in conditionItems" :key="item.key">
            <label class="form-label capitalize">{{ item.label }}</label>
            <select v-model="form[item.key]" class="form-select">
              <option value="good">Good</option><option value="fair">Fair</option><option value="damaged">Damaged</option>
            </select>
          </div>
        </div>

        <div><label class="form-label">Damage Notes</label><textarea v-model="form.damage_notes" class="form-input" rows="2" /></div>
        <div><label class="form-label">Estimated Repair Cost (KSh)</label><input v-model.number="form.repair_cost" type="number" min="0" class="form-input" /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Save Inspection' }}</button>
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
import { format } from 'date-fns'

const toast       = useToastStore()
const inspections = ref([]); const units=ref([]); const tenantsByUnit=ref([])
const loading     = ref(true); const showAdd=ref(false); const submitting=ref(false); const formError=ref('')
const fmt         = (n) => Number(n||0).toLocaleString()

const conditionItems = [
  {key:'walls',label:'Walls'},{key:'windows',label:'Windows'},{key:'doors',label:'Doors'},
  {key:'floor',label:'Floor'},{key:'sink',label:'Sink'},{key:'toilet',label:'Toilet'},
  {key:'electrical',label:'Electrical'},{key:'water_system',label:'Water System'},
]

const defForm = () => ({
  unit_id:'', tenant_id:'', type:'check_in', inspection_date:format(new Date(),'yyyy-MM-dd'),
  walls:'good', windows:'good', doors:'good', floor:'good', sink:'good', toilet:'good', electrical:'good', water_system:'good',
  damage_notes:'', repair_cost:0,
})
const form = ref(defForm())

async function loadTenants() {
  if (!form.value.unit_id) return
  const { data } = await api.get('/tenants', { params:{ unit_id:form.value.unit_id } })
  tenantsByUnit.value = data
  form.value.tenant_id = ''
}
async function load() {
  loading.value=true
  const { data }=await api.get('/inspections'); inspections.value=data; loading.value=false
}
async function openAdd() {
  const { data }=await api.get('/units'); units.value=data
  form.value=defForm(); tenantsByUnit.value=[]; formError.value=''; showAdd.value=true
}
async function submitAdd() {
  submitting.value=true; formError.value=''
  try { await api.post('/inspections', form.value); toast.success('Inspection saved.'); showAdd.value=false; load() }
  catch(e) { formError.value=e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
onMounted(load)
</script>
