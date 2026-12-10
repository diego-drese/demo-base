<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { useMenuStore, useSessionStore } from '@demo-base/auth';
import { UiAlert, UiBadge, UiButton, UiCard, UiConfirmButton, UiPageHeader, UiSpinner, formatDateTime, useToasts } from '@demo-base/ui';

/**
 * Plataforma → Módulos (ADR-037): o que o cliente vê. Você libera cada módulo na entrega; desligado, ele some do sistema
 * (menu, telas, ajuda, permissões) e os dados ficam guardados. Só super administrador; cada troca fica na auditoria.
 */
interface ModuleRow {
  name: string;
  label: string;
  description: string;
  can_disable: boolean;
  switched_on: boolean;
  enabled: boolean;
  requires: string[];
  changed_at: string | null;
}

const modules = ref<ModuleRow[] | null>(null);
const error = ref<string | null>(null);
const toasts = useToasts();
const session = useSessionStore();
const menu = useMenuStore();

async function load(): Promise<void> {
  error.value = null;
  try {
    modules.value = (await api<{ data: ModuleRow[] }>('GET', '/system/modules')).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}

async function toggle(module: ModuleRow, enabled: boolean): Promise<void> {
  try {
    toasts.success((await api<{ data: { message: string } }>('PUT', `/system/modules/${module.name}`, { enabled })).data.message);
    await load();
    // O menu e o que o app esconde mudam na hora para quem está aqui; os outros veem ao recarregar.
    await session.load();
    if (session.user) await menu.load(session.user.id, true).catch(() => undefined);
  } catch (failure) {
    toasts.error(failure instanceof ApiError ? failure.message : 'Algo deu errado.');
  }
}

function status(module: ModuleRow): { tone: 'success' | 'neutral' | 'warning'; text: string } {
  if (!module.can_disable) return { tone: 'neutral', text: 'Sempre ligado' };
  if (module.enabled) return { tone: 'success', text: 'Ligado' };

  return module.switched_on ? { tone: 'warning', text: 'Esperando dependência' } : { tone: 'neutral', text: 'Desligado' };
}
onMounted(load);
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Módulos" description="O que o cliente vê. Libere cada módulo na entrega: desligado, ele some do sistema e os dados continuam guardados.">
      <UiButton variant="secondary" size="sm" :action="load">Atualizar</UiButton>
    </UiPageHeader>

    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!modules" />
    <template v-else>
      <UiAlert tone="info">Desligado, o módulo some do menu, das telas, da ajuda e da tela Perfis, e a API responde como se ele não existisse. Nada é apagado: ligar de novo volta tudo como estava.</UiAlert>
      <UiCard :title="`${modules.length} módulos`" description="Módulo novo (make module) nasce desligado no servidor do cliente; no seu ambiente de desenvolvimento, nasce ligado.">
        <ul class="divide-y divide-[var(--border-default)]" data-test="modules">
          <li v-for="module in modules" :key="module.name" class="flex flex-wrap items-center gap-3 py-3" :data-test="`module-${module.name}`">
            <div class="min-w-0 flex-1">
              <p class="flex flex-wrap items-center gap-2">
                <span class="font-semibold">{{ module.label }}</span>
                <UiBadge :tone="status(module).tone" data-test="module-status">{{ status(module).text }}</UiBadge>
              </p>
              <p v-if="module.description" class="text-xs text-secondary">{{ module.description }}</p>
              <p v-if="module.requires.length" class="text-xs text-muted">Depende de: {{ module.requires.join(', ') }}</p>
              <p v-if="module.changed_at" class="text-xs text-muted">{{ module.switched_on ? 'Liberado em' : 'Desligado em' }} {{ formatDateTime(module.changed_at) }}</p>
            </div>
            <template v-if="module.can_disable">
              <UiConfirmButton
                v-if="module.switched_on"
                size="sm"
                variant="danger"
                :question="`Desligar ${module.label}? Some para todos; os dados ficam.`"
                confirm-label="Sim, desligar"
                :action="() => toggle(module, false)"
                data-test="module-off"
              >Desligar</UiConfirmButton>
              <UiButton v-else size="sm" :action="() => toggle(module, true)" data-test="module-on">Ligar</UiButton>
            </template>
          </li>
        </ul>
      </UiCard>
    </template>
  </div>
</template>
