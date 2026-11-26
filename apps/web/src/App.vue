<script setup lang="ts">
import { onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { SESSION_ENDED_EVENT } from '@demo-base/api-client';
import { UiToasts, useToasts } from '@demo-base/ui';
import { useSessionStore } from '@/stores/session';

/** Sessão encerrada no meio do uso (desativado, ou sessão vencida): volta para Entrar com um aviso. */
const router = useRouter();
const session = useSessionStore();
const toasts = useToasts();

function ended(): void {
  if (!session.loggedIn) return;
  session.clear();
  toasts.warning('Sua sessão foi encerrada. Entre de novo.');
  void router.replace({ path: '/entrar' });
}
window.addEventListener(SESSION_ENDED_EVENT, ended);
onBeforeUnmount(() => window.removeEventListener(SESSION_ENDED_EVENT, ended));
</script>

<template>
  <RouterView />
  <UiToasts />
</template>
