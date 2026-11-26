<script setup lang="ts">
import { onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { MFA_REQUIRED_EVENT, SESSION_ENDED_EVENT } from '@demo-base/api-client';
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
/** A API pediu o código do MFA (sessão nova, ou o MFA acabou de ser exigido): leva para a verificação. */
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

<template>
  <RouterView />
  <UiToasts />
</template>
