<!-- UnitsView.vue -->
<template>
  <div>
    <div class="page-header"><h1 class="page-title">🚪 Units</h1></div>
    <div class="card mb-4 flex flex-wrap gap-3 items-end">
      <div><label class="form-label">Apartment</label>
        <select v-model="filters.apartment_id" class="form-select w-44" @change="load">
          <option value="">All Apartments</option>
          <option v-for="a in apartments" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
      </div>
      <div><label class="form-label">Status</label>
        <select v-model="filters.status" class="form-select w-32" @change="load">
          <option value="">All</option><option value="occupied">Occupied</option><option value="vacant">Vacant</option>
        </select>
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Unit</th><th>Apartment</th><th>Type</th><th>Floor</th><th>Rent</th><th>Status</th><th>Tenant</th><th>Water Meter</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-else-if="!units.length"><td colspan="8" class="text-center py-8 text-slate-400">No units found.</td></tr>
          <tr v-for="u in units" :key="u.id">
            <td class="font-bold text-primary">{{ u.unit_number }}</td>
            <td class="text-sm text-muted">{{ u.apartment?.name }}</td>
            <td><span class="badge-blue">{{ u.unit_type?.name }}</span></td>
            <td class="text-sm text-muted">{{ u.floor || '—' }}</td>
            <td class="font-semibold">KSh {{ fmt(u.unit_type?.rent_amount) }}</td>
            <td><span :class="u.status==='occupied' ? 'badge-green' : 'badge-amber'">{{ u.status }}</span></td>
            <td class="text-sm">{{ u.active_tenant?.name || '—' }}</td>
            <td class="font-mono text-xs text-muted">{{ u.water_meter_number || '—' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
const units = ref([]); const apartments = ref([]); const loading = ref(true)
const filters = ref({ apartment_id:'', status:'' })
const fmt = (n) => Number(n||0).toLocaleString()
async function load() {
  loading.value=true
  const params = Object.fromEntries(Object.entries(filters.value).filter(([,v])=>v))
  const { data } = await api.get('/units', { params }); units.value=data; loading.value=false
}
onMounted(async () => { const { data }=await api.get('/apartments'); apartments.value=data; await load() })
</script>
