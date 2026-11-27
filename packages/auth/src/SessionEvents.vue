<script setup lang="ts">
import { onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { MFA_REQUIRED_EVENT, SESSION_ENDED_EVENT, TERMS_REQUIRED_EVENT } from '@demo-base/api-client';
import { useToasts } from '@demo-base/ui';
import { useSessionStore } from './session';

/**
 * Ponha uma vez no App.vue: <SessionEvents />.
 * - Sessão encerrada no meio do uso (desativado, sessão vencida ou encerrada): volta para Entrar com um aviso.
 * - A API pediu o código do MFA: leva para a verificação.
 * - Publicaram um termo obrigatório no meio do uso: leva para a tela de aceitar.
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
async function terms(): Promise<void> {
  const back = router.currentRoute.value.fullPath;
  if (router.currentRoute.value.meta.terms) return;
  await session.refresh();
  // O guard pode ter levado para lá enquanto a sessão recarregava.
  if (router.currentRoute.value.meta.terms) return;
  void router.replace({ path: '/termos/aceitar', query: { voltar: back } });
}
window.addEventListener(SESSION_ENDED_EVENT, ended);
window.addEventListener(MFA_REQUIRED_EVENT, mfa);
window.addEventListener(TERMS_REQUIRED_EVENT, terms);
onBeforeUnmount(() => {
  window.removeEventListener(SESSION_ENDED_EVENT, ended);
  window.removeEventListener(MFA_REQUIRED_EVENT, mfa);
  window.removeEventListener(TERMS_REQUIRED_EVENT, terms);
});
</script>

<template><span hidden /></template>
