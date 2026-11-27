<script setup lang="ts">
import { computed, ref } from 'vue';
import { UiBadge, UiButton, UiCard } from '@demo-base/ui';
import IosInstallSteps from './IosInstallSteps.vue';
import { canInstall, install, isAndroid, isInstalled, isIos, showInviteAgain } from './install';
import { useSessionStore } from './session';

/**
 * Meu perfil → "App no celular e no computador" (ADR-034; base: InstallCard do travacerca), nos dois apps: se este
 * aparelho já tem o app, o botão do navegador para instalar (Chrome/Edge) ou os passos de cada aparelho.
 * "Mostrar o convite de novo" esquece o "Agora não" do convite (InstallInvite).
 */
const session = useSessionStore();
const shown = ref(false);

const mode = computed<'installed' | 'prompt' | 'ios' | 'android' | 'desktop'>(() => {
  if (isInstalled.value) return 'installed';
  if (canInstall.value) return 'prompt';
  if (isIos()) return 'ios';

  return isAndroid() ? 'android' : 'desktop';
});

function again(): void {
  showInviteAgain();
  shown.value = true;
}
</script>

<template>
  <UiCard title="App no celular e no computador" :description="`O ${session.productName} abre pelo ícone, como um app, e recebe os avisos no aparelho. Não precisa de loja.`" data-test="install-card">
    <div class="space-y-3 text-sm">
      <p v-if="mode === 'installed'" data-test="install-status"><UiBadge tone="success">Instalado neste aparelho</UiBadge></p>
      <div v-else-if="mode === 'prompt'" class="flex flex-wrap items-center gap-2">
        <span class="flex-1">Este navegador pode instalar o {{ session.productName }} neste aparelho.</span>
        <UiButton size="sm" data-test="install-app" :action="install">Instalar</UiButton>
      </div>
      <template v-else-if="mode === 'ios'">
        <p>No iPhone e no iPad, instale pelo Safari:</p>
        <IosInstallSteps />
      </template>
      <p v-else-if="mode === 'android'" data-test="install-android">
        No Chrome, toque no menu <strong>⋮</strong> → <strong>Instalar app</strong> (ou <strong>Adicionar à tela inicial</strong>) e confirme.
      </p>
      <p v-else data-test="install-desktop">
        No Chrome ou no Edge, clique no ícone de instalar na barra de endereço (ou no menu <strong>⋮</strong> →
        <strong>Instalar {{ session.productName }}</strong>). É opcional: os avisos também chegam com o navegador aberto.
      </p>
      <p v-if="mode !== 'installed'" class="text-xs text-muted">
        <button type="button" class="font-semibold text-action hover:underline" data-test="install-show-invite" @click="again">Mostrar o convite de novo</button>
        <span v-if="shown"> · o convite aparece no rodapé da tela.</span>
      </p>
    </div>
  </UiCard>
</template>
