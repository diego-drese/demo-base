<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiBadge, UiButton, UiCard, UiSpinner, useToasts } from '@demo-base/ui';
import { useNotificationsStore } from './notifications';
import { currentSubscription, disablePush, enablePush, pushSupported } from './push';

/**
 * "Meu perfil → Notificações" (ADR-029): o que chega por e-mail e no aparelho, tipo a tipo; ligar o push neste
 * aparelho; e o botão de teste. O sino ("no sistema") sempre recebe.
 */
interface TypeRow {
  type: string;
  label: string;
  group: string;
  critical: boolean;
  email: boolean;
  push: boolean;
}
interface Settings {
  types: TypeRow[];
  push: { available: boolean; public_key: string | null; devices: number };
}

const settings = ref<Settings | null>(null);
const error = ref<string | null>(null);
const thisDevice = ref(false);
const saving = ref(false);
const toasts = useToasts();
const supported = pushSupported();

const groups = computed(() => {
  const map = new Map<string, TypeRow[]>();
  for (const row of settings.value?.types ?? []) map.set(row.group, [...(map.get(row.group) ?? []), row]);

  return [...map.entries()];
});

async function load(): Promise<void> {
  try {
    settings.value = (await api<{ data: Settings }>('GET', '/me/notifications/preferences')).data;
    thisDevice.value = (await currentSubscription()) !== null;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}

async function save(): Promise<void> {
  if (!settings.value) return;
  saving.value = true;
  try {
    settings.value = (await api<{ data: Settings }>('PUT', '/me/notifications/preferences', { types: settings.value.types.map(({ type, email, push }) => ({ type, email, push })) })).data;
    toasts.success('Preferências salvas.');
  } catch (failure) {
    toasts.error(failure instanceof ApiError ? failure.message : 'Não foi possível salvar.');
  } finally {
    saving.value = false;
  }
}

async function turnOn(): Promise<void> {
  const key = settings.value?.push.public_key;
  if (!key) return;
  try {
    if (await enablePush(key)) {
      thisDevice.value = true;
      toasts.success('Push ligado neste aparelho.');
      await load();
    } else {
      toasts.warning('O navegador não deu permissão. Libere as notificações do site nas configurações dele.');
    }
  } catch {
    toasts.error('Não foi possível ligar o push neste aparelho.');
  }
}

async function turnOff(): Promise<void> {
  await disablePush();
  thisDevice.value = false;
  toasts.success('Push desligado neste aparelho.');
  await load();
}

async function test(): Promise<void> {
  const response = await api<{ data: { message: string } }>('POST', '/me/notifications/test');
  toasts.success(response.data.message);
  await useNotificationsStore().refresh();
}

onMounted(load);
</script>

<template>
  <UiCard title="Notificações" description="No sistema (o sino) você sempre recebe. Escolha o que também chega por e-mail e no aparelho.">
    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!settings" />
    <div v-else class="space-y-4" data-test="notification-settings">
      <div class="rounded-md bg-elevated p-3 text-sm" data-test="push-device">
        <template v-if="!settings.push.available">O push no aparelho ainda não foi ligado nesta instalação.</template>
        <template v-else-if="!supported">Este navegador não aceita push. No celular, instale o site na tela inicial e abra por ele.</template>
        <div v-else class="flex flex-wrap items-center gap-2">
          <span class="flex-1">
            Push neste aparelho: <UiBadge :tone="thisDevice ? 'success' : 'neutral'">{{ thisDevice ? 'ligado' : 'desligado' }}</UiBadge>
            <span class="ml-1 text-xs text-muted">({{ settings.push.devices }} aparelho(s) com push)</span>
          </span>
          <UiButton v-if="!thisDevice" size="sm" data-test="push-on" :action="turnOn">Ligar neste aparelho</UiButton>
          <UiButton v-else size="sm" variant="ghost" data-test="push-off" :action="turnOff">Desligar neste aparelho</UiButton>
          <UiButton size="sm" variant="secondary" data-test="push-test" :action="test">Enviar teste</UiButton>
        </div>
      </div>

      <table class="w-full text-sm">
        <thead>
          <tr class="text-left text-xs text-muted">
            <th class="py-1 pr-2 font-semibold">Aviso</th>
            <th class="w-20 py-1 text-center font-semibold">E-mail</th>
            <th class="w-20 py-1 text-center font-semibold">Aparelho</th>
          </tr>
        </thead>
        <tbody v-for="[group, rows] in groups" :key="group">
          <tr><td colspan="3" class="pt-3 pb-1 text-xs font-semibold tracking-wide text-muted uppercase">{{ group }}</td></tr>
          <tr v-for="row in rows" :key="row.type" class="border-t border-default" :data-test="`pref-${row.type}`">
            <td class="py-2 pr-2">{{ row.label }} <UiBadge v-if="row.critical" tone="warning" class="ml-1">sai na hora</UiBadge></td>
            <td class="py-2 text-center"><input v-model="row.email" type="checkbox" :aria-label="`${row.label}: e-mail`" /></td>
            <td class="py-2 text-center"><input v-model="row.push" type="checkbox" :aria-label="`${row.label}: aparelho`" /></td>
          </tr>
        </tbody>
      </table>
      <p class="text-xs text-muted">O que não é "sai na hora" chega por e-mail e no aparelho no horário comercial.</p>
      <UiButton size="sm" :loading="saving" data-test="pref-save" @click="save">Salvar preferências</UiButton>
    </div>
  </UiCard>
</template>
