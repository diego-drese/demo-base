<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useNotificationsStore, useSessionStore } from '@demo-base/auth';
import { UiAppShell } from '@demo-base/ui';
import { NAV, PLATFORM, SHORTCUTS } from '@/nav';

/**
 * Moldura de quem está logado: menu (nav.ts) filtrado pelas permissões, a pessoa e o Sair. Em /plataforma/... o menu
 * troca para o da plataforma, com o botão de voltar (ADR-027).
 */
const session = useSessionStore();
const route = useRoute();
const router = useRouter();
// O sino: consulta as não lidas a cada 30 s enquanto a moldura está na tela (ADR-029).
const notifications = useNotificationsStore();
onMounted(() => notifications.start());
onBeforeUnmount(() => notifications.stop());
const inPlatform = computed(() => route.path === PLATFORM.prefix || route.path.startsWith(`${PLATFORM.prefix}/`));

async function logout(): Promise<void> {
  await session.logout();
  await router.replace('/entrar');
}
</script>

<template>
  <UiAppShell
    :product-name="session.productName"
    :logo="session.logo"
    :nav="inPlatform ? PLATFORM.nav : NAV"
    :back="inPlatform ? PLATFORM.back : null"
    :note="inPlatform ? PLATFORM.note : null"
    :shortcuts="inPlatform ? [] : SHORTCUTS"
    :can="(permission: string) => session.can(permission)"
    :user-name="session.user?.name"
    :user-photo="session.user?.avatar"
    :user-subtitle="session.user?.is_superadmin ? 'Super administrador' : session.roleName"
    :theme="session.theme"
    :bell="{ count: notifications.unread, to: '/notificacoes' }"
    @theme="(choice) => void session.setTheme(choice).catch(() => undefined)"
    @logout="logout"
  >
    <RouterView />
  </UiAppShell>
</template>
