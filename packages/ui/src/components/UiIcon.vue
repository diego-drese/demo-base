<script setup lang="ts">
import { computed } from 'vue';
import { iconPath } from '../icons';

/** Um ícone de traço (ADR-031; lista em src/icons.ts). Herda a cor do texto. Nome desconhecido mostra "list". */
const props = withDefaults(defineProps<{ name: string | null | undefined; size?: 4 | 5 | 6 }>(), { size: 5 });
const d = computed(() => iconPath(props.name));
const sizeClass = computed(() => ({ 4: 'size-4', 5: 'size-5', 6: 'size-6' })[props.size]);
</script>

<template>
  <svg viewBox="0 0 24 24" :class="sizeClass" class="shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" :data-icon="name ?? 'list'">
    <path :d="d" />
  </svg>
</template>
