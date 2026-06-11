<template>
  <div>
    <div class="page-header">
      <div class="flex items-center gap-3">
        <router-link to="/apartments" class="btn-outline btn-sm">← Back</router-link>
        <h1 class="page-title">{{ apt?.name }}</h1>
        <span v-if="apt" :class="apt.is_active ? 'badge-green' : 'badge-red'">{{ apt.is_active ? 'Active' : 'Sold' }}</span>
      </div>
      <button v-if="auth.isLandlord && apt" @click="openEditApt" class="btn-outline btn-sm">✏️ Edit</button>
    </div>

    <div v-if="loading" class="text-center py-16 text-slate-400">Loading…</div>
    <template v-else-if="apt">
      <!-- Summary row -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="stat-card"><div class="stat-label">Location</div><div class="font-semibold text-sm text-slate-700 truncate">{{ apt.location }}</div></div>
        <div class="stat-card"><div class="stat-label">Water Rate</div><div class="stat-value text-base">KSh {{ apt.water_rate }}/m³</div></div>
        <div class="stat-card"><div class="stat-label">Occupied</div><div class="stat-value text-green-600">{{ apt.units?.filter(u=>u.status==='occupied').length || 0 }}</div></div>
        <div class="stat-card"><div class="stat-label">Vacant</div><div class="stat-value text-amber-600">{{ apt.units?.filter(u=>u.status==='vacant').length || 0 }}</div></div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        <!-- Unit Types -->
        <div class="card">
          <div class="flex items-center justify-between mb-4">
            <div class="section-title mb-0">Unit Types & Pricing</div>
            <button v-if="auth.isLandlord" @click="openAddType" class="btn btn-sm btn-primary">+ Add</button>
          </div>
          <div v-if="!apt.unit_types?.length" class="text-sm text-slate-400">No unit types yet. Add one to get started.</div>
          <div v-for="ut in apt.unit_types" :key="ut.id" class="flex items-center justify-between bg-slate-50 rounded-xl px-3 py-2.5 mb-2">
            <div>
              <div class="text-sm font-bold text-slate-800">{{ ut.name }}</div>
              <div class="text-xs text-muted">{{ ut.description }}</div>
            </div>
            <div class="flex items-center gap-2">
              <div class="text-sm font-bold text-primary">KSh {{ fmt(ut.rent_amount) }}</div>
              <button v-if="auth.isLandlord" @click="openEditType(ut)" class="btn btn-sm btn-outline py-0.5 px-2 text-xs">Edit</button>
              <button v-if="auth.isLandlord" @click="deleteType(ut)" class="btn btn-sm btn-danger py-0.5 px-2 text-xs">✕</button>
            </div>
          </div>
        </div>

        <!-- Caretakers -->
        <div class="card">
          <div class="flex items-center justify-between mb-4">
            <div class="section-title mb-0">Caretakers</div>
            <button v-if="auth.isLandlord" @click="openAssign" class="btn btn-sm btn-primary">+ Assign</button>
          </div>
          <div v-if="!apt.caretakers?.length" class="text-sm text-slate-400">No caretaker assigned.</div>
          <div v-for="c in apt.caretakers" :key="c.id" class="flex items-center justify-between bg-slate-50 rounded-xl px-3 py-2.5 mb-2">
            <div>
              <div class="text-sm font-bold text-slate-800">{{ c.name }}</div>
              <div class="text-xs text-muted">{{ c.phone }}</div>
            </div>
            <button v-if="auth.isLandlord" @click="removeCaretaker(c)" class="btn btn-sm btn-danger py-0.5 px-2 text-xs">Remove</button>
          </div>
        </div>

        <!-- Units -->
        <div class="card">
          <div class="flex items-center justify-between mb-4">
            <div class="section-title mb-0">Units ({{ apt.units?.length }})</div>
            <button v-if="auth.isLandlord" @click="openAddUnit" class="btn btn-sm btn-primary">+ Add</button>
          </div>
          <div class="max-h-72 overflow-y-auto space-y-1">
            <div v-for="u in apt.units" :key="u.id"
              class="flex items-center justify-between py-1.5 border-b border-slate-50 last:border-0">
              <div class="flex items-center gap-2">
                <span class="font-bold text-primary text-sm w-8">{{ u.unit_number }}</span>
                <span class="text-xs text-muted">{{ u.unit_type?.name }}</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-xs text-slate-600">KSh {{ fmt(u.unit_type?.rent_amount) }}</span>
                <span :class="u.status==='occupied' ? 'badge-green' : 'badge-amber'" class="text-[10px]">{{ u.status }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Edit Apartment -->
    <AppModal v-model="showEditApt" title="Edit Apartment">
      <form @submit.prevent="submitEditApt" class="space-y-4">
        <div><label class="form-label">Name</label><input v-model="aptForm.name" class="form-input" /></div>
        <div><label class="form-label">Location</label><input v-model="aptForm.location" class="form-input" /></div>
        <div><label class="form-label">Address</label><textarea v-model="aptForm.address" class="form-input" rows="2" /></div>
        <div><label class="form-label">Water Rate (KSh/m³)</label><input v-model.number="aptForm.water_rate" type="number" min="0" class="form-input" /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showEditApt=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Save' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Add/Edit Unit Type -->
    <AppModal v-model="showType" :title="editingType ? 'Edit Unit Type' : 'Add Unit Type'">
      <form @submit.prevent="submitType" class="space-y-4">
        <div><label class="form-label">Type Name *</label>
          <input v-model="typeForm.name" class="form-input" required placeholder="e.g. Bedsitter, 1 Bedroom, 2 Bedroom" />
        </div>
        <div><label class="form-label">Description</label>
          <input v-model="typeForm.description" class="form-input" placeholder="Short description" />
        </div>
        <div>
          <label class="form-label">Monthly Rent (KSh) *</label>
          <input v-model.number="typeForm.rent_amount" type="number" min="0" class="form-input" required />
          <p class="text-xs text-muted mt-1">This price applies to all units of this type.</p>
        </div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showType=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : (editingType ? 'Update' : 'Add Type') }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Add Unit -->
    <AppModal v-model="showAddUnit" title="Add Unit">
      <form @submit.prevent="submitAddUnit" class="space-y-4">
        <div>
          <label class="form-label">Unit Type *</label>
          <select v-model="unitForm.unit_type_id" class="form-select" required>
            <option value="">Select type…</option>
            <option v-for="ut in apt?.unit_types" :key="ut.id" :value="ut.id">
              {{ ut.name }} — KSh {{ fmt(ut.rent_amount) }}/mo
            </option>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Unit Number *</label><input v-model="unitForm.unit_number" class="form-input" required placeholder="e.g. A1" /></div>
          <div><label class="form-label">Floor</label><input v-model="unitForm.floor" class="form-input" placeholder="Ground, 1st…" /></div>
        </div>
        <div><label class="form-label">Water Meter No.</label><input v-model="unitForm.water_meter_number" class="form-input font-mono" /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAddUnit=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Add Unit' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Assign Caretaker -->
    <AppModal v-model="showAssign" title="Assign Caretaker">
      <div class="space-y-4">
        <div>
          <label class="form-label">Select Caretaker</label>
          <select v-model="assignId" class="form-select">
            <option value="">Choose caretaker…</option>
            <option v-for="c in caretakerList" :key="c.id" :value="c.id">{{ c.name }} ({{ c.phone }})</option>
          </select>
        </div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button @click="showAssign=false" class="btn-outline">Cancel</button>
          <button @click="confirmAssign" :disabled="!assignId||submitting" class="btn-primary">{{ submitting ? 'Assigning…' : 'Assign' }}</button>
        </div>
      </div>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'
import AppModal from '@/components/shared/AppModal.vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/notifications'

const route      = useRoute()
const auth       = useAuthStore()
const toast      = useToastStore()
const apt        = ref(null)
const loading    = ref(true)
const submitting = ref(false)
const formError  = ref('')
const fmt        = (n) => Number(n||0).toLocaleString()

const showEditApt  = ref(false); const aptForm = ref({})
const showType     = ref(false); const editingType = ref(null); const typeForm = ref({ name:'', description:'', rent_amount:'' })
const showAddUnit  = ref(false); const unitForm = ref({ unit_type_id:'', unit_number:'', floor:'', water_meter_number:'' })
const showAssign   = ref(false); const assignId = ref(''); const caretakerList = ref([])

async function load() {
  loading.value = true
  const { data } = await api.get(`/apartments/${route.params.id}`)
  apt.value = data
  loading.value = false
}

function openEditApt() { aptForm.value={ name:apt.value.name, location:apt.value.location, address:apt.value.address, water_rate:apt.value.water_rate }; formError.value=''; showEditApt.value=true }
async function submitEditApt() {
  submitting.value=true; formError.value=''
  try { await api.put(`/apartments/${apt.value.id}`, aptForm.value); toast.success('Saved.'); showEditApt.value=false; load() }
  catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}

function openAddType() { editingType.value=null; typeForm.value={name:'',description:'',rent_amount:''}; formError.value=''; showType.value=true }
function openEditType(ut) { editingType.value=ut; typeForm.value={name:ut.name,description:ut.description||'',rent_amount:ut.rent_amount}; formError.value=''; showType.value=true }
async function submitType() {
  submitting.value=true; formError.value=''
  try {
    if (editingType.value) await api.put(`/unit-types/${editingType.value.id}`, typeForm.value)
    else await api.post('/unit-types', { ...typeForm.value, apartment_id: apt.value.id })
    toast.success(editingType.value ? 'Unit type updated.' : 'Unit type added.')
    showType.value=false; load()
  } catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
async function deleteType(ut) {
  if (!confirm(`Delete unit type "${ut.name}"?`)) return
  try { await api.delete(`/unit-types/${ut.id}`); toast.success('Deleted.'); load() }
  catch(e) { toast.error(e.response?.data?.message||'Cannot delete.') }
}

function openAddUnit() { unitForm.value={unit_type_id:'',unit_number:'',floor:'',water_meter_number:''}; formError.value=''; showAddUnit.value=true }
async function submitAddUnit() {
  submitting.value=true; formError.value=''
  try { await api.post('/units', { ...unitForm.value, apartment_id: apt.value.id }); toast.success('Unit added.'); showAddUnit.value=false; load() }
  catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}

async function openAssign() {
  const { data } = await api.get('/my-caretakers')
  caretakerList.value = data
  assignId.value=''; formError.value=''; showAssign.value=true
}
async function confirmAssign() {
  submitting.value=true; formError.value=''
  try { await api.post(`/apartments/${apt.value.id}/assign-caretaker`, { caretaker_id: assignId.value }); toast.success('Caretaker assigned.'); showAssign.value=false; load() }
  catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
async function removeCaretaker(c) {
  if (!confirm(`Remove ${c.name}?`)) return
  await api.post(`/apartments/${apt.value.id}/remove-caretaker`, { caretaker_id: c.id })
  toast.warning(`${c.name} removed.`); load()
}

onMounted(load)
</script>
