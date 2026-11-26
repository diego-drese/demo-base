<script setup lang="ts">
import { ref } from 'vue';
import UiButton from './UiButton.vue';

/**
 * Ação que pede dupla confirmação (tirar, pausar, remover): o primeiro clique troca o botão por "Tem certeza?" com
 * confirmar e cancelar; a confirmação roda a ação com carregando e bloqueio (UiButton `action`).
 */
const props = withDefaults(defineProps<{
  action: () => Promise<unknown> | unknown;
  question?: string;
  confirmLabel?: string;
  variant?: 'primary' | 'ghost' | 'danger';
  size?: 'sm' | 'md';
  disabled?: boolean;
}>(), { question: 'Tem certeza?', confirmLabel: 'Sim, confirmar', variant: 'ghost', size: 'md', disabled: false });
const asking = ref(false);
async function confirm(): Promise<void> {
  await props.action();
  asking.value = false;
}
</script>

<template>
  <UiButton v-if="!asking" :variant="variant" :size="size" :disabled="disabled" @click="asking = true"><slot /></UiButton>
  <span v-else class="inline-flex flex-wrap items-center gap-2 rounded-md border border-default px-2 py-1 text-sm" data-test="confirm">
    <span class="font-semibold">{{ question }}</span>
    <UiButton :variant="variant === 'ghost' ? 'primary' : variant" size="sm" :action="confirm">{{ confirmLabel }}</UiButton>
    <UiButton variant="ghost" size="sm" @click="asking = false">Cancelar</UiButton>
  </span>
</template>
