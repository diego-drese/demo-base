<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { HelpDrawer, InstallInvite, useMenuStore, useNotificationsStore, useSessionStore } from '@demo-base/auth';
import { RESOURCE_CHANGED_EVENT, SCREEN_HELP, UiAppShell } from '@demo-base/ui';
import { DEV_NAV, PLATFORM, SHORTCUTS } from '@/nav';

/**
 * Moldura de quem está logado: o menu (vem da API já filtrado, ADR-031), a pessoa e o Sair. Em /plataforma/... o menu
 * troca para o da plataforma, com o botão de voltar (ADR-027).
 */
const session = useSessionStore();
const menu = useMenuStore();
const route = useRoute();
const router = useRouter();
// O sino: consulta as não lidas a cada 30 s enquanto a moldura está na tela (ADR-029).
const notifications = useNotificationsStore();
// Editou Plataforma → Menus: o menu lateral recarrega na hora.
function resourceChanged(event: Event): void {
  const resource = (event as CustomEvent<{ resource: string }>).detail?.resource;
  if (resource === 'menus' && session.user) void menu.load(session.user.id, true).catch(() => undefined);
}
onMounted(() => {
  // Com o módulo Notificações desligado (ADR-037), sem sino.
  if (session.hasModule('notifications')) notifications.start();
  window.addEventListener(RESOURCE_CHANGED_EVENT, resourceChanged);
});
onBeforeUnmount(() => {
  notifications.stop();
  window.removeEventListener(RESOURCE_CHANGED_EVENT, resourceChanged);
});
watch(() => session.user?.id, (id) => id !== undefined && void menu.load(id).catch(() => undefined), { immediate: true });
// A ajuda da tela (o "?" do cabeçalho, ADR-032): a chave vem da rota (`meta.help`).
const helpKey = computed(() => (typeof route.meta.help === 'string' ? route.meta.help : null));
const helpOpen = ref(false);
watch(() => route.path, () => (helpOpen.value = false));
provide(SCREEN_HELP, { key: helpKey, open: () => (helpOpen.value = true) });
const inPlatform = computed(() => route.path === PLATFORM.prefix || route.path.startsWith(`${PLATFORM.prefix}/`));

async function logout(): Promise<void> {
  await session.logout();
  menu.clear();
  await router.replace('/entrar');
}
// Desligou ou ligou Notificações em Plataforma → Módulos com a tela aberta: o sino acompanha.
watch(() => session.hasModule('notifications'), (on) => (on ? notifications.start() : notifications.stop()));
</script>

<template>
  <UiAppShell
    :product-name="session.productName"
    :logo="session.logo"
    :nav="inPlatform ? menu.platform : [...menu.main, ...DEV_NAV]"
    :back="inPlatform ? PLATFORM.back : null"
    :note="inPlatform ? PLATFORM.note : null"
    :shortcuts="inPlatform ? [] : SHORTCUTS"
    :can="(permission: string) => session.can(permission)"
    :user-name="session.user?.name"
    :user-photo="session.user?.avatar"
    :user-subtitle="session.user?.is_superadmin ? 'Super administrador' : session.roleName"
    :theme="session.theme"
    :bell="session.hasModule('notifications') ? { count: notifications.unread, to: '/notificacoes' } : null"
    @theme="(choice) => void session.setTheme(choice).catch(() => undefined)"
    @logout="logout"
  >
    <RouterView />
    <HelpDrawer :open="helpOpen" :help-key="helpKey" @close="helpOpen = false" />
    <InstallInvite />
  </UiAppShell>
</template>
