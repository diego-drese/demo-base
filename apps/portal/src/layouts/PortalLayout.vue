<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { HelpDrawer, InstallInvite, useMenuStore, useNotificationsStore, useSessionStore } from '@demo-base/auth';
import { SCREEN_HELP, UiAppShell } from '@demo-base/ui';

/** Moldura do portal: o menu do cliente (vem da API, ADR-031), a pessoa e o Sair. */
const session = useSessionStore();
const menu = useMenuStore();
const router = useRouter();
const route = useRoute();
// A ajuda da tela (o "?" do cabeçalho, ADR-032).
const helpKey = computed(() => (typeof route.meta.help === 'string' ? route.meta.help : null));
const helpOpen = ref(false);
watch(() => route.path, () => (helpOpen.value = false));
provide(SCREEN_HELP, { key: helpKey, open: () => (helpOpen.value = true) });
const notifications = useNotificationsStore();
// Com o módulo Notificações desligado (ADR-037), sem sino.
onMounted(() => {
  if (session.hasModule('notifications')) notifications.start();
});
onBeforeUnmount(() => notifications.stop());
watch(() => session.user?.id, (id) => id !== undefined && void menu.load(id).catch(() => undefined), { immediate: true });

async function logout(): Promise<void> {
  await session.logout();
  menu.clear();
  await router.replace('/entrar');
}
// Desligou ou ligou Notificações em Plataforma → Módulos com a tela aberta: o sino acompanha.
watch(() => session.hasModule('notifications'), (on) => (on ? notifications.start() : notifications.stop()));
</script>

<template>
  <UiAppShell :product-name="session.productName" :logo="session.logo" :nav="menu.main" :user-name="session.user?.name" :user-photo="session.user?.avatar" :theme="session.theme" :bell="session.hasModule('notifications') ? { count: notifications.unread, to: '/notificacoes' } : null" @theme="(choice) => void session.setTheme(choice).catch(() => undefined)" @logout="logout">
    <RouterView />
    <HelpDrawer :open="helpOpen" :help-key="helpKey" @close="helpOpen = false" />
    <InstallInvite />
  </UiAppShell>
</template>
