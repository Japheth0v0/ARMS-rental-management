import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('arms_token') || null)
  const user  = ref(JSON.parse(localStorage.getItem('arms_user') || 'null'))

  const isLoggedIn   = computed(() => !!token.value)
  const isSuperAdmin = computed(() => user.value?.role === 'super_admin')
  const isLandlord   = computed(() => user.value?.role === 'landlord')
  const isCaretaker  = computed(() => user.value?.role === 'caretaker')
  const assignedApartments = computed(() => user.value?.assigned_apartments || [])

  async function login(email, password) {
    const { data } = await api.post('/login', { email, password })
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('arms_token', data.token)
    localStorage.setItem('arms_user',  JSON.stringify(data.user))
  }

  async function logout() {
    try { await api.post('/logout') } catch {}
    token.value = null
    user.value  = null
    localStorage.removeItem('arms_token')
    localStorage.removeItem('arms_user')
  }

  function setUser(u) {
    user.value = u
    localStorage.setItem('arms_user', JSON.stringify(u))
  }

  return { token, user, isLoggedIn, isSuperAdmin, isLandlord, isCaretaker, assignedApartments, login, logout, setUser }
})
