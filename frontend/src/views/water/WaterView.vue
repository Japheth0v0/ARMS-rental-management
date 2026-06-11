<!-- WaterView.vue -->
<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">💧 Water Billing</h1>
      <button @click="openAdd" class="btn-primary">+ Record Reading</button>
    </div>
    <div class="card mb-4 flex flex-wrap gap-3 items-end">
      <div><label class="form-label">Period</label><input v-model="filters.period_month" class="form-input w-32 font-mono" maxlength="7" @change="load" /></div>
      <div><label class="form-label">Apartment</label>
        <select v-model="filters.apartment_id" class="form-select w-44" @change="load">
          <option value="">All</option>
          <option v-for="a in apartments" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
      </div>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
      <div class="stat-card"><div class="stat-label">Readings</div><div class="stat-value">{{ readings.length }}</div></div>
      <div class="stat-card"><div class="stat-label">Total Billed</div><div class="stat-value text-primary">KSh {{ fmt(totalBilled) }}</div></div>
      <div class="stat-card"><div class="stat-label">Units Used</div><div class="stat-value text-blue-600">{{ totalUnits }} m³</div></div>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Unit</th><th>Apartment</th><th>Previous</th><th>Current</th><th>Used (m³)</th><th>Rate</th><th>Billed</th><th>Period</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="10" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-for="r in readings" :key="r.id">
            <td class="font-bold text-primary">{{ r.unit?.unit_number }}</td>
            <td class="text-sm text-muted">{{ r.apartment?.name }}</td>
            <td class="font-mono text-sm">{{ r.previous_reading }}</td>
            <td class="font-mono text-sm">{{ r.current_reading }}</td>
            <td class="font-bold text-blue-600">{{ r.units_used }}</td>
            <td class="text-sm">KSh {{ r.rate_per_unit }}</td>
            <td class="font-bold text-green-700">KSh {{ fmt(r.amount_billed) }}</td>
            <td class="font-mono text-xs">{{ r.period_month }}</td>
            <td class="text-xs text-muted">{{ r.reading_date }}</td>
            <td><span :class="r.is_paid ? 'badge-green' : 'badge-red'">{{ r.is_paid ? 'Paid' : 'Unpaid' }}</span></td>
          </tr>
        </tbody>
      </table>
    </div>

    <AppModal v-model="showAdd" title="Record Water Reading">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div><label class="form-label">Unit *</label>
          <select v-model="form.unit_id" class="form-select" required @change="onUnitChange">
            <option value="">Select unit…</option>
            <optgroup v-for="apt in apartments" :key="apt.id" :label="apt.name">
              <option v-for="u in unitsByApt[apt.id]" :key="u.id" :value="u.id">
                {{ u.unit_number }} — Prev: {{ u.previous_water_reading }} m³
              </option>
            </optgroup>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Previous Reading</label><input :value="prevReading" class="form-input font-mono" readonly disabled /></div>
          <div><label class="form-label">Current Reading *</label><input v-model.number="form.current_reading" type="number" min="0" step="0.01" class="form-input font-mono" required /></div>
          <div><label class="form-label">Period *</label><input v-model="form.period_month" class="form-input font-mono" maxlength="7" required /></div>
          <div><label class="form-label">Reading Date *</label><input v-model="form.reading_date" type="date" class="form-input" required /></div>
        </div>
        <div v-if="form.current_reading && prevReading !== null" class="bg-blue-50 rounded-lg p-3 text-sm">
          <strong>Units Used:</strong> {{ Math.max(0, form.current_reading - prevReading) }} m³
        </div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Record Reading' }}</button>
        </div>
      </form>
    </AppModal>
  </div>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import AppModal from '@/components/shared/AppModal.vue'
import { useToastStore } from '@/stores/notifications'
import { format } from 'date-fns'

const toast      = useToastStore()
const readings   = ref([]); const apartments = ref([]); const allUnits = ref([])
const loading    = ref(true); const showAdd = ref(false); const submitting = ref(false)
const formError  = ref(''); const prevReading = ref(null)
const filters    = ref({ period_month: '', apartment_id:'' })
const form       = ref({ unit_id:'', current_reading:'', period_month: format(new Date(),'yyyy-MM'), reading_date: format(new Date(),'yyyy-MM-dd') })
const fmt        = (n) => Number(n||0).toLocaleString()
const totalBilled= computed(() => readings.value.reduce((s,r)=>s+parseFloat(r.amount_billed||0),0))
const totalUnits = computed(() => readings.value.reduce((s,r)=>s+parseFloat(r.units_used||0),0).toFixed(2))
const unitsByApt = computed(() => {
  const m = {}
  apartments.value.forEach(a => { m[a.id] = allUnits.value.filter(u=>u.apartment_id===a.id) })
  return m
})
function onUnitChange() {
  const u = allUnits.value.find(u=>u.id==form.value.unit_id)
  prevReading.value = u ? parseFloat(u.previous_water_reading) : null
}
async function load() {
  loading.value=true
  const params = Object.fromEntries(Object.entries(filters.value).filter(([,v])=>v))
  const { data } = await api.get('/water-readings', { params }); readings.value=data; loading.value=false
}
async function openAdd() {
  const { data } = await api.get('/units'); allUnits.value=data
  form.value={ unit_id:'', current_reading:'', period_month:format(new Date(),'yyyy-MM'), reading_date:format(new Date(),'yyyy-MM-dd') }
  prevReading.value=null; formError.value=''; showAdd.value=true
}
async function submitAdd() {
  submitting.value=true; formError.value=''
  try { await api.post('/water-readings', form.value); toast.success('Water reading recorded.'); showAdd.value=false; load() }
  catch(e) { formError.value=e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}
onMounted(async()=>{ const {data}=await api.get('/apartments'); apartments.value=data; await load() })
</script>
