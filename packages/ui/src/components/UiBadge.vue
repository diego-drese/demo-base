<script setup lang="ts">
/** Etiqueta pequena de situação (ativo, pendente, vencido), na cor do tom. */
withDefaults(defineProps<{ tone?: 'neutral' | 'success' | 'warning' | 'danger' | 'info' }>(), { tone: 'neutral' });
</script>

<template>
  <span
    class="inline-flex items-center whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold leading-none"
    :class="{
      'border-default bg-elevated text-secondary': tone === 'neutral',
      'border-success/30 bg-success/10 text-success': tone === 'success',
      'border-warning/30 bg-warning/10 text-warning': tone === 'warning',
      'border-danger/30 bg-danger/10 text-danger': tone === 'danger',
      'border-info/30 bg-info/10 text-info': tone === 'info',
    }"
  >
    <slot />
  </span>
</template>
