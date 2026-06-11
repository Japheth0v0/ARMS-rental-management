<!-- UsersView.vue -->
<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">👥 Caretakers</h1>
      <button @click="openAdd" class="btn-primary">+ Add Caretaker</button>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Assigned To</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="6" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-else-if="!users.length"><td colspan="6" class="text-center py-8 text-slate-400">No caretakers yet.</td></tr>
          <tr v-for="u in users" :key="u.id">
            <td class="font-semibold">{{ u.name }}</td>
            <td class="text-sm text-muted">{{ u.email }}</td>
            <td>{{ u.phone }}</td>
            <td>
              <div class="flex flex-wrap gap-1">
                <span v-for="a in u.assigned_apartments" :key="a.id" class="badge-blue text-xs">{{ a.name }}</span>
                <span v-if="!u.assigned_apartments?.length" class="text-muted text-xs">Not assigned</span>
              </div>
            </td>
            <td><span :class="u.is_active ? 'badge-green' : 'badge-red'">{{ u.is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div class="flex gap-1">
                <button @click="openEdit(u)" class="btn btn-sm btn-outline">Edit</button>
                <button @click="assignApt(u)" class="btn btn-sm btn-primary">Assign</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add Caretaker -->
    <AppModal v-model="showAdd" title="Add Caretaker">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div><label class="form-label">Full Name *</label><input v-model="form.name" class="form-input" required /></div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Email *</label><input v-model="form.email" type="email" class="form-input" required /></div>
          <div><label class="form-label">Phone *</label><input v-model="form.phone" class="form-input" required /></div>
        </div>
        <div><label class="form-label">Password *</label><input v-model="form.password" type="password" class="form-input" required minlength="8" /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Creating…' : 'Create' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Assign to Apartment -->
    <AppModal v-model="showAssign" title="Assign Caretaker to Apartment">
      <div v-if="selected" class="space-y-4">
        <p class="text-sm text-slate-600">Assign <strong>{{ selected.name }}</strong> to:</p>
        <select v-model="assignAptId" class="form-select w-full">
          <option value="">Select apartment…</option>
          <option v-for="a in apartments" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
        <div class="flex justify-end gap-3">
          <button @click="showAssign=false" class="btn-outline">Cancel</button>
          <button @click="confirmAssign" :disabled="!assignAptId||submitting" class="btn-primary">{{ submitting ? '…' : 'Assign' }}</button>
        </div>
      </div>
    </AppModal>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import AppModal from '@/components/shared/AppModal.vue'
import { useToastStore } from '@/stores/notifications'

const toast      = useToastStore()
const users      = ref([]); const apartments=ref([])
const loading    = ref(true); const showAdd=ref(false); const showAssign=ref(false)
const submitting = ref(false); const formError=ref(''); const selected=ref(null); const assignAptId=ref('')
const form       = ref({ name:'', email:'', phone:'', password:'' })

async function load() { loading.value=true; const {data}=await api.get('/users'); users.value=data; loading.value=false }
function openAdd() { form.value={name:'',email:'',phone:'',password:''}; formError.value=''; showAdd.value=true }
async function submitAdd() {
  submitting.value=true; formError.value=''
  try { await api.post('/users',form.value); toast.success('Caretaker created.'); showAdd.value=false; load() }
  catch(e) { formError.value=e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
async function openEdit(u) { selected.value=u; showAssign.value=true } // simplified
async function assignApt(u) {
  selected.value=u; assignAptId.value=''
  const {data}=await api.get('/apartments'); apartments.value=data.filter(a=>a.is_active)
  showAssign.value=true
}
async function confirmAssign() {
  submitting.value=true
  try { await api.post(`/apartments/${assignAptId.value}/assign-caretaker`,{caretaker_id:selected.value.id}); toast.success('Assigned.'); showAssign.value=false; load() }
  catch(e) { toast.error(e.response?.data?.message||'Error.') }
  finally { submitting.value=false }
}
onMounted(load)
</script>
