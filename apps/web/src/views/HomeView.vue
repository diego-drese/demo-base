<script setup lang="ts">
import { UiCard, UiPageHeader } from '@demo-base/ui';
import { useSessionStore } from '@demo-base/auth';
import HomeChartsCard from './example/HomeChartsCard.vue'; // [exemplo]

/**
 * Início. Cada projeto troca pelo painel dele. O exemplo mostra como uma permissão muda o que a tela mostra: quem tem
 * "Ver os gráficos de contatos no Início" vê os gráficos; os outros, só as boas-vindas (ADR-032).
 */
const session = useSessionStore();
const dev = import.meta.env.DEV;
</script>

<template>
  <UiPageHeader :title="`Olá, ${session.user?.name ?? ''}`" description="Esta é a página inicial. Cada projeto coloca aqui o painel dele." />
  <UiCard title="Boas-vindas" description="Login, sessão e menu prontos.">
    <p class="text-sm text-secondary" data-test="home-email">Você entrou como <strong>{{ session.user?.email }}</strong>.</p>
    <p class="mt-2 text-sm text-secondary">Dúvidas? O botão <strong>?</strong> ao lado do título explica cada tela, e a <RouterLink to="/ajuda" class="font-semibold text-action hover:underline">central de ajuda</RouterLink> junta o resto.</p>
    <RouterLink v-if="dev" to="/dev/componentes" class="mt-3 inline-block font-semibold text-action">Catálogo de componentes →</RouterLink>
  </UiCard>
  <HomeChartsCard v-if="session.can('example.dashboard.view')" /><!-- [exemplo] -->
</template>
