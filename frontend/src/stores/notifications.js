import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

// ── Toast notifications (UI feedback) ─────────────
export const useToastStore = defineStore('toast', () => {
  const toasts = ref([])

  function add(message, type = 'success') {
    const id = Date.now()
    toasts.value.push({ id, message, type })
    setTimeout(() => remove(id), 4000)
  }

  function remove(id) {
    toasts.value = toasts.value.filter(t => t.id !== id)
  }

  const success = (msg) => add(msg, 'success')
  const error   = (msg) => add(msg, 'error')
  const warning = (msg) => add(msg, 'warning')
  const info    = (msg) => add(msg, 'info')

  return { toasts, add, remove, success, error, warning, info }
})

// ── In-app notifications (from backend) ───────────
export const useNotifStore = defineStore('notifications', () => {
  const list = ref([])
  const unreadCount = computed(() => list.value.filter(n => !n.is_read).length)

  async function fetch() {
    try {
      const { data } = await api.get('/notifications')
      list.value = data
    } catch {}
  }

  async function markRead(id) {
    try {
      await api.post(`/notifications/${id}/read`)
      const n = list.value.find(n => n.id === id)
      if (n) n.is_read = true
    } catch {}
  }

  async function markAllRead() {
    try {
      await api.post('/notifications/mark-all-read')
      list.value.forEach(n => n.is_read = true)
    } catch {}
  }

  return { list, unreadCount, fetch, markRead, markAllRead }
})
