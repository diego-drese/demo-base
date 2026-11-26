<script setup lang="ts">
/** Título de coluna ordenável: mostra a seta da ordem atual; clicar ordena/inverte. */
defineProps<{ label: string; active: boolean; dir: 'asc' | 'desc' }>();
defineEmits<{ sort: [] }>();
</script>

<template>
  <button type="button" class="inline-flex items-center gap-1 font-semibold hover:text-primary" :class="active ? 'text-primary' : ''" :aria-sort="active ? (dir === 'asc' ? 'ascending' : 'descending') : 'none'" @click="$emit('sort')">
    {{ label }}<span class="text-[0.65rem]" aria-hidden="true">{{ active ? (dir === 'asc' ? '▲' : '▼') : '↕' }}</span>
  </button>
</template>
