<script setup lang="ts">
import { onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { MFA_REQUIRED_EVENT, SESSION_ENDED_EVENT } from '@demo-base/api-client';
import { useToasts } from '@demo-base/ui';
import { useSessionStore } from './session';

/**
 * Ponha uma vez no App.vue: <SessionEvents />.
 * - Sessão encerrada no meio do uso (desativado, sessão vencida ou encerrada): volta para Entrar com um aviso.
 * - A API pediu o código do MFA: leva para a verificação.
 */
const router = useRouter();
const session = useSessionStore();
const toasts = useToasts();

function ended(): void {
  if (!session.loggedIn) return;
  session.clear();
  toasts.warning('Sua sessão foi encerrada. Entre de novo.');
  void router.replace({ path: '/entrar' });
}
async function mfa(): Promise<void> {
  await session.refresh();
  void router.replace({ path: '/verificacao' });
}
window.addEventListener(SESSION_ENDED_EVENT, ended);
window.addEventListener(MFA_REQUIRED_EVENT, mfa);
onBeforeUnmount(() => {
  window.removeEventListener(SESSION_ENDED_EVENT, ended);
  window.removeEventListener(MFA_REQUIRED_EVENT, mfa);
});
</script>

<template><span hidden /></template>
