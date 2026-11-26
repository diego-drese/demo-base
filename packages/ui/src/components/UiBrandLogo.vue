<script setup lang="ts">
/**
 * Logo do produto: o símbolo e o nome. O nome vem do projeto, nunca fixo na tela (white label, como no prospek).
 * O símbolo padrão é o `/favicon.svg` do app (cópia do `packages/brand/favicon.svg`). `variant="mark"` mostra só o símbolo.
 * Com `image` (a logo enviada em Administração → Aparência), mostra só ela: a logo já traz o nome.
 */
withDefaults(defineProps<{ name: string; variant?: 'full' | 'mark'; logo?: string; image?: string | null }>(), { variant: 'full', logo: '/favicon.svg', image: null });
</script>

<template>
  <img v-if="image" :src="image" :alt="name" class="h-[1.8em] max-w-[12rem] object-contain object-left" data-test="brand-logo" />
  <span v-else class="inline-flex items-center gap-2 font-extrabold tracking-tight text-primary" data-test="brand-logo">
    <img :src="logo" alt="" class="size-[1.4em] shrink-0" />
    <span v-if="variant === 'full'" class="truncate">{{ name }}</span>
  </span>
</template>
