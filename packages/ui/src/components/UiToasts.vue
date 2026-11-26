<script setup lang="ts">
import { useToasts } from '../composables/useToasts';

/** Onde os avisos de `useToasts()` aparecem. Fica UMA vez no App.vue de cada app (base: Toasts do allux). */
const toasts = useToasts();
const tones = {
  success: 'border-success',
  danger: 'border-danger',
  warning: 'border-warning',
  info: 'border-info',
} as const;
</script>

<template>
  <div class="pointer-events-none fixed right-4 bottom-4 z-[100] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-2" aria-live="polite" data-test="toasts">
    <TransitionGroup enter-active-class="transition duration-200" enter-from-class="translate-y-2 opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
      <div
        v-for="toast in toasts.list"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-md border-l-4 bg-surface px-4 py-3 text-sm shadow-lg"
        :class="tones[toast.tone]"
        :role="toast.tone === 'danger' ? 'alert' : 'status'"
        data-test="toast"
      >
        <p class="flex-1">{{ toast.text }}</p>
        <button type="button" class="text-muted hover:text-primary" aria-label="Fechar aviso" @click="toasts.dismiss(toast.id)">✕</button>
      </div>
    </TransitionGroup>
  </div>
</template>
