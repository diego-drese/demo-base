<script setup lang="ts">
import { ref } from 'vue';

/**
 * Ação em texto (links das listas: baixar, arquivar, restaurar...). Mesma regra do `UiButton`: com `action`, mostra
 * "…" girando e bloqueia até terminar.
 */
const props = withDefaults(defineProps<{ action: () => unknown; danger?: boolean; disabled?: boolean }>(), { danger: false, disabled: false });
const pending = ref(false);

async function run(): Promise<void> {
  if (pending.value || props.disabled) return;
  pending.value = true;
  try {
    await props.action();
  } finally {
    pending.value = false;
  }
}
</script>

<template>
  <button type="button" class="inline-flex items-center gap-1 text-xs underline disabled:cursor-not-allowed disabled:opacity-60" :class="danger ? 'text-danger' : ''"
    :disabled="pending || disabled" :aria-busy="pending || undefined" @click="run">
    <svg v-if="pending" class="size-3 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
    <slot />
  </button>
</template>
