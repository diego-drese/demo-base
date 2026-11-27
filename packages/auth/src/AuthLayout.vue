<script setup lang="ts">
import { UiBrandLogo } from '@demo-base/ui';
import { useSessionStore } from './session';

/** Moldura das telas de quem ainda não entrou (entrar, link de acesso): o logo e um cartão no meio. */
defineProps<{ title: string; description?: string; /** Para textos longos (os termos). */ wide?: boolean }>();
const session = useSessionStore();
</script>

<template>
  <main class="flex min-h-dvh items-center justify-center px-4 py-10">
    <div class="w-full" :class="wide ? 'max-w-3xl' : 'max-w-md'">
      <div class="mb-6 text-center text-2xl"><UiBrandLogo :name="session.productName" :image="session.logo" /></div>
      <section class="rounded-lg border border-default bg-surface p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-extrabold">{{ title }}</h1>
        <p v-if="description" class="mt-1 text-sm text-secondary">{{ description }}</p>
        <div class="mt-6"><slot /></div>
      </section>
    </div>
  </main>
</template>
