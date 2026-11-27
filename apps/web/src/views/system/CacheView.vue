<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiButton, UiCard, UiConfirmButton, UiPageHeader, UiSpinner, formatDateTime, useToasts } from '@demo-base/ui';

/**
 * Plataforma → Cache (ADR-035): os grupos do cache da aplicação (config/app_cache.php), no Redis, com "Limpar" em cada
 * um e "Limpar tudo". Cada grupo já se limpa sozinho quando o dado muda; aqui é para quando algo mudou por fora. Só
 * super administrador; limpar fica na auditoria.
 */
interface Group {
  key: string;
  label: string;
  description: string;
  ttl: number;
  cleared_at: string | null;
}
interface Info {
  store: string;
  groups: Group[];
}

const info = ref<Info | null>(null);
const error = ref<string | null>(null);
const toasts = useToasts();

async function load(): Promise<void> {
  error.value = null;
  try {
    info.value = (await api<{ data: Info }>('GET', '/system/cache')).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}

async function clear(group: string | null): Promise<void> {
  try {
    toasts.success((await api<{ data: { message: string } }>('POST', '/system/cache/clear', { group })).data.message);
    await load();
  } catch (failure) {
    toasts.error(failure instanceof ApiError ? failure.message : 'Algo deu errado.');
  }
}

function lifetime(seconds: number): string {
  if (seconds >= 86400) return `${Math.round(seconds / 86400)} dia(s)`;
  if (seconds >= 3600) return `${Math.round(seconds / 3600)} hora(s)`;

  return seconds >= 60 ? `${Math.round(seconds / 60)} min` : `${seconds} s`;
}
onMounted(load);
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Cache" description="O que o sistema guarda pronto na memória (Redis) para responder rápido. Cada grupo se atualiza sozinho quando o dado muda.">
      <UiButton variant="secondary" size="sm" :action="load">Atualizar</UiButton>
      <UiConfirmButton size="sm" variant="danger" question="Limpar todos os grupos?" confirm-label="Sim, limpar tudo" :action="() => clear(null)" data-test="cache-clear-all">Limpar tudo</UiConfirmButton>
    </UiPageHeader>

    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!info" />
    <template v-else>
      <UiAlert tone="info">Limpar não tira ninguém do sistema: sessões e a fila ficam como estão. O dado é lido do banco de novo na próxima vez.</UiAlert>
      <UiCard :title="`${info.groups.length} grupos`" :description="`Onde fica: ${info.store === 'redis' ? 'Redis' : info.store}.`">
        <table class="w-full text-sm" data-test="cache-groups">
          <thead>
            <tr class="text-left text-xs text-muted">
              <th class="py-2 pr-3 font-semibold">Grupo</th>
              <th class="hidden py-2 pr-3 font-semibold sm:table-cell">Vale até</th>
              <th class="hidden py-2 pr-3 font-semibold md:table-cell">Limpo em</th>
              <th class="py-2" />
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-default)]">
            <tr v-for="group in info.groups" :key="group.key" :data-test="`cache-${group.key}`">
              <td class="py-2 pr-3">
                <span class="font-semibold">{{ group.label }}</span>
                <span class="block text-xs text-secondary">{{ group.description }}</span>
              </td>
              <td class="hidden py-2 pr-3 whitespace-nowrap text-secondary sm:table-cell">{{ lifetime(group.ttl) }}</td>
              <td class="hidden py-2 pr-3 whitespace-nowrap text-secondary md:table-cell">{{ group.cleared_at ? formatDateTime(group.cleared_at) : '—' }}</td>
              <td class="py-2 text-right"><UiButton size="sm" variant="secondary" :action="() => clear(group.key)">Limpar</UiButton></td>
            </tr>
          </tbody>
        </table>
      </UiCard>
    </template>
  </div>
</template>
