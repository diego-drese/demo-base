<script setup lang="ts">
import { useRouter } from 'vue-router';
import { UiAppShell } from '@demo-base/ui';
import { NAV } from '@/nav';
import { useSessionStore } from '@/stores/session';

/** Moldura de quem está logado: menu (nav.ts) filtrado pelas permissões, a pessoa e o Sair. */
const session = useSessionStore();
const router = useRouter();

async function logout(): Promise<void> {
  await session.logout();
  await router.replace('/entrar');
}
</script>

<template>
  <UiAppShell :product-name="session.productName" :nav="NAV" :can="(permission: string) => session.can(permission)" :user-name="session.user?.name" :user-photo="session.user?.avatar" @logout="logout">
    <RouterView />
  </UiAppShell>
</template>
