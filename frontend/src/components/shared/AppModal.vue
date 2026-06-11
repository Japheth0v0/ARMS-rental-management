<template>
  <teleport to="body">
    <transition name="fade">
      <div v-if="modelValue" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="$emit('update:modelValue', false)"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full z-10 max-h-[90vh] flex flex-col"
          :style="maxWidth ? `max-width:${maxWidth}` : 'max-width:520px'">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 flex-shrink-0">
            <h3 class="font-display font-bold text-primary text-base">{{ title }}</h3>
            <button @click="$emit('update:modelValue', false)" class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition">✕</button>
          </div>
          <div class="overflow-y-auto p-6">
            <slot />
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
defineProps({ modelValue: Boolean, title: String, maxWidth: String })
defineEmits(['update:modelValue'])
</script>
