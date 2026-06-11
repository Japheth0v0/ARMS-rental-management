<template>
  <div>
    <div class="page-header"><h1 class="page-title">⚙️ Settings</h1></div>
    <div class="max-w-xl">
      <div class="card mb-5">
        <div class="section-title">Account Information</div>
        <div class="space-y-3 text-sm">
          <div class="flex justify-between py-2 border-b border-slate-50"><span class="text-muted">Name</span><span class="font-medium">{{ user.name }}</span></div>
          <div class="flex justify-between py-2 border-b border-slate-50"><span class="text-muted">Email</span><span class="font-medium">{{ user.email }}</span></div>
          <div class="flex justify-between py-2 border-b border-slate-50"><span class="text-muted">Phone</span><span class="font-medium">{{ user.phone }}</span></div>
          <div class="flex justify-between py-2"><span class="text-muted">Role</span><span class="badge-blue capitalize">{{ user.role?.replace('_',' ') }}</span></div>
        </div>
      </div>
      <div class="card">
        <div class="section-title">Change Password</div>
        <form @submit.prevent="changePassword" class="space-y-4">
          <div><label class="form-label">Current Password</label><input v-model="pwForm.current_password" type="password" class="form-input" required /></div>
          <div><label class="form-label">New Password</label><input v-model="pwForm.new_password" type="password" class="form-input" required minlength="8" /></div>
          <div><label class="form-label">Confirm New Password</label><input v-model="pwForm.new_password_confirmation" type="password" class="form-input" required /></div>
          <div v-if="pwError" class="alert-error text-sm">{{ pwError }}</div>
          <div v-if="pwSuccess" class="alert-success text-sm">{{ pwSuccess }}</div>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Updating…' : 'Update Password' }}</button>
        </form>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth       = useAuthStore()
const user       = auth.user || {}
const submitting = ref(false)
const pwError    = ref(''); const pwSuccess = ref('')
const pwForm     = ref({ current_password:'', new_password:'', new_password_confirmation:'' })

async function changePassword() {
  submitting.value=true; pwError.value=''; pwSuccess.value=''
  try {
    await api.post('/change-password', pwForm.value)
    pwSuccess.value='Password updated successfully.'
    pwForm.value={ current_password:'', new_password:'', new_password_confirmation:'' }
  } catch(e) { pwError.value=e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
</script>
