<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiBadge, UiButton, UiCard, UiPageHeader, UiSpinner, formatDateTime } from '@demo-base/ui';

/**
 * Plataforma → Saúde (ADR-019/024): o que está rodando e o que parou (banco, Redis, fila, agendador, disco, backup), as
 * informações da instalação e os atalhos para o Horizon e o Pulse. Só super administrador.
 */
type Tone = 'success' | 'warning' | 'danger';
interface Status {
  checks: { key: string; label: string; status: Tone; detail: string }[];
  info: { label: string; value: string }[];
  links: { label: string; url: string }[];
  checked_at: string;
}

const status = ref<Status | null>(null);
const error = ref<string | null>(null);
const word: Record<Tone, string> = { success: 'OK', warning: 'Atenção', danger: 'Problema' };

async function load(): Promise<void> {
  error.value = null;
  try {
    status.value = (await api<{ data: Status }>('GET', '/system/status')).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}
onMounted(load);
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Saúde do sistema" description="O que está rodando e o que parou. Só o super administrador vê.">
      <UiButton variant="secondary" size="sm" :action="load" data-test="health-refresh">Verificar de novo</UiButton>
    </UiPageHeader>

    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!status" />
    <template v-else>
      <UiCard title="Verificações" :description="`Verificado em ${formatDateTime(status.checked_at)}.`">
        <ul class="divide-y divide-[var(--border-default)]" data-test="health-checks">
          <li v-for="check in status.checks" :key="check.key" class="flex flex-wrap items-center gap-3 py-3" :data-test="`check-${check.key}`">
            <UiBadge :tone="check.status">{{ word[check.status] }}</UiBadge>
            <span class="font-semibold">{{ check.label }}</span>
            <span class="text-sm text-secondary">{{ check.detail }}</span>
          </li>
        </ul>
      </UiCard>

      <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <UiCard title="Instalação">
          <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
            <div v-for="item in status.info" :key="item.label" class="min-w-0">
              <dt class="text-xs font-semibold text-muted">{{ item.label }}</dt>
              <dd class="text-sm break-words">{{ item.value }}</dd>
            </div>
          </dl>
        </UiCard>
        <UiCard title="Ferramentas" description="Abrem em outra aba, com o mesmo login.">
          <ul class="space-y-2">
            <li v-for="link in status.links" :key="link.url">
              <a :href="link.url" target="_blank" rel="noopener" class="font-semibold text-action hover:underline">{{ link.label }} ↗</a>
            </li>
            <li><RouterLink to="/plataforma/backups" class="font-semibold text-action hover:underline">Backups →</RouterLink></li>
            <li><RouterLink to="/plataforma/auditoria" class="font-semibold text-action hover:underline">Auditoria →</RouterLink></li>
          </ul>
        </UiCard>
      </div>
    </template>
  </div>
</template>
