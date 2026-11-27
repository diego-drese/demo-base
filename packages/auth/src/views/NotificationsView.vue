<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiBadge, UiButton, UiEmpty, UiPageHeader, UiSpinner, formatDateTime } from '@demo-base/ui';
import { useNotificationsStore } from '../notifications';

/**
 * Notificações (ADR-029): as não lidas e todas, marcar como lida, marcar todas, abrir o que a notificação aponta. Serve
 * aos dois apps (a equipe e o portal).
 */
interface Item {
  id: number;
  type: string;
  title: string;
  body: string | null;
  url: string | null;
  critical: boolean;
  read: boolean;
  created_at: string;
}

const router = useRouter();
const bell = useNotificationsStore();
const filter = ref<'nao-lidas' | 'todas'>('nao-lidas');
const items = ref<Item[] | null>(null);
const page = ref(1);
const pages = ref(1);
const error = ref<string | null>(null);

async function load(more = false): Promise<void> {
  error.value = null;
  try {
    const next = more ? page.value + 1 : 1;
    const response = await api<{ data: Item[]; meta: { unread: number; page: number; pages: number } }>('GET', `/me/notifications?filtro=${filter.value}&page=${next}`);
    items.value = more ? [...(items.value ?? []), ...response.data] : response.data;
    page.value = response.meta.page;
    pages.value = response.meta.pages;
    bell.unread = response.meta.unread;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}

async function markRead(item: Item): Promise<void> {
  if (item.read) return;
  item.read = true;
  bell.unread = (await api<{ data: { unread: number } }>('POST', `/me/notifications/${item.id}/read`)).data.unread;
}

async function open(item: Item): Promise<void> {
  await markRead(item);
  if (!item.url) return;
  const url = new URL(item.url, window.location.origin);
  if (url.origin === window.location.origin) await router.push(url.pathname + url.search);
  else window.location.assign(item.url);
}

async function readAll(): Promise<void> {
  await api('POST', '/me/notifications/read-all');
  bell.unread = 0;
  await load();
}

watch(filter, () => void load());
onMounted(() => void load());
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Notificações" description="Os avisos do sistema para você. Escolha o que chega por e-mail e no aparelho em Meu perfil.">
      <UiButton v-if="bell.unread" size="sm" variant="secondary" :action="readAll" data-test="read-all">Marcar todas como lidas</UiButton>
    </UiPageHeader>

    <div class="flex gap-2" role="tablist">
      <UiButton size="sm" :variant="filter === 'nao-lidas' ? 'primary' : 'ghost'" role="tab" :aria-selected="filter === 'nao-lidas'" data-test="filter-unread" @click="filter = 'nao-lidas'">Não lidas{{ bell.unread ? ` (${bell.unread})` : '' }}</UiButton>
      <UiButton size="sm" :variant="filter === 'todas' ? 'primary' : 'ghost'" role="tab" :aria-selected="filter === 'todas'" data-test="filter-all" @click="filter = 'todas'">Todas</UiButton>
    </div>

    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!items" />
    <UiEmpty v-else-if="!items.length" :title="filter === 'nao-lidas' ? 'Nada novo' : 'Nenhuma notificação'" description="Quando algo acontecer, aparece aqui." />
    <ul v-else class="divide-y divide-[var(--border-default)] rounded-lg border border-default bg-surface" data-test="notifications">
      <li v-for="item in items" :key="item.id" class="flex items-start gap-3 p-4" :class="item.read ? '' : 'bg-action/5'" :data-test="`notification-${item.id}`">
        <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="item.read ? 'bg-transparent' : 'bg-action'" aria-hidden="true" />
        <button type="button" class="min-w-0 flex-1 text-left" @click="open(item)">
          <span class="flex flex-wrap items-center gap-2">
            <span class="font-semibold">{{ item.title }}</span>
            <UiBadge v-if="item.critical" tone="warning">importante</UiBadge>
          </span>
          <span v-if="item.body" class="mt-0.5 block text-sm text-secondary">{{ item.body }}</span>
          <span class="mt-1 block text-xs text-muted">{{ formatDateTime(item.created_at) }}</span>
        </button>
        <button v-if="!item.read" type="button" class="shrink-0 text-xs font-semibold text-action hover:underline" @click="markRead(item)">marcar como lida</button>
      </li>
    </ul>
    <UiButton v-if="items && page < pages" variant="secondary" size="sm" :action="() => load(true)">Ver mais</UiButton>
  </div>
</template>
