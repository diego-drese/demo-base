<script setup lang="ts">
/** Aviso em bloco no meio da tela (informação, sucesso, atenção, erro). Para aviso rápido que some, use `useToasts`. */
withDefaults(defineProps<{ tone?: 'info' | 'success' | 'warning' | 'danger' }>(), { tone: 'info' });
</script>

<template>
  <div
    role="status"
    class="rounded-md border-l-4 bg-surface px-4 py-3 text-sm text-primary shadow-sm"
    :class="{
      'border-info': tone === 'info',
      'border-success': tone === 'success',
      'border-warning': tone === 'warning',
      'border-danger': tone === 'danger',
    }"
  >
    <slot />
  </div>
</template>
