<script setup lang="ts">
import { computed } from 'vue';

/**
 * Logo do produto: o símbolo e o nome. O nome vem do projeto, nunca fixo na tela (white label, como no prospek).
 * Sem logo enviada, o símbolo é desenhado pelo tema: um quadrado na cor do botão com a inicial do nome, e o nome na cor
 * do texto. Assim a marca se lê no claro e no escuro e acompanha qualquer tema. `variant="mark"` mostra só o símbolo.
 * Com `logo`, o símbolo é esse arquivo (ex.: `/favicon.svg`).
 * Com `image` (a logo enviada em Administração → Aparência), mostra só ela: a logo já traz o nome. Atenção: é uma imagem
 * só para os dois temas; uma logo de letras claras some no tema claro.
 */
const props = withDefaults(defineProps<{ name: string; variant?: 'full' | 'mark'; logo?: string; image?: string | null }>(), { variant: 'full', logo: undefined, image: null });
const initial = computed(() => props.name.trim().charAt(0).toUpperCase() || '•');
</script>

<template>
  <img v-if="image" :src="image" :alt="name" class="h-[1.8em] max-w-[12rem] object-contain object-left" data-test="brand-logo" />
  <span v-else class="inline-flex max-w-full min-w-0 items-center gap-[0.5em] font-extrabold tracking-tight text-primary" data-test="brand-logo">
    <img v-if="logo" :src="logo" alt="" class="size-[1.4em] shrink-0" />
    <span v-else class="finish-action grid size-[1.5em] shrink-0 place-items-center rounded-[0.42em] bg-action text-on-action" aria-hidden="true" data-test="brand-mark">
      <span class="text-[0.9em] leading-none">{{ initial }}</span>
    </span>
    <span v-if="variant === 'full'" class="truncate">{{ name }}</span>
    <span v-else class="sr-only">{{ name }}</span>
  </span>
</template>
