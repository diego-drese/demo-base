<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useSessionStore } from '@demo-base/auth';
import { UiAppShell } from '@demo-base/ui';
import { NAV } from '@/nav';

/** Moldura do portal: o menu do cliente (nav.ts), a pessoa e o Sair. */
const session = useSessionStore();
const router = useRouter();

async function logout(): Promise<void> {
  await session.logout();
  await router.replace('/entrar');
}
</script>

<template>
  <UiAppShell :product-name="session.productName" :logo="session.logo" :nav="NAV" :user-name="session.user?.name" :user-photo="session.user?.avatar" :theme="session.theme" @theme="(choice) => void session.setTheme(choice).catch(() => undefined)" @logout="logout">
    <RouterView />
  </UiAppShell>
</template>
