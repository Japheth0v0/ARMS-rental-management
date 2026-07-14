<template>
  <div class="min-h-screen flex bg-[#f5f7fb]">
    <!-- Left panel -->
    <div class="relative hidden lg:flex lg:w-[54%] overflow-hidden bg-gradient-to-br from-primary-900 via-primary-700 to-[#285f91] flex-col justify-between p-12 xl:p-16">
      <div class="absolute -top-24 -right-24 h-80 w-80 rounded-full border-[36px] border-white/10"></div>
      <div class="absolute bottom-24 -left-24 h-64 w-64 rounded-full bg-accent/20 blur-3xl"></div>
      <div>
        <div class="flex items-center gap-3 mb-14">
          <div class="w-11 h-11 rounded-2xl bg-accent shadow-lg shadow-black/15 flex items-center justify-center font-display font-bold text-white text-lg">A</div>
          <div>
            <div class="font-display text-white text-xl font-bold">ARMS</div>
            <div class="text-white/50 text-xs tracking-wider">Automated Rental Management System</div>
          </div>
        </div>
        <div class="relative z-10 max-w-xl">
        <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium text-white/80 mb-6"><span class="h-1.5 w-1.5 rounded-full bg-accent"></span> Your property operations, in one place</div>
        <h1 class="text-white font-display text-5xl font-bold tracking-tight leading-[1.12] mb-6">
          Confident property<br/>management, every day.
        </h1>
        <p class="text-white/65 text-base leading-relaxed max-w-md">
          Stay on top of tenants, payments, water billing, maintenance, and reporting from one calm, reliable workspace.
        </p>
        </div>
      </div>
      <div class="relative z-10 grid grid-cols-2 gap-3 max-w-xl">
        <div class="border border-white/10 bg-white/[.09] backdrop-blur-sm rounded-2xl p-4">
          <div class="text-xl font-display font-bold text-white">Multi-role</div>
          <div class="text-white/55 text-sm mt-1">Admin, landlord & caretaker</div>
        </div>
        <div class="border border-white/10 bg-white/[.09] backdrop-blur-sm rounded-2xl p-4">
          <div class="text-xl font-display font-bold text-white">Reports</div>
          <div class="text-white/55 text-sm mt-1">Receipts and clear records</div>
        </div>
        <div class="border border-white/10 bg-white/[.09] backdrop-blur-sm rounded-2xl p-4">
          <div class="text-xl font-display font-bold text-white">Payments</div>
          <div class="text-white/55 text-sm mt-1">Collections at a glance</div>
        </div>
        <div class="border border-white/10 bg-white/[.09] backdrop-blur-sm rounded-2xl p-4">
          <div class="text-xl font-display font-bold text-white">Operations</div>
          <div class="text-white/55 text-sm mt-1">Maintenance made visible</div>
        </div>
      </div>
    </div>

    <!-- Right login panel -->
    <div class="flex-1 flex items-center justify-center p-6 sm:p-10 bg-[#f8fafc]">
      <div class="w-full max-w-md">
        <div class="flex items-center gap-2 mb-8 lg:hidden">
          <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center font-bold text-white">A</div>
          <span class="font-display font-bold text-primary text-lg">ARMS</span>
        </div>

        <div class="mb-8">
          <h2 class="font-display text-3xl font-bold tracking-tight text-primary mb-2">Welcome back</h2>
          <p class="text-slate-500 text-sm">Sign in to your property management workspace.</p>
        </div>

        <div v-if="error" class="alert-error mb-5 text-sm">{{ error }}</div>

        <form @submit.prevent="handleLogin" class="card-elevated space-y-4 p-6 sm:p-7">
          <div>
            <label class="form-label">Email Address</label>
            <input v-model="form.email" type="email" class="form-input" placeholder="your@email.com" required autocomplete="email" />
          </div>
          <div>
            <label class="form-label">Password</label>
            <div class="relative">
              <input v-model="form.password" :type="showPwd ? 'text' : 'password'" class="form-input pr-10"
                placeholder="••••••••" required autocomplete="current-password" />
              <button type="button" @click="showPwd = !showPwd"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm">
                {{ showPwd ? '🙈' : '👁️' }}
              </button>
            </div>
          </div>
          <button type="submit" :disabled="loading"
            class="btn-primary w-full justify-center py-3 text-sm font-semibold mt-2">
            <span v-if="loading" class="animate-spin mr-2">⏳</span>
            {{ loading ? 'Signing in…' : 'Sign In' }}
          </button>
        </form>

        <!-- Demo credentials -->
        <div class="mt-6 bg-white rounded-2xl border border-slate-200/80 shadow-card p-4">
          <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Demo Accounts — Click to fill</div>
          <div class="space-y-2">
            <button v-for="c in demos" :key="c.role" @click="fillDemo(c)"
              class="w-full flex items-center justify-between bg-slate-50 hover:bg-primary-50 rounded-xl px-3 py-2.5 transition text-left group">
              <div>
                <div class="text-xs font-bold text-slate-700 group-hover:text-primary">{{ c.label }}</div>
                <div class="text-xs text-slate-400 font-mono">{{ c.email }}</div>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-[10px] font-mono text-slate-400">{{ c.password }}</span>
                <span class="text-[10px] bg-primary text-white px-2 py-0.5 rounded-full">Use</span>
              </div>
            </button>
          </div>
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">ARMS v3.0 · Kenya</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth    = useAuthStore()
const router  = useRouter()
const loading = ref(false)
const error   = ref('')
const showPwd = ref(false)
const form    = ref({ email: '', password: '' })

const demos = [
  { label: 'Super Admin', email: 'admin@arms.co.ke', password: 'admin1234' },
  { label: 'Landlord',    email: 'james@arms.co.ke', password: 'password'  },
  { label: 'Caretaker',   email: 'peter@arms.co.ke', password: 'password'  },
]

function fillDemo(c) {
  form.value.email    = c.email
  form.value.password = c.password
}

async function handleLogin() {
  loading.value = true
  error.value   = ''
  try {
    await auth.login(form.value.email, form.value.password)
    router.push('/dashboard')
  } catch (e) {
    error.value = e.response?.data?.message || 'Invalid email or password.'
  } finally {
    loading.value = false
  }
}
</script>
