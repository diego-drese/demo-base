<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiButton, UiCard, UiEmpty, UiPageHeader, UiSpinner, formatDateTime, useToasts } from '@demo-base/ui';

/**
 * Plataforma → Backups (ADR-024; base: rodaro): os backups guardados, baixar e "Fazer backup agora". O diário roda sozinho;
 * os antigos saem pela política de retenção, nunca à mão. Restaurar: docs/PADROES.md. Só super administrador.
 */
interface BackupRow {
  disk: string;
  path: string;
  name: string;
  date: string;
  size: number;
  download: string;
}
interface Info {
  enabled: boolean;
  disks: string[];
  encrypted: boolean;
  backups: BackupRow[];
}

const info = ref<Info | null>(null);
const error = ref<string | null>(null);
const toasts = useToasts();

async function load(): Promise<void> {
  error.value = null;
  try {
    info.value = (await api<{ data: Info }>('GET', '/system/backups')).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}

async function runNow(): Promise<void> {
  try {
    toasts.success((await api<{ data: { message: string } }>('POST', '/system/backups')).data.message);
  } catch (failure) {
    toasts.error(failure instanceof ApiError ? failure.message : 'Algo deu errado.');
  }
}

function size(bytes: number): string {
  return bytes >= 1024 ** 2 ? `${(bytes / 1024 ** 2).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(bytes / 1024))} kB`;
}
const total = computed(() => size((info.value?.backups ?? []).reduce((sum, one) => sum + one.size, 0)));
onMounted(load);
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Backups" description="Banco de dados e arquivos enviados. Um por dia, sozinho; os antigos saem pela política de retenção.">
      <UiButton variant="secondary" size="sm" :action="load">Atualizar</UiButton>
      <UiButton size="sm" :action="runNow" data-test="backup-run">Fazer backup agora</UiButton>
    </UiPageHeader>

    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!info" />
    <template v-else>
      <UiAlert v-if="!info.enabled" tone="warning">O backup diário está desligado (BACKUP_ENABLED=false).</UiAlert>
      <UiAlert v-if="!info.encrypted" tone="info">Os arquivos não têm senha. Em produção, defina BACKUP_ARCHIVE_PASSWORD e guarde a senha fora do servidor.</UiAlert>

      <UiCard :title="`${info.backups.length} backup(s) · ${total}`" :description="`Disco: ${info.disks.join(', ')}. Baixar fica registrado na auditoria.`">
        <UiEmpty v-if="!info.backups.length" title="Nenhum backup ainda" description="O primeiro sai na madrugada, ou agora pelo botão “Fazer backup agora”." />
        <table v-else class="w-full text-sm" data-test="backup-list">
          <thead>
            <tr class="text-left text-xs text-muted">
              <th class="py-2 pr-3 font-semibold">Quando</th>
              <th class="py-2 pr-3 font-semibold">Arquivo</th>
              <th class="py-2 pr-3 text-right font-semibold">Tamanho</th>
              <th class="py-2" />
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-default)]">
            <tr v-for="backup in info.backups" :key="backup.disk + backup.path">
              <td class="py-2 pr-3">{{ formatDateTime(backup.date) }}</td>
              <td class="py-2 pr-3 text-secondary">{{ backup.name }}</td>
              <td class="py-2 pr-3 text-right">{{ size(backup.size) }}</td>
              <td class="py-2 text-right"><a :href="backup.download" class="font-semibold text-action hover:underline" download>Baixar ↓</a></td>
            </tr>
          </tbody>
        </table>
      </UiCard>
    </template>
  </div>
</template>
