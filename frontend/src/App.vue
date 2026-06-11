<template>
  <router-view v-slot="{ Component }">
    <transition name="fade" mode="out-in">
      <component :is="Component" />
    </transition>
  </router-view>

  <!-- Global toast notifications -->
  <Teleport to="body">
    <div class="fixed top-4 right-4 z-[100] flex flex-col gap-2 pointer-events-none" style="min-width:280px">
      <transition-group name="slide-up">
        <div v-for="toast in toastStore.toasts" :key="toast.id"
          class="pointer-events-auto rounded-xl px-4 py-3 text-sm font-medium shadow-elevated flex items-start gap-3"
          :class="{
            'bg-white border border-green-200 text-green-800': toast.type==='success',
            'bg-white border border-red-200 text-red-800': toast.type==='error',
            'bg-white border border-amber-200 text-amber-800': toast.type==='warning',
            'bg-white border border-blue-200 text-blue-800': toast.type==='info',
          }">
          <span class="text-lg leading-none mt-0.5">
            {{ toast.type==='success'?'✅':toast.type==='error'?'❌':toast.type==='warning'?'⚠️':'ℹ️' }}
          </span>
          <span>{{ toast.message }}</span>
        </div>
      </transition-group>
    </div>
  </Teleport>
</template>

<script setup>
import { useToastStore } from '@/stores/notifications'
const toastStore = useToastStore()
</script>
