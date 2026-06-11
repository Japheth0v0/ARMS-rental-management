<template>
  <div>
    <!-- Super Admin Dashboard -->
    <template v-if="auth.isSuperAdmin">
      <div class="page-header">
        <h1 class="page-title">👑 System Overview</h1>
        <span class="badge-blue text-sm">Super Admin</span>
      </div>
      <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <div class="stat-card"><div class="stat-label">Total Landlords</div><div class="stat-value">{{ data.total_landlords }}</div></div>
        <div class="stat-card"><div class="stat-label">Active Landlords</div><div class="stat-value text-green-600">{{ data.active_landlords }}</div></div>
        <div class="stat-card"><div class="stat-label">Total Caretakers</div><div class="stat-value">{{ data.total_caretakers }}</div></div>
        <div class="stat-card"><div class="stat-label">Total Apartments</div><div class="stat-value text-primary">{{ data.total_apartments }}</div></div>
        <div class="stat-card"><div class="stat-label">Active Apartments</div><div class="stat-value text-green-600">{{ data.active_apartments }}</div></div>
        <div class="stat-card"><div class="stat-label">Active Tenants</div><div class="stat-value text-accent">{{ data.total_tenants }}</div></div>
      </div>
      <div class="card">
        <div class="section-title">Recent Landlords</div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Joined</th></tr></thead>
            <tbody>
              <tr v-for="l in data.recent_landlords" :key="l.id">
                <td class="font-medium">{{ l.name }}</td>
                <td class="text-muted text-sm">{{ l.email }}</td>
                <td>{{ l.phone }}</td>
                <td><span :class="l.is_active ? 'badge-green' : 'badge-red'">{{ l.is_active ? 'Active' : 'Inactive' }}</span></td>
                <td class="text-xs text-muted">{{ l.created_at?.split('T')[0] }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Landlord Dashboard -->
    <template v-else-if="auth.isLandlord">
      <div class="page-header">
        <h1 class="page-title">📊 Dashboard</h1>
        <div class="text-sm text-slate-500 font-mono bg-slate-100 px-3 py-1.5 rounded-lg">{{ data.period }}</div>
      </div>

      <!-- Stats row 1 -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="stat-card">
          <div class="stat-label">Total Apartments</div>
          <div class="stat-value text-primary">{{ data.total_apartments }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Active Tenants</div>
          <div class="stat-value">{{ data.total_tenants }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Occupied Units</div>
          <div class="stat-value text-green-600">{{ data.occupied_units }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Vacant Units</div>
          <div class="stat-value text-amber-600">{{ data.vacant_units }}</div>
        </div>
      </div>

      <!-- Stats row 2 — financials -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card bg-primary text-white">
          <div class="text-xs text-white/60 uppercase font-semibold mb-1">Rent Collected</div>
          <div class="text-2xl font-display font-bold">KSh {{ fmt(data.rent_collected) }}</div>
        </div>
        <div class="card bg-blue-600 text-white">
          <div class="text-xs text-white/60 uppercase font-semibold mb-1">Water + Service</div>
          <div class="text-2xl font-display font-bold">KSh {{ fmt((data.water_collected||0)+(data.service_collected||0)) }}</div>
        </div>
        <div class="card bg-red-500 text-white">
          <div class="text-xs text-white/60 uppercase font-semibold mb-1">Defaulters</div>
          <div class="text-2xl font-display font-bold">{{ data.defaulters }}</div>
        </div>
        <div class="card bg-emerald-600 text-white">
          <div class="text-xs text-white/60 uppercase font-semibold mb-1">Total Collected</div>
          <div class="text-2xl font-display font-bold">KSh {{ fmt(data.total_collected) }}</div>
        </div>
      </div>

      <!-- Apartments summary -->
      <div class="card">
        <div class="flex items-center justify-between mb-3">
          <div class="section-title mb-0">Apartments Summary</div>
          <router-link to="/apartments" class="text-xs text-primary hover:underline">View all →</router-link>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          <div v-for="apt in data.apartments_summary" :key="apt.id"
            class="bg-slate-50 rounded-xl p-3 flex items-center justify-between">
            <div>
              <div class="text-sm font-semibold text-slate-800">{{ apt.name }}</div>
              <div class="text-xs text-muted">{{ apt.location }}</div>
            </div>
            <div class="text-right">
              <div class="text-xs"><span class="text-green-600 font-bold">{{ apt.occupied }}</span> / {{ apt.total }} occupied</div>
              <div class="text-xs text-amber-600">{{ apt.vacant }} vacant</div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Caretaker Dashboard -->
    <template v-else-if="auth.isCaretaker">
      <div class="page-header">
        <h1 class="page-title">📊 Dashboard</h1>
        <span class="badge-blue">{{ auth.assignedApartments[0]?.name || 'My Apartment' }}</span>
      </div>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="stat-card"><div class="stat-label">Total Units</div><div class="stat-value">{{ data.total_units }}</div></div>
        <div class="stat-card"><div class="stat-label">Occupied</div><div class="stat-value text-green-600">{{ data.occupied_units }}</div></div>
        <div class="stat-card"><div class="stat-label">Vacant</div><div class="stat-value text-amber-600">{{ data.vacant_units }}</div></div>
        <div class="stat-card"><div class="stat-label">Total Tenants</div><div class="stat-value text-primary">{{ data.total_tenants }}</div></div>
        <div class="stat-card"><div class="stat-label">Rent Collected</div><div class="stat-value text-green-600">KSh {{ fmt(data.rent_collected) }}</div></div>
        <div class="stat-card"><div class="stat-label">Pending Maintenance</div><div class="stat-value text-red-500">{{ data.pending_maintenance }}</div></div>
        <div class="stat-card"><div class="stat-label">Unpaid Water Bills</div><div class="stat-value text-blue-600">{{ data.water_unread }}</div></div>
        <div class="stat-card"><div class="stat-label">Defaulters</div><div class="stat-value text-red-600">{{ data.defaulters?.length || 0 }}</div></div>
      </div>
      <div v-if="data.defaulters?.length" class="card">
        <div class="section-title">Defaulters This Month</div>
        <div class="space-y-2">
          <div v-for="d in data.defaulters" :key="d.id"
            class="flex items-center justify-between bg-red-50 rounded-lg px-3 py-2">
            <div>
              <div class="text-sm font-semibold text-slate-800">{{ d.name }}</div>
              <div class="text-xs text-muted">Unit {{ d.unit }}</div>
            </div>
            <div class="text-sm font-bold text-red-600">KSh {{ fmt(d.owed) }} owed</div>
          </div>
        </div>
      </div>
    </template>

    <div v-if="loading" class="flex items-center justify-center py-20">
      <div class="text-slate-400 text-sm">Loading dashboard…</div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth    = useAuthStore()
const data    = ref({})
const loading = ref(true)
const fmt     = (n) => Number(n || 0).toLocaleString()

onMounted(async () => {
  const { data: d } = await api.get('/dashboard')
  data.value = d
  loading.value = false
})
</script>
