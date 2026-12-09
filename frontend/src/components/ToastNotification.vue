<script setup>
import { useToastStore } from '../stores/toast'

const toastStore = useToastStore()
</script>

<template>
  <div class="fixed top-5 right-5 z-[9999] flex max-w-sm flex-col gap-2.5 pointer-events-none">
    <TransitionGroup
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="transform translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
      enter-to-class="transform translate-y-0 opacity-100 sm:translate-x-0"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div
        v-for="toast in toastStore.toasts"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-2xl border p-4 shadow-xl backdrop-blur-md transition-all sm:min-w-[320px]"
        :class="{
          'border-emerald-200 bg-white/95 text-emerald-950 dark:border-emerald-900/60 dark:bg-zinc-900/95 dark:text-emerald-100':
            toast.type === 'success',
          'border-rose-200 bg-white/95 text-rose-950 dark:border-rose-900/60 dark:bg-zinc-900/95 dark:text-rose-100':
            toast.type === 'error',
          'border-amber-200 bg-white/95 text-amber-950 dark:border-amber-900/60 dark:bg-zinc-900/95 dark:text-amber-100':
            toast.type === 'warning',
          'border-blue-200 bg-white/95 text-blue-950 dark:border-blue-900/60 dark:bg-zinc-900/95 dark:text-blue-100':
            toast.type === 'info',
        }"
      >
        <!-- Icon -->
        <div
          class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl text-sm font-bold shadow-sm"
          :class="{
            'bg-emerald-600 text-white': toast.type === 'success',
            'bg-rose-600 text-white': toast.type === 'error',
            'bg-amber-500 text-white': toast.type === 'warning',
            'bg-blue-600 text-white': toast.type === 'info',
          }"
        >
          <span v-if="toast.type === 'success'">✓</span>
          <span v-else-if="toast.type === 'error'">✕</span>
          <span v-else-if="toast.type === 'warning'">!</span>
          <span v-else>i</span>
        </div>

        <!-- Message -->
        <div class="flex-1 min-w-0 pt-0.5">
          <p class="text-xs font-semibold leading-relaxed">{{ toast.message }}</p>
        </div>

        <!-- Dismiss button -->
        <button
          @click="toastStore.remove(toast.id)"
          class="shrink-0 rounded-lg p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200 transition-colors"
        >
          ✕
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
