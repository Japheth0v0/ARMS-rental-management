<template>
  <div>
    <div class="page-header">
      <div class="flex items-center gap-3">
        <router-link to="/tenants" class="btn-outline btn-sm">← Back</router-link>
        <h1 class="page-title">{{ tenant?.name }}</h1>
        <span v-if="tenant" :class="{ 'badge-green': tenant.status==='active', 'badge-slate': tenant.status==='moved_out', 'badge-red': tenant.status==='blacklisted' }">{{ tenant.status }}</span>
      </div>
    </div>

    <div v-if="loading" class="text-center py-16 text-slate-400">Loading…</div>
    <template v-else-if="tenant">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <!-- Profile -->
        <div class="card lg:col-span-2">
          <div class="section-title">Tenant Details</div>
          <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <div><span class="text-muted">Phone</span><div class="font-medium">{{ tenant.phone }}</div></div>
            <div><span class="text-muted">Email</span><div class="font-medium">{{ tenant.email || '—' }}</div></div>
            <div><span class="text-muted">National ID</span><div class="font-mono">{{ tenant.national_id }}</div></div>
            <div><span class="text-muted">Unit</span><div class="font-medium">{{ tenant.unit?.unit_number }} ({{ tenant.unit?.unit_type?.name }})</div></div>
            <div><span class="text-muted">Move In</span><div>{{ tenant.move_in_date }}</div></div>
            <div><span class="text-muted">Move Out</span><div>{{ tenant.move_out_date || '—' }}</div></div>
            <div><span class="text-muted">Lease End</span><div>{{ tenant.lease_end_date || '—' }}</div></div>
            <div><span class="text-muted">Monthly Rent</span><div class="font-bold text-primary">KSh {{ fmt(tenant.unit?.unit_type?.rent_amount) }}</div></div>
            <div><span class="text-muted">Next of Kin</span><div>{{ tenant.next_of_kin_name || '—' }}</div></div>
            <div><span class="text-muted">NOK Phone</span><div>{{ tenant.next_of_kin_phone || '—' }}</div></div>
          </div>
        </div>
        <!-- Deposit & balance -->
        <div class="space-y-4">
          <div class="card">
            <div class="section-title">Security Deposit</div>
            <div class="text-2xl font-display font-bold text-primary">KSh {{ fmt(tenant.deposit_amount) }}</div>
            <div class="mt-1"><span :class="{ 'badge-slate': tenant.deposit_status==='held', 'badge-amber': tenant.deposit_status==='partially_refunded', 'badge-green': tenant.deposit_status==='fully_refunded' }">{{ tenant.deposit_status.replace(/_/g,' ') }}</span></div>
            <div v-if="tenant.deposit_refund_amount" class="text-sm mt-2 text-green-600">Refund: KSh {{ fmt(tenant.deposit_refund_amount) }}</div>
          </div>
          <div class="card" v-if="balance">
            <div class="section-title">Balance ({{ currentPeriod }})</div>
            <div class="space-y-1 text-sm">
              <div class="flex justify-between"><span class="text-muted">Rent</span><span>KSh {{ fmt(balance.rent) }}</span></div>
              <div class="flex justify-between"><span class="text-muted">Water</span><span>KSh {{ fmt(balance.water) }}</span></div>
              <div class="flex justify-between"><span class="text-muted">Service Charge</span><span>KSh {{ fmt(balance.service_charge) }}</span></div>
              <div class="flex justify-between"><span class="text-muted">Penalty</span><span :class="balance.penalty>0?'text-red-600':''">KSh {{ fmt(balance.penalty) }}</span></div>
              <div class="flex justify-between"><span class="text-muted">Paid</span><span class="text-green-600">KSh {{ fmt(balance.paid) }}</span></div>
              <div class="flex justify-between border-t pt-1 font-bold"><span>Balance Due</span><span :class="balance.balance>0?'text-red-600':'text-green-600'">KSh {{ fmt(balance.balance) }}</span></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Payment history -->
      <div class="card">
        <div class="section-title">Payment History</div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Receipt</th><th>Type</th><th>Mode</th><th>Amount</th><th>Period</th><th>Date</th></tr></thead>
            <tbody>
              <tr v-if="!tenant.payments?.length"><td colspan="6" class="text-center py-6 text-slate-400">No payments recorded.</td></tr>
              <tr v-for="p in tenant.payments" :key="p.id">
                <td class="font-mono text-xs text-primary">{{ p.receipt_number }}</td>
                <td class="capitalize text-sm">{{ p.payment_type.replace('_',' ') }}</td>
                <td class="uppercase text-xs">{{ p.payment_mode }}</td>
                <td class="font-semibold text-green-700">KSh {{ fmt(p.amount) }}</td>
                <td class="font-mono text-xs">{{ p.period_month }}</td>
                <td class="text-xs text-muted">{{ p.payment_date }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'

const route         = useRoute()
const tenant        = ref(null)
const balance       = ref(null)
const loading       = ref(true)
const currentPeriod = new Date().toISOString().slice(0,7)
const fmt           = (n) => Number(n||0).toLocaleString()

onMounted(async () => {
  const [t, b] = await Promise.all([
    api.get(`/tenants/${route.params.id}`),
    api.get(`/tenants/${route.params.id}/balance`),
  ])
  tenant.value  = t.data
  balance.value = b.data
  loading.value = false
})
</script>
