<script setup lang="ts">
/**
 * Logo do produto: o símbolo e o nome. O nome vem do projeto, nunca fixo na tela (white label, como no prospek).
 * O símbolo padrão é o `/favicon.svg` do app (cópia do `packages/brand/favicon.svg`). `variant="mark"` mostra só o símbolo.
 */
withDefaults(defineProps<{ name: string; variant?: 'full' | 'mark'; logo?: string }>(), { variant: 'full', logo: '/favicon.svg' });
</script>

<template>
  <span class="inline-flex items-center gap-2 font-extrabold tracking-tight text-primary" data-test="brand-logo">
    <img :src="logo" alt="" class="size-[1.4em] shrink-0" />
    <span v-if="variant === 'full'" class="truncate">{{ name }}</span>
  </span>
</template>
