<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">👤 Tenants</h1>
      <button @click="openAdd" class="btn-primary">+ Add Tenant</button>
    </div>

    <div class="card mb-4 flex flex-wrap gap-3 items-end">
      <div><label class="form-label">Apartment</label>
        <select v-model="filters.apartment_id" class="form-select w-44" @change="load">
          <option value="">All</option>
          <option v-for="a in apartments" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
      </div>
      <div><label class="form-label">Status</label>
        <select v-model="filters.status" class="form-select w-32" @change="load">
          <option value="">All</option><option value="active">Active</option><option value="moved_out">Moved Out</option>
        </select>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Phone</th><th>Unit</th><th>Type</th><th>Rent</th><th>Move In</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-else-if="!tenants.length"><td colspan="8" class="text-center py-8 text-slate-400">No tenants found.</td></tr>
          <tr v-for="t in tenants" :key="t.id">
            <td class="font-semibold">{{ t.name }}</td>
            <td class="text-sm">{{ t.phone }}</td>
            <td><span class="badge-blue">{{ t.unit?.unit_number || '—' }}</span></td>
            <td class="text-xs text-muted">{{ t.unit?.unit_type?.name }}</td>
            <td class="font-medium">KSh {{ fmt(t.unit?.unit_type?.rent_amount) }}</td>
            <td class="text-xs text-muted">{{ t.move_in_date }}</td>
            <td><span :class="{ 'badge-green': t.status==='active', 'badge-slate': t.status==='moved_out', 'badge-red': t.status==='blacklisted' }">{{ t.status.replace('_',' ') }}</span></td>
            <td>
              <div class="flex gap-1">
                <router-link :to="`/tenants/${t.id}`" class="btn btn-sm btn-outline">View</router-link>
                <button v-if="t.status==='active'" @click="openMoveOut(t)" class="btn btn-sm btn-danger">Move Out</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add Tenant -->
    <AppModal v-model="showAdd" title="Add New Tenant" max-width="620px">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div>
          <label class="form-label">Unit *</label>
          <select v-model="form.unit_id" class="form-select" required>
            <option value="">Select vacant unit…</option>
            <optgroup v-for="apt in aptsWithVacant" :key="apt.id" :label="apt.name">
              <option v-for="u in apt.vacantUnits" :key="u.id" :value="u.id">
                {{ u.unit_number }} — {{ u.unit_type?.name }} (KSh {{ fmt(u.unit_type?.rent_amount) }}/mo)
              </option>
            </optgroup>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Full Name *</label><input v-model="form.name" class="form-input" required /></div>
          <div><label class="form-label">Phone *</label><input v-model="form.phone" class="form-input" required /></div>
          <div><label class="form-label">Email</label><input v-model="form.email" type="email" class="form-input" /></div>
          <div><label class="form-label">National ID *</label><input v-model="form.national_id" class="form-input" required /></div>
          <div><label class="form-label">Next of Kin Name</label><input v-model="form.next_of_kin_name" class="form-input" /></div>
          <div><label class="form-label">Next of Kin Phone</label><input v-model="form.next_of_kin_phone" class="form-input" /></div>
          <div><label class="form-label">Move-In Date *</label><input v-model="form.move_in_date" type="date" class="form-input" required /></div>
          <div><label class="form-label">Lease End Date</label><input v-model="form.lease_end_date" type="date" class="form-input" /></div>
        </div>
        <div class="alert-info text-sm p-3 rounded-lg">Security deposit = 1 month's rent, auto-calculated from unit type.</div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Adding…' : 'Add Tenant' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Move Out -->
    <AppModal v-model="showMoveOut" title="Move Out Tenant">
      <div v-if="selected" class="space-y-4">
        <p class="text-sm text-slate-600">Moving out <strong>{{ selected.name }}</strong> from Unit {{ selected.unit?.unit_number }}.</p>
        <div><label class="form-label">Move-Out Date *</label><input v-model="moveOutDate" type="date" class="form-input" required /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button @click="showMoveOut=false" class="btn-outline">Cancel</button>
          <button @click="confirmMoveOut" :disabled="submitting||!moveOutDate" class="btn-danger">{{ submitting ? 'Processing…' : 'Confirm Move Out' }}</button>
        </div>
      </div>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import AppModal from '@/components/shared/AppModal.vue'
import { useToastStore } from '@/stores/notifications'

const toast      = useToastStore()
const tenants    = ref([])
const apartments = ref([])
const allUnits   = ref([])
const loading    = ref(true)
const showAdd    = ref(false)
const showMoveOut= ref(false)
const submitting = ref(false)
const formError  = ref('')
const selected   = ref(null)
const moveOutDate= ref('')
const filters    = ref({ apartment_id:'', status:'active' })
const fmt        = (n) => Number(n||0).toLocaleString()
const form       = ref({ unit_id:'', name:'', phone:'', email:'', national_id:'', next_of_kin_name:'', next_of_kin_phone:'', move_in_date:'', lease_end_date:'' })

const aptsWithVacant = computed(() =>
  apartments.value.map(a => ({
    ...a, vacantUnits: allUnits.value.filter(u => u.apartment_id===a.id && u.status==='vacant')
  })).filter(a => a.vacantUnits.length > 0)
)

async function load() {
  loading.value=true
  const params = Object.fromEntries(Object.entries(filters.value).filter(([,v])=>v))
  const { data } = await api.get('/tenants', { params }); tenants.value=data; loading.value=false
}
async function openAdd() {
  const { data } = await api.get('/units', { params:{status:'vacant'} }); allUnits.value=data
  form.value={ unit_id:'',name:'',phone:'',email:'',national_id:'',next_of_kin_name:'',next_of_kin_phone:'',move_in_date:'',lease_end_date:'' }
  formError.value=''; showAdd.value=true
}
async function submitAdd() {
  submitting.value=true; formError.value=''
  try { await api.post('/tenants', form.value); toast.success('Tenant added.'); showAdd.value=false; load() }
  catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
function openMoveOut(t) { selected.value=t; moveOutDate.value=''; formError.value=''; showMoveOut.value=true }
async function confirmMoveOut() {
  submitting.value=true; formError.value=''
  try { await api.post(`/tenants/${selected.value.id}/move-out`,{move_out_date:moveOutDate.value}); toast.success('Tenant moved out.'); showMoveOut.value=false; load() }
  catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
onMounted(async () => { const { data }=await api.get('/apartments'); apartments.value=data; await load() })
</script>
