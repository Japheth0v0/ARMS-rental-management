<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">💳 Payments</h1>
      <button @click="openAdd" class="btn-primary">+ Record Payment</button>
    </div>

    <div class="card mb-4 flex flex-wrap gap-3 items-end">
      <div><label class="form-label">Period</label><input v-model="filters.period_month" class="form-input w-32 font-mono" maxlength="7" placeholder="YYYY-MM" @change="load" /></div>
      <div><label class="form-label">Apartment</label>
        <select v-model="filters.apartment_id" class="form-select w-44" @change="load">
          <option value="">All</option>
          <option v-for="a in apartments" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
      </div>
      <div><label class="form-label">Type</label>
        <select v-model="filters.payment_type" class="form-select w-36" @change="load">
          <option value="">All Types</option>
          <option value="rent">Rent</option>
          <option value="water">Water</option>
          <option value="service_charge">Service Charge</option>
          <option value="penalty">Penalty</option>
          <option value="deposit">Deposit</option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
      <div class="stat-card"><div class="stat-label">Records</div><div class="stat-value">{{ payments.data?.length || 0 }}</div></div>
      <div class="stat-card"><div class="stat-label">Total</div><div class="stat-value text-green-600">KSh {{ fmt(total) }}</div></div>
      <div class="stat-card"><div class="stat-label">M-Pesa</div><div class="stat-value text-primary">{{ mpesaCount }}</div></div>
      <div class="stat-card"><div class="stat-label">Cash</div><div class="stat-value text-amber-600">{{ cashCount }}</div></div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Receipt</th><th>Tenant</th><th>Unit</th><th>Type</th><th>Mode</th><th>Reference</th><th>Period</th><th>Amount</th><th>PDF</th></tr></thead>
        <tbody>
          <tr v-if="loading"><td colspan="9" class="text-center py-8 text-slate-400">Loading…</td></tr>
          <tr v-else-if="!payments.data?.length"><td colspan="9" class="text-center py-8 text-slate-400">No payments found.</td></tr>
          <tr v-for="p in payments.data" :key="p.id">
            <td class="font-mono text-xs text-primary font-semibold">{{ p.receipt_number }}</td>
            <td class="font-medium">{{ p.tenant?.name }}</td>
            <td><span class="badge-blue">{{ p.unit?.unit_number }}</span></td>
            <td><span class="badge-slate capitalize text-xs">{{ p.payment_type?.replace('_',' ') }}</span></td>
            <td><span class="uppercase text-[10px] font-bold" :class="{ 'text-green-600':p.payment_mode==='mpesa', 'text-amber-600':p.payment_mode==='cash', 'text-blue-600':p.payment_mode==='bank_transfer' }">{{ p.payment_mode }}</span></td>
            <td class="font-mono text-xs text-muted">{{ p.reference_number }}</td>
            <td class="font-mono text-xs">{{ p.period_month }}</td>
            <td class="font-bold text-green-700">KSh {{ fmt(p.amount) }}</td>
            <td><button @click="printReceipt(p)" class="btn btn-sm btn-outline text-xs">📄 Receipt</button></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="payments.last_page > 1" class="flex justify-center gap-1 mt-4">
      <button v-for="pg in payments.last_page" :key="pg" @click="currentPage=pg; load()"
        class="btn btn-sm" :class="pg===currentPage ? 'btn-primary' : 'btn-outline'">{{ pg }}</button>
    </div>

    <!-- Record Payment Modal -->
    <AppModal v-model="showAdd" title="Record Payment" max-width="560px">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div>
          <label class="form-label">Tenant *</label>
          <select v-model="form.tenant_id" class="form-select" required>
            <option value="">Select tenant…</option>
            <option v-for="t in activeTenants" :key="t.id" :value="t.id">
              {{ t.name }} — Unit {{ t.unit?.unit_number }} ({{ t.apartment?.name }})
            </option>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="form-label">Payment Type *</label>
            <select v-model="form.payment_type" class="form-select" required>
              <option value="">Select…</option>
              <option value="rent">Rent</option>
              <option value="water">Water</option>
              <option value="service_charge">Service Charge</option>
              <option value="penalty">Penalty</option>
              <option value="deposit">Deposit</option>
            </select>
          </div>
          <div><label class="form-label">Payment Mode *</label>
            <select v-model="form.payment_mode" class="form-select" required>
              <option value="">Select…</option>
              <option value="mpesa">M-Pesa</option>
              <option value="cash">Cash</option>
              <option value="bank_transfer">Bank Transfer</option>
            </select>
          </div>
          <div><label class="form-label">Amount (KSh) *</label><input v-model.number="form.amount" type="number" min="1" class="form-input" required /></div>
          <div><label class="form-label">Period (YYYY-MM) *</label><input v-model="form.period_month" class="form-input font-mono" maxlength="7" required /></div>
          <div><label class="form-label">Payment Date *</label><input v-model="form.payment_date" type="date" class="form-input" required /></div>
          <div>
            <label class="form-label">
              Reference No.
              <span v-if="form.payment_mode==='mpesa'||form.payment_mode==='bank_transfer'" class="text-red-500">*</span>
            </label>
            <input v-model="form.reference_number" class="form-input font-mono"
              :placeholder="form.payment_mode==='cash' ? 'N/A (auto)' : 'M-Pesa/Bank ref'" />
          </div>
        </div>
        <div><label class="form-label">Notes</label><textarea v-model="form.notes" class="form-input" rows="2" /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Record Payment' }}</button>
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

const toast         = useToastStore()
const payments      = ref({ data:[], last_page:1, current_page:1 })
const apartments    = ref([])
const activeTenants = ref([])
const loading       = ref(true)
const showAdd       = ref(false)
const submitting    = ref(false)
const formError     = ref('')
const currentPage   = ref(1)
const filters       = ref({ period_month: '', apartment_id:'', payment_type:'' })
const fmt           = (n) => Number(n||0).toLocaleString()

const total      = computed(() => (payments.value.data||[]).reduce((s,p) => s+parseFloat(p.amount||0), 0))
const mpesaCount = computed(() => (payments.value.data||[]).filter(p=>p.payment_mode==='mpesa').length)
const cashCount  = computed(() => (payments.value.data||[]).filter(p=>p.payment_mode==='cash').length)

const form = ref({ tenant_id:'', payment_type:'', payment_mode:'', amount:'', period_month:format(new Date(),'yyyy-MM'), payment_date:format(new Date(),'yyyy-MM-dd'), reference_number:'', notes:'' })

async function load() {
  loading.value = true
  const params = { page: currentPage.value, ...Object.fromEntries(Object.entries(filters.value).filter(([,v])=>v)) }
  const { data } = await api.get('/payments', { params })
  payments.value = data; loading.value = false
}

async function openAdd() {
  const { data } = await api.get('/tenants', { params: { status:'active' } })
  activeTenants.value = data
  form.value = { tenant_id:'', payment_type:'', payment_mode:'', amount:'', period_month:format(new Date(),'yyyy-MM'), payment_date:format(new Date(),'yyyy-MM-dd'), reference_number:'', notes:'' }
  formError.value=''; showAdd.value=true
}

async function submitAdd() {
  submitting.value=true; formError.value=''
  try {
    await api.post('/payments', form.value)
    toast.success('Payment recorded.'); showAdd.value=false; load()
  } catch(e) { formError.value = e.response?.data?.message||'Error.' }
  finally { submitting.value=false }
}

async function printReceipt(p) {
  try {
    const { data } = await api.get(`/payments/${p.id}/receipt`)
    const html = buildReceiptHtml(data)
    const w = window.open('', '_blank', 'width=500,height=700')
    w.document.write(html)
    w.document.close()
    setTimeout(() => w.print(), 600)
  } catch { toast.error('Could not load receipt.') }
}

function buildReceiptHtml(d) {
  return `<!DOCTYPE html><html><head><title>Receipt ${d.receipt_number}</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:'Arial',sans-serif;padding:32px;max-width:420px;margin:auto;color:#1a1a2e}
  .logo{font-size:22px;font-weight:700;color:#1a3a5c;text-align:center}
  .sub{text-align:center;color:#888;font-size:11px;margin-top:2px}
  .apt{text-align:center;font-size:12px;color:#555;margin:4px 0 16px}
  .rcpt{text-align:center;margin:0 auto 16px;display:inline-block;border:1.5px solid #1a3a5c;color:#1a3a5c;padding:4px 18px;border-radius:20px;font-size:12px;font-weight:700;letter-spacing:1px;width:100%}
  .divider{border-top:1.5px dashed #ddd;margin:12px 0}
  .row{display:flex;justify-content:space-between;padding:4px 0;font-size:12px}
  .label{color:#888}.value{font-weight:600;max-width:55%;text-align:right}
  .amount{text-align:center;font-size:28px;font-weight:700;color:#1a3a5c;margin:14px 0}
  .footer{text-align:center;font-size:10px;color:#aaa;margin-top:20px}
  .badge{background:#e8f0fb;color:#1a3a5c;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:700}
  @media print{body{padding:12px}}
</style></head><body>
<div class="logo">ARMS</div>
<div class="sub">Automated Rental Management System</div>
<div class="apt">${d.apartment_name} — ${d.apartment_location}</div>
<div class="rcpt">${d.receipt_number}</div>
<div class="row"><span class="label">Tenant</span><span class="value">${d.tenant_name}</span></div>
<div class="row"><span class="label">Phone</span><span class="value">${d.tenant_phone}</span></div>
<div class="row"><span class="label">National ID</span><span class="value">${d.tenant_national_id}</span></div>
<div class="row"><span class="label">Unit</span><span class="value">${d.unit_number} (${d.unit_type})</span></div>
<div class="divider"></div>
<div class="row"><span class="label">Payment For</span><span class="value"><span class="badge">${d.payment_type.toUpperCase().replace(/_/g,' ')}</span></span></div>
<div class="row"><span class="label">Payment Mode</span><span class="value">${d.payment_mode.toUpperCase()}</span></div>
<div class="row"><span class="label">Reference No.</span><span class="value" style="font-family:monospace">${d.reference_number}</span></div>
<div class="row"><span class="label">Date</span><span class="value">${d.payment_date}</span></div>
<div class="row"><span class="label">Period</span><span class="value">${d.period_month}</span></div>
<div class="divider"></div>
<div class="amount">KSh ${Number(d.amount).toLocaleString()}</div>
<div class="divider"></div>
<div class="row"><span class="label">Landlord</span><span class="value">${d.landlord_name}</span></div>
<div class="row"><span class="label">Recorded by</span><span class="value">${d.recorded_by}</span></div>
${d.notes ? `<div class="row"><span class="label">Notes</span><span class="value">${d.notes}</span></div>` : ''}
<div class="footer">Generated ${d.generated_at}<br/>This is an official payment receipt. Keep for your records.</div>
</body></html>`
}

onMounted(async () => {
  const { data } = await api.get('/apartments'); apartments.value=data; await load()
})
</script>
