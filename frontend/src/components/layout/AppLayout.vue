<template>
  <div class="flex h-screen overflow-hidden bg-[#f5f7fb]">

    <div v-if="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-primary-900/40 backdrop-blur-sm lg:hidden"></div>

    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 z-40 w-64 flex-shrink-0 flex flex-col bg-gradient-to-b from-primary-800 via-primary-700 to-primary-900 overflow-y-auto transition-transform duration-300 lg:static lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

      <!-- Logo -->
      <div class="px-5 py-5 border-b border-white/10">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-accent shadow-lg shadow-black/10 flex items-center justify-center font-display font-bold text-white text-sm flex-shrink-0">A</div>
          <div>
            <div class="font-display font-bold text-white text-sm">ARMS</div>
            <div class="text-[10px] text-white/40 uppercase tracking-wider">Rental Manager</div>
          </div>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 px-3 py-4 space-y-0.5">

        <!-- SUPER ADMIN -->
        <template v-if="auth.isSuperAdmin">
          <NavLink to="/dashboard" icon="▦">Dashboard</NavLink>
          <NavLink to="/admin"     icon="👑">Manage Landlords</NavLink>
          <NavLink to="/settings"  icon="⚙️">Settings</NavLink>
        </template>

        <!-- LANDLORD -->
        <template v-else-if="auth.isLandlord">
          <NavLink to="/dashboard"   icon="▦">Dashboard</NavLink>
          <NavLink to="/apartments"  icon="⌂">Apartments</NavLink>
          <NavLink to="/units"       icon="▤">Units</NavLink>
          <NavLink to="/tenants"     icon="◉">Tenants</NavLink>
          <NavLink to="/payments"    icon="◫">Payments</NavLink>
          <NavLink to="/water"       icon="≈">Water Billing</NavLink>
          <NavLink to="/maintenance" icon="⌘">Maintenance</NavLink>
          <NavLink to="/inspections" icon="⌕">Inspections</NavLink>
          <div class="pt-3 pb-1 px-3 text-[10px] text-white/30 uppercase tracking-widest">Reports & Admin</div>
          <NavLink to="/reports"     icon="▧">Reports</NavLink>
          <NavLink to="/users"       icon="◌">Caretakers</NavLink>
          <NavLink to="/settings"    icon="⚙️">Settings</NavLink>
        </template>

        <!-- CARETAKER -->
        <template v-else-if="auth.isCaretaker">
          <NavLink to="/dashboard"   icon="▦">Dashboard</NavLink>
          <NavLink to="/apartments"  icon="⌂">My Apartment</NavLink>
          <NavLink to="/units"       icon="▤">Units</NavLink>
          <NavLink to="/tenants"     icon="◉">Tenants</NavLink>
          <NavLink to="/payments"    icon="◫">Payments</NavLink>
          <NavLink to="/water"       icon="≈">Water Readings</NavLink>
          <NavLink to="/maintenance" icon="⌘">Maintenance</NavLink>
          <NavLink to="/inspections" icon="⌕">Inspections</NavLink>
          <NavLink to="/settings"    icon="⚙️">Settings</NavLink>
        </template>

      </nav>

      <!-- Caretaker: show assigned apartment -->
      <div v-if="auth.isCaretaker && auth.assignedApartments.length" class="mx-3 mb-2 px-3 py-2 rounded-lg bg-white/5">
        <div class="text-[10px] text-white/30 uppercase tracking-wider mb-1">Assigned to</div>
        <div v-for="apt in auth.assignedApartments" :key="apt.id" class="text-xs text-white/80 font-medium truncate">🏢 {{ apt.name }}</div>
      </div>

      <!-- User pill -->
      <div class="px-3 py-4 border-t border-white/10">
        <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-white/5">
          <div class="w-7 h-7 rounded-full bg-accent flex items-center justify-center text-xs font-bold text-white flex-shrink-0">
            {{ auth.user?.name?.charAt(0)?.toUpperCase() }}
          </div>
          <div class="flex-1 min-w-0">
            <div class="text-xs font-semibold text-white truncate">{{ auth.user?.name }}</div>
            <div class="text-[10px] text-white/40 capitalize">{{ roleLabel }}</div>
          </div>
          <button @click="doLogout" title="Logout" class="text-white/30 hover:text-white transition text-sm">⏻</button>
        </div>
      </div>
    </aside>

    <!-- Main content area -->
    <div class="flex-1 flex flex-col overflow-hidden lg:min-w-0">

      <!-- Top bar -->
      <header class="h-16 bg-white/90 backdrop-blur border-b border-slate-200/70 flex items-center justify-between px-4 lg:px-7 flex-shrink-0">
        <div class="flex items-center gap-3">
          <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-primary hover:bg-primary-50" aria-label="Open navigation">☰</button>
          <div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-[.12em] hidden sm:block">Property management</div>
            <div class="text-sm text-slate-600 font-semibold">{{ todayStr }}</div>
          </div>
        </div>
        <!-- Notification bell -->
        <div class="relative" ref="bellRef">
          <button @click="showNotifs = !showNotifs" class="relative p-2.5 rounded-xl text-primary hover:bg-primary-50 transition" aria-label="Notifications">
            <span class="text-lg">♢</span>
            <span v-if="notifStore.unreadCount > 0"
              class="absolute -top-0.5 -right-0.5 bg-red-500 text-white text-[9px] font-bold rounded-full min-w-4 h-4 flex items-center justify-center px-1">
              {{ notifStore.unreadCount > 9 ? '9+' : notifStore.unreadCount }}
            </span>
          </button>
          <!-- Dropdown -->
          <transition name="fade">
            <div v-if="showNotifs"
              class="absolute right-0 top-full mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-slate-100 z-50 overflow-hidden">
              <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100">
                <span class="text-sm font-semibold text-primary">Notifications</span>
                <button @click="notifStore.markAllRead()" class="text-xs text-primary hover:underline">Mark all read</button>
              </div>
              <div class="max-h-80 overflow-y-auto divide-y divide-slate-50">
                <div v-if="!notifStore.list.length" class="py-8 text-center text-sm text-slate-400">All caught up! 🎉</div>
                <div v-for="n in notifStore.list.slice(0,20)" :key="n.id"
                  class="px-4 py-3 cursor-pointer hover:bg-slate-50 transition"
                  :class="{ 'bg-primary-50/50': !n.is_read }"
                  @click="notifStore.markRead(n.id)">
                  <div class="flex gap-2 items-start">
                    <span class="text-base mt-0.5">{{ notifEmoji(n.type) }}</span>
                    <div class="flex-1 min-w-0">
                      <div class="text-xs font-semibold text-slate-800">{{ n.title }}</div>
                      <div class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ n.message }}</div>
                      <div class="text-[10px] text-slate-400 mt-1">{{ timeAgo(n.created_at) }}</div>
                    </div>
                    <div v-if="!n.is_read" class="w-2 h-2 bg-primary rounded-full flex-shrink-0 mt-1"></div>
                  </div>
                </div>
              </div>
            </div>
          </transition>
        </div>
      </header>

      <!-- Page content -->
      <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
        <router-view v-slot="{ Component }">
          <transition name="fade" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </main>
    </div>

    <!-- Toast notifications -->
    <div class="fixed bottom-6 right-6 space-y-2 z-[100]">
      <transition-group name="slide-up">
        <div v-for="t in toastStore.toasts" :key="t.id"
          class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-elevated text-sm font-medium min-w-64 max-w-sm"
          :class="{
            'bg-green-500 text-white': t.type==='success',
            'bg-red-500 text-white':   t.type==='error',
            'bg-amber-500 text-white': t.type==='warning',
            'bg-blue-500 text-white':  t.type==='info',
          }">
          <span>{{ t.type==='success'?'✅':t.type==='error'?'❌':t.type==='warning'?'⚠️':'ℹ️' }}</span>
          <span class="flex-1">{{ t.message }}</span>
          <button @click="toastStore.remove(t.id)" class="text-white/70 hover:text-white text-xs">✕</button>
        </div>
      </transition-group>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/notifications'
import { useNotifStore } from '@/stores/notifications'
import { RouterLink } from 'vue-router'
import { format, formatDistanceToNow } from 'date-fns'

const auth       = useAuthStore()
const toastStore = useToastStore()
const notifStore = useNotifStore()
const router     = useRouter()
const showNotifs = ref(false)
const sidebarOpen = ref(false)
const bellRef    = ref(null)
const todayStr   = format(new Date(), 'EEEE, dd MMMM yyyy')

const roleLabel = computed(() => ({
  super_admin: 'Super Admin',
  landlord:    'Landlord',
  caretaker:   'Caretaker',
}[auth.user?.role] || ''))

function notifEmoji(type) {
  return {
    rent_due:'📅', rent_overdue:'⚠️', penalty_applied:'💸', water_due:'💧',
    service_charge_due:'🗑️', maintenance_update:'🔧', deposit_pending:'💰',
    unit_vacant:'🚪', general:'ℹ️',
  }[type] || 'ℹ️'
}

function timeAgo(dt) {
  try { return formatDistanceToNow(new Date(dt), { addSuffix: true }) } catch { return '' }
}

async function doLogout() { await auth.logout(); router.push('/login') }

function onClickOutside(e) {
  if (bellRef.value && !bellRef.value.contains(e.target)) showNotifs.value = false
}

let interval
onMounted(() => {
  if (!auth.isSuperAdmin) {
    notifStore.fetch()
    interval = setInterval(() => notifStore.fetch(), 60000)
  }
  document.addEventListener('click', onClickOutside)
})
onUnmounted(() => {
  clearInterval(interval)
  document.removeEventListener('click', onClickOutside)
})
</script>

<!-- NavLink helper component (inline) -->
<script>
import { defineComponent, h } from 'vue'
import { RouterLink, useLink } from 'vue-router'

export const NavLink = defineComponent({
  props: { to: String, icon: String },
  setup(props, { slots }) {
    return () => h(RouterLink, {
      to: props.to,
      class: 'sidebar-link',
      activeClass: 'active',
    }, () => [
      h('span', { class: 'w-4 text-center text-base leading-none opacity-80' }, props.icon),
      ' ',
      slots.default?.(),
    ])
  }
})
</script>
