<script setup lang="ts">
import { computed, ref } from 'vue';

/**
 * Botão padrão. **Toda ação assíncrona tem feedback visual** (padrão do seadv2): passe a ação em `action` e o
 * botão mostra o carregando e fica bloqueado até ela terminar (não dá para pedir duas vezes). `loading` continua servindo
 * para estados controlados por fora (ex.: "consultando" enquanto a fila trabalha).
 */
const props = withDefaults(
  defineProps<{
    variant?: 'primary' | 'secondary' | 'ghost' | 'danger';
    type?: 'button' | 'submit';
    loading?: boolean;
    disabled?: boolean;
    block?: boolean;
    size?: 'md' | 'sm';
    action?: () => unknown;
  }>(),
  { variant: 'primary', type: 'button', loading: false, disabled: false, block: false, size: 'md', action: undefined },
);
const pending = ref(false);
const busy = computed(() => props.loading || pending.value);

async function onClick(event: MouseEvent): Promise<void> {
  if (!props.action) return;
  event.preventDefault();
  if (busy.value) return;
  pending.value = true;
  try {
    await props.action();
  } finally {
    pending.value = false;
  }
}
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || busy"
    :aria-busy="busy || undefined"
    class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md border font-semibold leading-5 transition disabled:cursor-not-allowed disabled:opacity-60"
    :class="[
      block && 'w-full',
      size === 'sm' ? 'px-3 py-1.5 text-sm' : 'px-4 py-2.5',
      // Same border width on every variant: all buttons have the same height.
      variant === 'primary' && 'finish-action border-action bg-action text-on-action hover:brightness-110',
      variant === 'secondary' && 'border-default bg-surface text-primary hover:bg-elevated',
      // Every button looks like a button: the lightest one still has its outline.
      variant === 'ghost' && 'border-default bg-transparent text-secondary hover:bg-elevated hover:text-primary',
      variant === 'danger' && 'border-default bg-surface text-danger hover:bg-elevated',
    ]"
    @click="onClick"
  >
    <svg v-if="busy" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
      <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
    </svg>
    <slot />
  </button>
</template>
