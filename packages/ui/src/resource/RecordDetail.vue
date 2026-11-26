<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import UiAlert from '../components/UiAlert.vue';
import UiAuditHistory from '../components/UiAuditHistory.vue';
import UiButton from '../components/UiButton.vue';
import UiDataTable from '../components/UiDataTable.vue';
import UiDrawer from '../components/UiDrawer.vue';
import UiSpinner from '../components/UiSpinner.vue';
import { formatDate, formatDateTime } from '../utils/dates';
import { formatCents } from '../utils/money';
import ActionForm from './ActionForm.vue';
import type { AuditEntry } from '../types';
import { normalizeColumns, type ActionInfo, type Detail, type DetailItem, type Outcome } from './types';

/**
 * A ficha de um registro, aberta por cima da lista (base: rodaro): o que ele é (seções do servidor), o que está ligado
 * a ele (tabelas) e o que dá para fazer (ações; cada uma abre o formulário por cima). O resultado fica aqui, junto dele.
 * O slot `extra` recebe o detalhe carregado. Registro auditado, para o super administrador: o Histórico no fim (ADR-022).
 */
const props = defineProps<{ resource: string; id: string | number }>();
const emit = defineEmits<{ changed: [] }>();
const router = useRouter();

const detail = ref<Detail | null>(null);
const error = ref<string | null>(null);
const loading = ref(false);
const outcome = ref<Outcome | null>(null);
const running = ref<ActionInfo | null>(null);
const copied = ref<string | null>(null);
// Histórico (auditoria): carrega só quando a pessoa abre.
const history = ref<{ data: AuditEntry[]; more: boolean; all: string } | null>(null);
const historyOpen = ref(false);
const historyError = ref<string | null>(null);

async function load(): Promise<void> {
  loading.value = true;
  error.value = null;
  try {
    detail.value = (await api<{ data: Detail }>('GET', `/resources/${props.resource}/${props.id}`)).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? (failure.status === 404 ? 'Não encontrado. Talvez tenha sido excluído.' : failure.message) : 'Algo deu errado.';
  } finally {
    loading.value = false;
  }
}

watch(
  () => props.id,
  () => {
    outcome.value = null;
    history.value = null;
    historyOpen.value = false;
    void load();
  },
  { immediate: true },
);

async function toggleHistory(): Promise<void> {
  historyOpen.value = !historyOpen.value;
  if (!historyOpen.value || history.value || !detail.value?.history) return;
  try {
    const { type, id } = detail.value.history;
    history.value = await api('GET', `/audit/history/${encodeURIComponent(type)}/${encodeURIComponent(id)}`);
  } catch (failure) {
    historyError.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
}

async function done(result: Outcome): Promise<void> {
  running.value = null;
  outcome.value = result;
  emit('changed');
  if (result.download) window.location.assign(result.download);
  if (result.new_tab) window.open(result.new_tab, '_blank', 'noopener');
  if (result.open) await router.push(result.open);
  else await load();
  history.value = null;
  historyOpen.value = false;
}

function show(item: DetailItem): string {
  const value = item.value;
  if (value === null || value === undefined || value === '') return '—';
  if (item.kind === 'money') return formatCents(Number(value));
  if (item.kind === 'date') return formatDate(String(value));
  if (item.kind === 'datetime') return formatDateTime(String(value));
  if (item.kind === 'boolean') return value === true || value === 1 || value === '1' ? 'Sim' : 'Não';

  return String(value);
}

async function copy(text: string, label: string): Promise<void> {
  await navigator.clipboard?.writeText(text);
  copied.value = label;
  setTimeout(() => (copied.value = null), 2000);
}
</script>

<template>
  <div class="space-y-5" data-test="record-detail">
    <UiSpinner v-if="loading && !detail" />
    <UiAlert v-else-if="error" tone="danger">{{ error }}</UiAlert>
    <template v-if="detail">
      <header>
        <h2 class="pr-36 text-xl font-extrabold" data-test="detail-title">{{ detail.title }}</h2>
        <p v-if="detail.subtitle" class="text-secondary">{{ detail.subtitle }}</p>
      </header>

      <UiAlert v-if="outcome" :tone="outcome.tone" data-test="outcome">{{ outcome.message }}</UiAlert>

      <div v-if="detail.actions.length" class="flex flex-wrap gap-2" data-test="detail-actions">
        <UiButton
          v-for="action in detail.actions"
          :key="action.key"
          size="sm"
          :variant="action.destructive ? 'danger' : 'secondary'"
          :data-test="`action-${action.key}`"
          @click="action.link ? router.push(action.link) : (running = action)"
          >{{ action.label }}</UiButton
        >
      </div>

      <section v-for="section in detail.sections" :key="section.title" class="border-t border-default pt-4">
        <h3 class="font-bold">{{ section.title }}</h3>
        <p v-if="section.description" class="text-sm text-secondary">{{ section.description }}</p>
        <dl v-if="section.items" class="mt-3 grid gap-x-6 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
          <div v-for="item in section.items" :key="item.label" class="min-w-0">
            <dt class="text-xs font-semibold text-muted">{{ item.label }}</dt>
            <dd class="text-sm break-words">
              <pre v-if="item.kind === 'json'" class="overflow-x-auto rounded bg-elevated p-2 text-xs">{{ JSON.stringify(item.value, null, 2) }}</pre>
              <a v-else-if="item.kind === 'external' && item.value" :href="String(item.value)" target="_blank" rel="noopener noreferrer" class="font-semibold text-action hover:underline">Abrir ↗</a>
              <a v-else-if="item.kind === 'image' && item.value" :href="String(item.value)" target="_blank" rel="noopener"><img :src="String(item.value)" :alt="item.label" class="mt-1 max-h-64 rounded-md border border-default" loading="lazy" /></a>
              <a v-else-if="item.kind === 'download' && item.value" :href="String(item.value)" download class="font-semibold text-action hover:underline">Baixar arquivo ↓</a>
              <RouterLink v-else-if="item.to" :to="item.to" class="font-semibold text-action hover:underline">{{ show(item) }}</RouterLink>
              <span v-else :class="{ 'whitespace-pre-line': item.kind === 'multiline' }">{{ show(item) }}</span>
              <button v-if="item.copy && item.value" type="button" class="ml-2 text-xs font-semibold text-action" @click="copy(String(item.value), item.label)">{{ copied === item.label ? 'Copiado ✓' : 'Copiar' }}</button>
            </dd>
          </div>
        </dl>
        <div v-if="section.table" class="mt-3 rounded-lg border border-default">
          <UiDataTable :columns="normalizeColumns(section.table.columns)" :rows="section.table.rows" :empty="section.table.empty ?? 'Nada por aqui.'" />
        </div>
      </section>

      <section v-if="detail.history" class="border-t border-default pt-4" data-test="detail-history">
        <button type="button" class="font-bold" :aria-expanded="historyOpen" @click="toggleHistory">{{ historyOpen ? '▾' : '▸' }} Histórico</button>
        <div v-if="historyOpen" class="mt-3 space-y-2">
          <UiAlert v-if="historyError" tone="danger">{{ historyError }}</UiAlert>
          <UiSpinner v-else-if="!history" />
          <template v-else>
            <UiAuditHistory :entries="history.data" empty="Nada registrado desde que a auditoria foi ligada." />
            <RouterLink :to="history.all" class="inline-block text-sm font-semibold text-action hover:underline">{{ history.more ? 'Ver tudo na Auditoria' : 'Abrir na Auditoria' }} →</RouterLink>
          </template>
        </div>
      </section>

      <slot name="extra" :detail="detail" />
    </template>

    <UiDrawer :open="running !== null" :level="2" :title="running?.label" :subtitle="detail?.title" @close="running = null">
      <ActionForm v-if="running && detail" :key="running.key" :resource="resource" :action="running" :ids="[detail.id]" @done="done" @cancel="running = null" />
    </UiDrawer>
  </div>
</template>
