<script setup lang="ts">
import { useSessionStore } from '@demo-base/auth';
import { UiCard, UiPageHeader } from '@demo-base/ui';

/** Página inicial do portal: vazia de propósito. O projeto põe aqui o que o cliente precisa ver primeiro. */
const session = useSessionStore();
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader :title="`Olá, ${session.user?.name ?? ''}`" description="Este é o portal do cliente." />
    <UiCard title="Tudo pronto" data-test="portal-home">
      <p class="text-sm text-secondary">Seu acesso está funcionando. Em <RouterLink to="/perfil" class="font-semibold text-action hover:underline">Meu perfil</RouterLink> você troca a foto, a senha e liga a verificação em duas etapas.</p>
    </UiCard>
  </div>
</template>
