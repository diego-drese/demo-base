<script setup lang="ts">
import { UiCard, UiPageHeader } from '@demo-base/ui';
import { useSessionStore } from '@/stores/session';

/** Início. Cada projeto troca por um painel próprio; a "página inicial por pessoa" chega no bloco 5. */
const session = useSessionStore();
const dev = import.meta.env.DEV;
</script>

<template>
  <UiPageHeader :title="`Olá, ${session.user?.name ?? ''}`" description="Esta é a página inicial. Cada projeto coloca aqui o painel dele." />
  <UiCard title="Casca funcionando" description="Login, sessão e menu prontos.">
    <p class="text-sm text-secondary" data-test="home-email">Você entrou como <strong>{{ session.user?.email }}</strong>.</p>
    <RouterLink v-if="dev" to="/dev/componentes" class="mt-3 inline-block font-semibold text-action">Catálogo de componentes →</RouterLink>
  </UiCard>
</template>
