<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">🏢 Apartments</h1>
      <button v-if="auth.isLandlord" @click="openAdd" class="btn-primary">+ Add Apartment</button>
    </div>

    <!-- Tabs: Active / Sold -->
    <div v-if="auth.isLandlord" class="flex gap-1 mb-5 bg-slate-100 p-1 rounded-xl w-fit">
      <button @click="tab='active'" class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
        :class="tab==='active' ? 'bg-white text-primary shadow-card' : 'text-muted hover:text-slate-700'">
        Active ({{ activeApts.length }})
      </button>
      <button @click="tab='sold'" class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
        :class="tab==='sold' ? 'bg-white text-primary shadow-card' : 'text-muted hover:text-slate-700'">
        Sold ({{ soldApts.length }})
      </button>
    </div>

    <div v-if="loading" class="text-center py-16 text-slate-400">Loading…</div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
      <div v-for="apt in shownApts" :key="apt.id"
        class="card hover:shadow-elevated transition-shadow"
        :class="{ 'opacity-60 border-dashed': !apt.is_active }">

        <div class="flex items-start justify-between mb-3">
          <div>
            <div class="font-display font-bold text-primary text-base">{{ apt.name }}</div>
            <div class="text-xs text-muted mt-0.5">📍 {{ apt.location }}</div>
          </div>
          <span :class="apt.is_active ? 'badge-green' : 'badge-red'">{{ apt.is_active ? 'Active' : 'Sold' }}</span>
        </div>

        <!-- Occupancy stats -->
        <div class="grid grid-cols-3 gap-2 mb-3">
          <div class="text-center bg-slate-50 rounded-lg py-2">
            <div class="text-lg font-display font-bold text-slate-700">{{ apt.units?.length || 0 }}</div>
            <div class="text-[10px] text-muted uppercase tracking-wide">Total</div>
          </div>
          <div class="text-center bg-green-50 rounded-lg py-2">
            <div class="text-lg font-display font-bold text-green-700">{{ apt.occupied_count || 0 }}</div>
            <div class="text-[10px] text-muted uppercase tracking-wide">Occupied</div>
          </div>
          <div class="text-center bg-amber-50 rounded-lg py-2">
            <div class="text-lg font-display font-bold text-amber-700">{{ apt.vacant_count || 0 }}</div>
            <div class="text-[10px] text-muted uppercase tracking-wide">Vacant</div>
          </div>
        </div>

        <!-- Unit types pricing -->
        <div v-if="apt.unit_types?.length" class="mb-3 pt-3 border-t border-slate-100">
          <div class="text-[10px] text-muted uppercase tracking-wide mb-1.5">Unit Types</div>
          <div class="flex flex-wrap gap-1">
            <span v-for="ut in apt.unit_types" :key="ut.id"
              class="text-xs bg-primary-50 text-primary px-2 py-0.5 rounded-full font-medium">
              {{ ut.name }}: KSh {{ fmt(ut.rent_amount) }}
            </span>
          </div>
        </div>

        <div class="flex items-center justify-between text-xs text-muted pt-2 border-t border-slate-100 mb-3">
          <span>💧 KSh {{ apt.water_rate }}/m³</span>
          <span>{{ apt.caretakers?.length ? '👤 ' + apt.caretakers.map(c=>c.name).join(', ') : '👤 No caretaker' }}</span>
        </div>

        <div class="flex gap-2" v-if="auth.isLandlord && apt.is_active">
          <router-link :to="`/apartments/${apt.id}`" class="btn btn-sm btn-primary flex-1 justify-center">Manage</router-link>
          <button @click="openSell(apt)" class="btn btn-sm btn-danger">Sell</button>
        </div>
        <div v-else-if="apt.is_active">
          <router-link :to="`/apartments/${apt.id}`" class="btn btn-sm btn-outline w-full justify-center">View</router-link>
        </div>
        <div v-else class="text-xs text-muted">Sold on {{ apt.sold_date }}</div>
      </div>
    </div>

    <!-- Add Apartment -->
    <AppModal v-model="showAdd" title="Add New Apartment" max-width="560px">
      <form @submit.prevent="submitAdd" class="space-y-4">
        <div><label class="form-label">Apartment Name *</label><input v-model="form.name" class="form-input" required placeholder="e.g. Sunrise Apartments" /></div>
        <div><label class="form-label">Location *</label><input v-model="form.location" class="form-input" required placeholder="e.g. Kasarani, Nairobi" /></div>
        <div><label class="form-label">Full Address</label><textarea v-model="form.address" class="form-input" rows="2" /></div>
        <div><label class="form-label">Water Rate (KSh per m³) *</label><input v-model.number="form.water_rate" type="number" min="0" step="0.01" class="form-input" required /></div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="showAdd=false" class="btn-outline">Cancel</button>
          <button type="submit" :disabled="submitting" class="btn-primary">{{ submitting ? 'Saving…' : 'Add Apartment' }}</button>
        </div>
      </form>
    </AppModal>

    <!-- Sell Modal -->
    <AppModal v-model="showSell" title="Mark Apartment as Sold">
      <div v-if="selectedApt" class="space-y-4">
        <div class="alert-warning text-sm p-3 rounded-lg">
          <strong>{{ selectedApt.name }}</strong> will be removed from your active list. All historical data is preserved.
        </div>
        <div><label class="form-label">Notes (optional)</label>
          <textarea v-model="sellNotes" class="form-input" rows="2" placeholder="e.g. Sold to John Mwangi, May 2025" />
        </div>
        <div v-if="formError" class="alert-error text-sm">{{ formError }}</div>
        <div class="flex justify-end gap-3">
          <button @click="showSell=false" class="btn-outline">Cancel</button>
          <button @click="confirmSell" :disabled="submitting" class="btn-danger">{{ submitting ? 'Processing…' : 'Confirm Sale' }}</button>
        </div>
      </div>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import AppModal from '@/components/shared/AppModal.vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/notifications'

const auth       = useAuthStore()
const toast      = useToastStore()
const apartments = ref([])
const loading    = ref(true)
const tab        = ref('active')
const showAdd    = ref(false)
const showSell   = ref(false)
const submitting = ref(false)
const formError  = ref('')
const selectedApt= ref(null)
const sellNotes  = ref('')
const form       = ref({ name:'', location:'', address:'', water_rate:60 })
const fmt        = (n) => Number(n||0).toLocaleString()

const activeApts = computed(() => apartments.value.filter(a => a.is_active))
const soldApts   = computed(() => apartments.value.filter(a => !a.is_active))
const shownApts  = computed(() => auth.isLandlord ? (tab.value==='active' ? activeApts.value : soldApts.value) : apartments.value)

async function load() {
  loading.value = true
  const { data } = await api.get('/apartments')
  apartments.value = data
  loading.value = false
}

async function submitAdd() {
  submitting.value = true; formError.value = ''
  try { await api.post('/apartments', form.value); toast.success('Apartment added.'); showAdd.value=false; load() }
  catch(e) { formError.value = e.response?.data?.message || 'Error.' }
  finally { submitting.value = false }
}

function openAdd() { form.value={name:'',location:'',address:'',water_rate:60}; formError.value=''; showAdd.value=true }
function openSell(apt) { selectedApt.value=apt; sellNotes.value=''; formError.value=''; showSell.value=true }

async function confirmSell() {
  submitting.value = true; formError.value = ''
  try {
    await api.post(`/apartments/${selectedApt.value.id}/sell`, { sold_notes: sellNotes.value })
    toast.success('Apartment marked as sold.'); showSell.value=false; load()
  } catch(e) { formError.value = e.response?.data?.message || 'Error.' }
  finally { submitting.value = false }
}

onMounted(load)
</script>
