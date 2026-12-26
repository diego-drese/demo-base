<script setup lang="ts">
import { UiBrandLogo } from '@demo-base/ui';
import { useSessionStore } from './session';

/**
 * Moldura das telas de quem ainda não entrou (entrar, link de acesso): a marca no meio, em cima, e um cartão com o
 * título e a explicação também no meio. Nos textos longos (`wide`, os termos) o título fica à esquerda, para ler.
 */
defineProps<{ title: string; description?: string; /** Para textos longos (os termos). */ wide?: boolean }>();
const session = useSessionStore();
</script>

<template>
  <main class="flex min-h-dvh items-center justify-center px-4 py-10">
    <div class="w-full" :class="wide ? 'max-w-3xl' : 'max-w-md'">
      <!-- O `flex` centraliza também a logo enviada (imagem é bloco, `text-center` não a move). -->
      <div class="mb-8 flex justify-center text-3xl" data-test="auth-brand"><UiBrandLogo :name="session.productName" :image="session.logo" /></div>
      <section class="finish-surface rounded-xl border border-default bg-surface p-6 sm:p-9">
        <header :class="wide ? '' : 'text-center'">
          <h1 class="text-2xl font-extrabold">{{ title }}</h1>
          <p v-if="description" class="mt-2 text-sm text-secondary">{{ description }}</p>
        </header>
        <div class="mt-7"><slot /></div>
      </section>
    </div>
  </main>
</template>
