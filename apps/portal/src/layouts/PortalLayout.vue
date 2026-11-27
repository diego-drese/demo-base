<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useMenuStore, useNotificationsStore, useSessionStore } from '@demo-base/auth';
import { UiAppShell } from '@demo-base/ui';

/** Moldura do portal: o menu do cliente (vem da API, ADR-031), a pessoa e o Sair. */
const session = useSessionStore();
const menu = useMenuStore();
const router = useRouter();
const notifications = useNotificationsStore();
onMounted(() => notifications.start());
onBeforeUnmount(() => notifications.stop());
watch(() => session.user?.id, (id) => id !== undefined && void menu.load(id).catch(() => undefined), { immediate: true });

async function logout(): Promise<void> {
  await session.logout();
  menu.clear();
  await router.replace('/entrar');
}
</script>

<template>
  <UiAppShell :product-name="session.productName" :logo="session.logo" :nav="menu.main" :user-name="session.user?.name" :user-photo="session.user?.avatar" :theme="session.theme" :bell="{ count: notifications.unread, to: '/notificacoes' }" @theme="(choice) => void session.setTheme(choice).catch(() => undefined)" @logout="logout">
    <RouterView />
  </UiAppShell>
</template>
