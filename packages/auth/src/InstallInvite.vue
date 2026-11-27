<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { UiButton, UiIcon, useToasts } from '@demo-base/ui';
import IosInstallSteps from './IosInstallSteps.vue';
import { canInstall, dismissInvite, install, installState, inviteDismissed, isInstalled, isIos } from './install';
import { enablePush, pushOffer } from './push';
import { useSessionStore } from './session';

/**
 * O convite "Instale o app" (ADR-034; base: InstallInvite do travacerca): um cartão no rodapé, alguns segundos depois
 * de a tela abrir. Nunca o pedido do navegador direto. Mostra o que este aparelho pode fazer:
 * - Chrome/Edge com instalação: "Instalar";
 * - iPhone/iPad fora do app: "Como instalar" (os passos);
 * - já instalado (ou sem como instalar) e o push desligado neste aparelho: "Ativar avisos".
 * "Agora não" esconde por INVITE_DAYS dias neste navegador. Não aparece em Perfil, Notificações e Ajuda (o perfil já
 * tem o cartão). Serve aos dois apps.
 */
const props = withDefaults(defineProps<{ delay?: number }>(), { delay: 2500 });
const route = useRoute();
const session = useSessionStore();
const toasts = useToasts();
const ready = ref(false);
const steps = ref(false);
const pushKey = ref<string | null>(null);
const busy = ref(false);

const QUIET = ['/perfil', '/notificacoes', '/ajuda'];

const mode = computed<'install' | 'ios' | 'enable' | null>(() => {
  if (!ready.value || inviteDismissed()) return null;
  if (!installState.inviteForced && QUIET.some((path) => route.path === path || route.path.startsWith(`${path}/`))) return null;
  if (!isInstalled.value && canInstall.value) return 'install';
  if (!isInstalled.value && isIos()) return 'ios';

  return pushKey.value ? 'enable' : null;
});

async function installNow(): Promise<void> {
  if (await install()) pushKey.value = await pushOffer();
}

async function enable(): Promise<void> {
  if (!pushKey.value) return;
  busy.value = true;
  try {
    if (await enablePush(pushKey.value)) {
      toasts.success('Avisos ligados neste aparelho.');
      pushKey.value = null;
    } else {
      toasts.warning('O navegador não deu permissão. Libere as notificações do site nas configurações dele.');
      dismissInvite();
    }
  } catch {
    toasts.error('Não foi possível ligar os avisos neste aparelho.');
  } finally {
    busy.value = false;
  }
}

onMounted(() => {
  // Entra depois de a tela abrir, sem atrapalhar o primeiro clique.
  setTimeout(async () => {
    pushKey.value = await pushOffer();
    ready.value = true;
  }, props.delay);
});
</script>

<template>
  <div
    v-if="mode"
    class="fixed inset-x-3 bottom-3 z-30 mx-auto max-w-md rounded-xl border border-default bg-surface p-4 shadow-lg sm:right-4 sm:left-auto"
    role="dialog"
    :aria-label="`Instalar o ${session.productName}`"
    data-test="install-invite"
    :data-mode="mode"
  >
    <div class="flex items-start gap-3">
      <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-elevated text-action"><UiIcon :name="mode === 'enable' ? 'bell' : 'smartphone'" /></span>
      <div class="min-w-0 flex-1 space-y-2 text-sm">
        <p class="font-bold">{{ mode === 'enable' ? 'Receba os avisos neste aparelho' : `Instale o ${session.productName}` }}</p>
        <p class="text-secondary">
          {{ mode === 'enable' ? 'Uma notificação quando algo pedir a sua atenção, mesmo com o sistema fechado.' : 'Abra pelo ícone, como um app, sem passar pelo navegador. Não precisa de loja.' }}
        </p>
        <IosInstallSteps v-if="mode === 'ios' && steps" />
        <div class="flex flex-wrap gap-2 pt-1">
          <UiButton v-if="mode === 'install'" size="sm" data-test="invite-install" :action="installNow">Instalar</UiButton>
          <UiButton v-else-if="mode === 'ios'" size="sm" data-test="invite-ios" @click="steps = !steps">{{ steps ? 'Entendi' : 'Como instalar' }}</UiButton>
          <UiButton v-else size="sm" :loading="busy" data-test="invite-enable" @click="enable">Ativar avisos</UiButton>
          <UiButton size="sm" variant="ghost" data-test="invite-later" @click="dismissInvite">Agora não</UiButton>
        </div>
      </div>
      <button type="button" class="rounded p-1 text-muted hover:text-primary" aria-label="Fechar" @click="dismissInvite">✕</button>
    </div>
  </div>
</template>
