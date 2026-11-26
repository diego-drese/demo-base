<script setup lang="ts">
import { computed } from 'vue';

/** Foto da pessoa (salva no cadastro) ou a primeira letra do nome, num círculo. */
const props = withDefaults(defineProps<{ name?: string | null; src?: string | null; size?: 'sm' | 'md' | 'lg' }>(), { name: null, src: null, size: 'md' });
const initial = computed(() => (props.name ?? '?').trim().charAt(0).toUpperCase() || '?');
const box = computed(() => ({ sm: 'size-6 text-[0.65rem]', md: 'size-8 text-xs', lg: 'size-16 text-xl' })[props.size]);
</script>

<template>
  <img v-if="src" :src="src" :alt="name ?? ''" class="shrink-0 rounded-full object-cover" :class="box" />
  <span v-else class="flex shrink-0 items-center justify-center rounded-full bg-action font-bold text-on-action" :class="box" :aria-label="name ?? undefined">{{ initial }}</span>
</template>
