<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">👑 Landlord Management</h1>
      <button @click="openAdd" class="btn-primary">+ Create Landlord</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div class="stat-card"><div class="stat-label">Total Landlords</div><div class="stat-value">{{ stats.total_landlords }}</div></div>
      <div class="stat-card"><div class="stat-label">Active</div><div class="stat-value text-green-600">{{ stats.active_landlords }}</div></div>
      <div class="stat-card"><div class="stat-label">Apartments</div><div class="stat-value text-primary">{{ stats.total_apartments }}</div></div>
      <div class="stat-card"><div class="stat-label">Active Tenants</div><div class="stat-value">{{ stats.total_tenants }}</div></div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Name</th><th>Email</th><th>Phone</th><th>Apartments</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="7" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-else-if="!landlords.length"><td colspan="7" class="text-center py-8 text-slate-400">No landlords yet.</td></tr>
          <tr v-for="l in landlords" :key="l.id">
            <td class="font-semibold">{{ l.name }}</td>
            <td class="text-sm text-muted">{{ l.email }}</td>
            <td>{{ l.phone }}</td>
            <td><span class="badge-blue">{{ l.apartments_count }} apt{{ l.apartments_count !== 1 ? 's' : '' }}</span></td>
            <td><span :class="l.is_active ? 'badge-green' : 'badge-red'">{{ l.is_active ? 'Active' : 'Inactive' }}</span></td>
            <td class="text-xs text-muted">{{ l.created_at?.split('T')[0] }}</td>
            <td>
              <div class="flex gap-1">
                <button @click="openEdit(l)" class="btn btn-sm btn-outline">Edit</button>
                <button v-if="l.is_active" @click="deactivate(l)" class="btn btn-sm btn-danger">Deactivate</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Create Modal -->
    <AppModal v-model="showAdd" title="Create Landlord Account" max-width="540px">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div><label class="form-label">Full Name *</label><input v-model="form.name" class="form-input" required /></div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Email *</label><input v-model="form.email" type="email" class="form-input" required /></div>
          <div><label class="form-label">Phone *</label><input v-model="form.phone" class="form-input" required /></div>
        </div>
        <div><label class="form-label">Password *</label><input v-model="form.password" type="password" class="form-input" required minlength="8" placeholder="Min. 8 characters" /></div>
        <div class="alert-info text-sm p-3 rounded-lg">The landlord logs in with this email and password to manage their own apartments.</div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3 pt-2">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Creating…' : 'Create Account' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Edit Modal -->
    <AppModal v-model="showEdit" title="Edit Landlord" max-width="540px">
      <form v-if="selected" @submit.prevent="submitEdit" class="space-y-4">
        <div><label class="form-label">Full Name</label><input v-model="editForm.name" class="form-input" /></div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Email</label><input v-model="editForm.email" type="email" class="form-input" /></div>
          <div><label class="form-label">Phone</label><input v-model="editForm.phone" class="form-input" /></div>
        </div>
        <div>
          <label class="form-label">New Password <span class="text-slate-400 font-normal">(leave blank to keep)</span></label>
          <input v-model="editForm.password" type="password" class="form-input" />
        </div>
        <div class="flex items-center gap-3">
          <input type="checkbox" v-model="editForm.is_active" id="chk-active" class="w-4 h-4 rounded" />
          <label for="chk-active" class="text-sm font-medium text-slate-700">Account Active</label>
        </div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3 pt-2">
          <button type="button" @click="showEdit=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Save Changes' }}</button>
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
const landlords  = ref([])
const stats      = ref({})
const loading    = ref(true)
const showAdd    = ref(false)
const showEdit   = ref(false)
const submitting = ref(false)
const formError  = ref('')
const selected   = ref(null)
const form       = ref({ name:'', email:'', phone:'', password:'' })
const editForm   = ref({ name:'', email:'', phone:'', password:'', is_active:true })

async function load() {
  loading.value = true
  const [l, s]  = await Promise.all([api.get('/admin/landlords'), api.get('/admin/stats')])
  landlords.value = l.data
  stats.value     = s.data
  loading.value   = false
}

function openAdd() {
  form.value = { name:'', email:'', phone:'', password:'' }
  formError.value = ''
  showAdd.value = true
}
async function submitAdd() {
  submitting.value = true; formError.value = ''
  try {
    await api.post('/admin/landlords', form.value)
    toast.success('Landlord account created successfully.')
    showAdd.value = false; load()
  } catch(e) {
    const errors = e.response?.data?.errors
    formError.value = errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'An error occurred.')
  } finally { submitting.value = false }
}

function openEdit(l) {
  selected.value  = l
  editForm.value  = { name:l.name, email:l.email, phone:l.phone, password:'', is_active:l.is_active }
  formError.value = ''
  showEdit.value  = true
}
async function submitEdit() {
  submitting.value = true; formError.value = ''
  try {
    await api.put(`/admin/landlords/${selected.value.id}`, editForm.value)
    toast.success('Landlord updated.')
    showEdit.value = false; load()
  } catch(e) {
    formError.value = e.response?.data?.message || 'An error occurred.'
  } finally { submitting.value = false }
}

async function deactivate(l) {
  if (!confirm(`Deactivate ${l.name}? They will not be able to log in until reactivated.`)) return
  await api.post(`/admin/landlords/${l.id}/deactivate`)
  toast.warning(`${l.name} deactivated.`)
  load()
}

onMounted(load)
</script>
