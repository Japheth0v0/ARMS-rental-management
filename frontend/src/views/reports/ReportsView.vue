<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">📋 Reports</h1>
      <div class="flex items-center gap-3">
        <div><label class="form-label text-xs">Period</label>
          <input v-model="period" class="form-input w-28 font-mono text-sm" maxlength="7" @change="loadReport" />
        </div>
        <div><label class="form-label text-xs">Apartment</label>
          <select v-model="aptFilter" class="form-select w-40 text-sm" @change="loadReport">
            <option value="">All</option>
            <option v-for="a in apartments" :key="a.id" :value="a.id">{{ a.name }}</option>
          </select>
        </div>
        <button @click="downloadPDF" class="btn-accent mt-4 btn-sm">📄 Download PDF</button>
      </div>
    </div>

    <!-- Tabs -->
    <div class="flex gap-1 mb-5 bg-slate-100 p-1 rounded-xl w-fit">
      <button v-for="t in tabs" :key="t.key" @click="activeTab=t.key; loadReport()"
        class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
        :class="activeTab===t.key ? 'bg-white text-primary shadow-card' : 'text-muted hover:text-slate-700'">
        {{ t.label }}
      </button>
    </div>

    <div v-if="loading" class="text-center py-12 text-slate-400">Generating report…</div>

    <!-- Rent Collection -->
    <template v-if="!loading && activeTab==='rent' && report">
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <div class="stat-card"><div class="stat-label">Expected</div><div class="stat-value">KSh {{ fmt(report.total_expected) }}</div></div>
        <div class="stat-card"><div class="stat-label">Collected</div><div class="stat-value text-green-600">KSh {{ fmt(report.total_collected) }}</div></div>
        <div class="stat-card"><div class="stat-label">Arrears</div><div class="stat-value text-red-600">KSh {{ fmt(report.total_arrears) }}</div></div>
        <div class="stat-card"><div class="stat-label">Defaulters</div><div class="stat-value text-amber-600">{{ report.defaulter_count }}</div></div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Tenant</th><th>Phone</th><th>Unit</th><th>Type</th><th>Apartment</th><th>Rent</th><th>Paid</th><th>Balance</th><th>Penalty</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="t in report.tenants" :key="t.id" :class="t.is_defaulter ? 'bg-red-50' : ''">
              <td class="font-semibold">{{ t.tenant }}</td>
              <td class="text-xs">{{ t.phone }}</td>
              <td><span class="badge-blue">{{ t.unit }}</span></td>
              <td class="text-xs text-muted">{{ t.unit_type }}</td>
              <td class="text-xs text-muted">{{ t.apartment }}</td>
              <td>KSh {{ fmt(t.rent_amount) }}</td>
              <td class="text-green-700 font-medium">KSh {{ fmt(t.amount_paid) }}</td>
              <td :class="t.balance>0 ? 'text-red-600 font-bold' : 'text-green-600'">KSh {{ fmt(t.balance) }}</td>
              <td :class="t.penalty>0 ? 'text-red-500' : 'text-muted'">{{ t.penalty > 0 ? 'KSh '+fmt(t.penalty) : '—' }}</td>
              <td><span :class="t.is_defaulter ? 'badge-red' : 'badge-green'">{{ t.is_defaulter ? 'Defaulter' : 'Paid' }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- Defaulters -->
    <template v-if="!loading && activeTab==='defaulters' && report">
      <div v-if="!report.length" class="card text-center py-10">
        <div class="text-4xl mb-3">🎉</div>
        <div class="text-lg font-bold text-green-600">No defaulters this period!</div>
        <div class="text-sm text-slate-400 mt-1">All tenants have paid for {{ period }}</div>
      </div>
      <div v-else>
        <div class="alert-warning mb-4 text-sm p-3 rounded-lg">{{ report.length }} tenant(s) with unpaid rent for {{ period }}</div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Tenant</th><th>Phone</th><th>Unit</th><th>Apartment</th><th>Rent Due</th><th>Paid</th><th>Balance</th><th>Penalty</th><th>Total Owed</th><th>Days Overdue</th></tr></thead>
            <tbody>
              <tr v-for="d in report" :key="d.id">
                <td class="font-semibold">{{ d.name }}</td>
                <td class="text-xs">{{ d.phone }}</td>
                <td><span class="badge-blue">{{ d.unit }}</span></td>
                <td class="text-xs text-muted">{{ d.apartment }}</td>
                <td>KSh {{ fmt(d.rent_amount) }}</td>
                <td class="text-green-600">KSh {{ fmt(d.amount_paid) }}</td>
                <td class="text-red-600 font-semibold">KSh {{ fmt(d.balance) }}</td>
                <td class="text-red-500">{{ d.penalty > 0 ? 'KSh '+fmt(d.penalty) : '—' }}</td>
                <td class="font-bold text-red-700">KSh {{ fmt(d.total_owed) }}</td>
                <td class="text-amber-600 font-medium">{{ d.days_overdue }} days</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Occupancy -->
    <template v-if="!loading && activeTab==='occupancy' && report">
      <div v-for="apt in report" :key="apt.id" class="card mb-5">
        <div class="flex items-center justify-between mb-3">
          <div>
            <div class="font-display font-bold text-primary text-lg">{{ apt.name }}</div>
            <div class="text-xs text-muted">{{ apt.location }}</div>
          </div>
          <div class="text-right">
            <div class="text-3xl font-display font-bold" :class="apt.occupancy_pct>=80?'text-green-600':apt.occupancy_pct>=50?'text-amber-600':'text-red-600'">{{ apt.occupancy_pct }}%</div>
            <div class="text-xs text-muted">{{ apt.occupied }}/{{ apt.total_units }} occupied</div>
          </div>
        </div>
        <div class="h-3 bg-slate-100 rounded-full overflow-hidden mb-4">
          <div class="h-full bg-primary rounded-full transition-all" :style="`width:${apt.occupancy_pct}%`"></div>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Unit Type</th><th>Rent/mo</th><th>Total</th><th>Occupied</th><th>Vacant</th></tr></thead>
            <tbody>
              <tr v-for="t in apt.by_type" :key="t.type_name">
                <td class="font-medium">{{ t.type_name }}</td>
                <td>KSh {{ fmt(t.rent_amount) }}</td>
                <td>{{ t.total }}</td>
                <td class="text-green-600 font-semibold">{{ t.occupied }}</td>
                <td class="text-amber-600 font-semibold">{{ t.vacant }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Financial Summary -->
    <template v-if="!loading && activeTab==='financial' && report">
      <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
        <div class="card bg-primary text-white"><div class="text-xs text-white/60 uppercase mb-1">Rent</div><div class="text-2xl font-display font-bold">KSh {{ fmt(report.rent) }}</div></div>
        <div class="card bg-blue-600 text-white"><div class="text-xs text-white/60 uppercase mb-1">Water</div><div class="text-2xl font-display font-bold">KSh {{ fmt(report.water) }}</div></div>
        <div class="card bg-emerald-600 text-white"><div class="text-xs text-white/60 uppercase mb-1">Service Charges</div><div class="text-2xl font-display font-bold">KSh {{ fmt(report.service_charge) }}</div></div>
        <div class="card bg-red-500 text-white"><div class="text-xs text-white/60 uppercase mb-1">Penalties</div><div class="text-2xl font-display font-bold">KSh {{ fmt(report.penalties) }}</div></div>
        <div class="card bg-accent text-white col-span-2"><div class="text-xs text-white/60 uppercase mb-1">Grand Total Collected</div><div class="text-3xl font-display font-bold">KSh {{ fmt(report.total) }}</div></div>
      </div>
      <div class="card">
        <div class="section-title">By Payment Mode</div>
        <div class="grid grid-cols-3 gap-4 text-center">
          <div><div class="text-2xl font-bold text-green-600">KSh {{ fmt(report.by_mode?.mpesa) }}</div><div class="text-xs text-muted uppercase mt-1">M-Pesa</div></div>
          <div><div class="text-2xl font-bold text-amber-600">KSh {{ fmt(report.by_mode?.cash) }}</div><div class="text-xs text-muted uppercase mt-1">Cash</div></div>
          <div><div class="text-2xl font-bold text-blue-600">KSh {{ fmt(report.by_mode?.bank_transfer) }}</div><div class="text-xs text-muted uppercase mt-1">Bank Transfer</div></div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { format } from 'date-fns'

const period    = ref(format(new Date(),'yyyy-MM'))
const aptFilter = ref('')
const activeTab = ref('rent')
const report    = ref(null)
const loading   = ref(false)
const apartments= ref([])
const fmt       = (n) => Number(n||0).toLocaleString()

const tabs = [
  { key:'rent',       label:'Rent Collection' },
  { key:'defaulters', label:'Defaulters' },
  { key:'occupancy',  label:'Occupancy' },
  { key:'financial',  label:'Financial Summary' },
]

const endpoints = {
  rent:      '/reports/rent-collection',
  defaulters:'/reports/defaulters',
  occupancy: '/reports/occupancy',
  financial: '/reports/financial-summary',
}

async function loadReport() {
  loading.value=true; report.value=null
  const params = { period: period.value }
  if (aptFilter.value) params.apartment_id = aptFilter.value
  const { data } = await api.get(endpoints[activeTab.value], { params })
  report.value = data
  loading.value = false
}

function downloadPDF() {
  const tabLabel = tabs.find(t=>t.key===activeTab.value)?.label || ''
  const html = buildReportHtml(tabLabel)
  const w = window.open('', '_blank')
  w.document.write(html)
  w.document.close()
  setTimeout(() => w.print(), 600)
}

function buildReportHtml(tabLabel) {
  let body = ''
  if (activeTab.value==='rent' && report.value?.tenants) {
    const r = report.value
    body = `<p><strong>Expected:</strong> KSh ${Number(r.total_expected).toLocaleString()} &nbsp;|&nbsp;
      <strong>Collected:</strong> KSh ${Number(r.total_collected).toLocaleString()} &nbsp;|&nbsp;
      <strong>Arrears:</strong> KSh ${Number(r.total_arrears).toLocaleString()} &nbsp;|&nbsp;
      <strong>Defaulters:</strong> ${r.defaulter_count}</p>
    <table><thead><tr><th>Tenant</th><th>Unit</th><th>Type</th><th>Rent</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
    <tbody>${r.tenants.map(t=>`<tr style="background:${t.is_defaulter?'#fff5f5':''}">
      <td>${t.tenant}</td><td>${t.unit}</td><td>${t.unit_type||''}</td>
      <td>KSh ${Number(t.rent_amount).toLocaleString()}</td>
      <td>KSh ${Number(t.amount_paid).toLocaleString()}</td>
      <td style="color:${t.balance>0?'#dc2626':'#16a34a'};font-weight:bold">KSh ${Number(t.balance).toLocaleString()}</td>
      <td>${t.is_defaulter?'DEFAULTER':'PAID'}</td></tr>`).join('')}</tbody></table>`
  } else if (activeTab.value==='defaulters' && report.value) {
    body = `<table><thead><tr><th>Tenant</th><th>Unit</th><th>Rent Due</th><th>Balance</th><th>Penalty</th><th>Total Owed</th><th>Days Overdue</th></tr></thead>
    <tbody>${(report.value||[]).map(d=>`<tr>
      <td>${d.name}</td><td>${d.unit}</td><td>KSh ${Number(d.rent_amount).toLocaleString()}</td>
      <td style="color:#dc2626;font-weight:bold">KSh ${Number(d.balance).toLocaleString()}</td>
      <td>KSh ${Number(d.penalty).toLocaleString()}</td>
      <td style="color:#dc2626;font-weight:700">KSh ${Number(d.total_owed).toLocaleString()}</td>
      <td>${d.days_overdue} days</td></tr>`).join('')}</tbody></table>`
  } else if (activeTab.value==='financial' && report.value) {
    const r = report.value
    body = `<table style="width:50%"><tr><td><strong>Rent</strong></td><td>KSh ${Number(r.rent).toLocaleString()}</td></tr>
      <tr><td><strong>Water</strong></td><td>KSh ${Number(r.water).toLocaleString()}</td></tr>
      <tr><td><strong>Service Charges</strong></td><td>KSh ${Number(r.service_charge).toLocaleString()}</td></tr>
      <tr><td><strong>Penalties</strong></td><td>KSh ${Number(r.penalties).toLocaleString()}</td></tr>
      <tr style="background:#1a3a5c;color:white"><td><strong>TOTAL</strong></td><td><strong>KSh ${Number(r.total).toLocaleString()}</strong></td></tr>
      <tr><td colspan="2" style="padding-top:12px"><strong>By Mode:</strong> M-Pesa KSh ${Number(r.by_mode?.mpesa).toLocaleString()} | Cash KSh ${Number(r.by_mode?.cash).toLocaleString()} | Bank KSh ${Number(r.by_mode?.bank_transfer).toLocaleString()}</td></tr></table>`
  }
  return `<!DOCTYPE html><html><head><title>ARMS – ${tabLabel}</title>
<style>body{font-family:Arial,sans-serif;padding:24px;color:#1a1a2e}h1{color:#1a3a5c;margin-bottom:4px}
table{width:100%;border-collapse:collapse;margin-top:16px;font-size:12px}
th{background:#1a3a5c;color:white;padding:8px 6px;text-align:left}
td{padding:6px;border-bottom:1px solid #eee}tr:hover{background:#f8f9fa}
@media print{body{padding:0}}</style></head>
<body><h1>ARMS — ${tabLabel}</h1>
<p style="color:#666;font-size:12px">Period: <strong>${period.value}</strong> &nbsp;|&nbsp; Generated: ${new Date().toLocaleString()}</p>
<hr style="border-color:#ddd;margin:12px 0"/>${body}</body></html>`
}

onMounted(async () => {
  const { data } = await api.get('/apartments'); apartments.value=data; await loadReport()
})
</script>
