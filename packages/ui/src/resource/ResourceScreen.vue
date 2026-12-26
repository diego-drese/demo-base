<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { API, api, ApiError } from '@demo-base/api-client';
import UiAlert from '../components/UiAlert.vue';
import UiButton from '../components/UiButton.vue';
import UiChips from '../components/UiChips.vue';
import UiDataTable from '../components/UiDataTable.vue';
import UiDateRange from '../components/UiDateRange.vue';
import UiDrawer from '../components/UiDrawer.vue';
import UiPageHeader from '../components/UiPageHeader.vue';
import UiPagination from '../components/UiPagination.vue';
import UiSelect from '../components/UiSelect.vue';
import UiSelect2 from '../components/UiSelect2.vue';
import UiSpinner from '../components/UiSpinner.vue';
import type { DateRange } from '../types';
import ActionForm from './ActionForm.vue';
import { optionsSource } from './optionsSource';
import RecordDetail from './RecordDetail.vue';
import { RESOURCE_CHANGED_EVENT } from './events';
import type { ActionInfo, FilterInfo, ListMeta, Outcome, ResourceRow } from './types';

/**
 * TODA tela de lista/cadastro (ADR-011/015; base: ResourceScreen do rodaro): pílulas com contagem, busca, filtros,
 * tabela com ordenação, ações em lote e avulsas (Novo), exportar e o registro aberto à direita.
 * TUDO o que muda o que aparece fica na URL (situacao, busca, ordem, filtros, abrir), então um link ou F5 abrem a mesma
 * visão. A tela não sabe nada do negócio: o Resource da API diz o que mostrar.
 */
const props = defineProps<{ resource: string; title: string; description?: string; empty?: string }>();
const route = useRoute();
const router = useRouter();

const rows = ref<ResourceRow[]>([]);
const meta = ref<ListMeta | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);
const page = ref(1);
const pageSize = ref(25);
const selected = ref<(string | number)[]>([]);
const running = ref<ActionInfo | null>(null);
const outcome = ref<Outcome | null>(null);
const search = ref('');

/** A URL sem o registro aberto: é o que vai para a API. */
const query = computed(
  () => Object.fromEntries(Object.entries(route.query).filter(([key, value]) => key !== 'abrir' && typeof value === 'string' && value !== '')) as Record<string, string>,
);
const opened = computed(() => (typeof route.query.abrir === 'string' && route.query.abrir !== '' ? route.query.abrir : null));

function setQuery(changes: Record<string, string | null>): void {
  const next: Record<string, string> = { ...(route.query as Record<string, string>) };
  for (const [key, value] of Object.entries(changes)) {
    if (value === null || value === '') delete next[key];
    else next[key] = value;
  }
  void router.replace({ query: next });
}

async function load(): Promise<void> {
  loading.value = true;
  error.value = null;
  try {
    const params = new URLSearchParams({ ...query.value, page: String(page.value), per_page: String(pageSize.value) });
    const response = await api<{ data: ResourceRow[]; meta: ListMeta }>('GET', `/resources/${props.resource}?${params}`);
    rows.value = response.data;
    meta.value = response.meta;
    selected.value = selected.value.filter((id) => response.data.some((row) => row.id === id));
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  } finally {
    loading.value = false;
  }
}

watch(
  query,
  (now, before) => {
    search.value = now.busca ?? '';
    if (JSON.stringify(now) === JSON.stringify(before)) return;
    if (page.value !== 1) page.value = 1;
    else void load();
  },
  { immediate: true },
);
watch([page, pageSize], () => void load());
// O app usa este mesmo componente em todas as telas Resource: ao ir de uma para outra (Documentos → Aceites), o Vue o
// reaproveita e só troca o `resource`. Começa do zero e carrega a lista da tela nova.
watch(
  () => props.resource,
  () => {
    rows.value = [];
    meta.value = null;
    selected.value = [];
    running.value = null;
    outcome.value = null;
    if (page.value !== 1) page.value = 1;
    else void load();
  },
);

const situation = computed({
  get: () => query.value.situacao ?? meta.value?.situation ?? '',
  set: (value: string) => setQuery({ situacao: value === meta.value?.situations[0]?.key ? null : value }),
});
const standalone = computed(() => meta.value?.actions.filter((action) => action.scope === 'standalone') ?? []);
const bulk = computed(() => meta.value?.actions.filter((action) => action.scope === 'bulk') ?? []);
const sortKey = computed(() => (query.value.ordem ?? '').replace(/^-/, '') || undefined);
const sortDir = computed(() => ((query.value.ordem ?? '').startsWith('-') ? 'desc' : 'asc'));

function sortBy(key: string): void {
  setQuery({ ordem: sortKey.value === key && sortDir.value === 'asc' ? `-${key}` : key });
}

// ---- filtros visíveis (os valores moram na URL)
const sources = computed(() => Object.fromEntries((meta.value?.filters ?? []).filter((f) => f.source).map((f) => [f.key, optionsSource(f.source!)])));
const filterValue = (filter: FilterInfo) => query.value[filter.key] ?? '';
const rangeValue = (filter: FilterInfo): DateRange => ({ from: query.value[`${filter.key}_de`] ?? '', to: query.value[`${filter.key}_ate`] ?? '' });
const activeFilters = computed(() =>
  (meta.value?.filters ?? []).filter((filter) => (filter.type === 'date_range' ? rangeValue(filter).from || rangeValue(filter).to : filterValue(filter))).length,
);

function clearFilters(): void {
  const changes: Record<string, null> = {};
  for (const filter of meta.value?.filters ?? []) {
    changes[filter.key] = null;
    changes[`${filter.key}_de`] = null;
    changes[`${filter.key}_ate`] = null;
  }
  setQuery(changes);
}

const exportUrl = (format: 'csv' | 'xlsx') => `${API}/resources/${props.resource}/export?${new URLSearchParams({ ...query.value, formato: format })}`;

/** Uma ação da ficha terminou: avisa quem depende desta tela e recarrega a lista. */
function changed(): void {
  window.dispatchEvent(new CustomEvent(RESOURCE_CHANGED_EVENT, { detail: { resource: props.resource } }));
  void load();
}

async function done(result: Outcome): Promise<void> {
  running.value = null;
  // Quem depende desta tela fica sabendo (ex.: depois de editar em Plataforma → Menus, o menu lateral recarrega).
  window.dispatchEvent(new CustomEvent(RESOURCE_CHANGED_EVENT, { detail: { resource: props.resource } }));
  outcome.value = result;
  selected.value = [];
  if (result.download) window.location.assign(result.download);
  if (result.new_tab) window.open(result.new_tab, '_blank', 'noopener');
  if (result.open) await router.push(result.open);
  await load();
}
</script>

<template>
  <div class="w-full" data-test="resource-screen">
    <UiPageHeader :title="title" :description="description">
      <template v-if="meta?.exportable && rows.length">
        <a :href="exportUrl('xlsx')" class="text-sm font-semibold text-action hover:underline" data-test="export-xlsx">Exportar Excel</a>
        <a :href="exportUrl('csv')" class="text-sm font-semibold text-action hover:underline" data-test="export-csv">CSV</a>
      </template>
      <UiButton v-for="action in standalone" :key="action.key" :data-test="`action-${action.key}`" @click="action.link ? router.push(action.link) : (running = action)">{{ action.label }}</UiButton>
    </UiPageHeader>

    <UiAlert v-if="outcome" :tone="outcome.tone" class="mb-4" data-test="outcome">{{ outcome.message }}</UiAlert>

    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <UiChips v-if="meta?.situations.length" v-model="situation" :options="meta.situations" />
      <span v-else />
      <form class="flex gap-2" @submit.prevent="setQuery({ busca: search.trim() })">
        <input v-model="search" type="search" class="ui-control w-full lg:w-72" placeholder="Buscar" aria-label="Buscar" data-test="search" @search="setQuery({ busca: search.trim() })" />
      </form>
    </div>

    <div v-if="meta?.filters.length" class="mb-4 flex flex-wrap items-end gap-4 rounded-lg border border-default bg-surface px-4 py-3" data-test="filters">
      <template v-for="filter in meta.filters" :key="filter.key">
        <UiDateRange
          v-if="filter.type === 'date_range'"
          :label="filter.label"
          :shortcuts="false"
          :model-value="rangeValue(filter)"
          @update:model-value="(range: DateRange) => setQuery({ [`${filter.key}_de`]: range.from || null, [`${filter.key}_ate`]: range.to || null })"
        />
        <div v-else class="w-full sm:w-64">
          <p class="mb-1.5 text-sm font-semibold">{{ filter.label }}</p>
          <UiSelect
            v-if="filter.type === 'select'"
            :options="filter.options ?? []"
            :model-value="filterValue(filter)"
            placeholder="Todos"
            :aria-label="filter.label"
            @update:model-value="(value: unknown) => setQuery({ [filter.key]: value ? String(value) : null })"
          />
          <UiSelect2
            v-else-if="filter.type === 'select2' && sources[filter.key]"
            :search="sources[filter.key]!.search"
            :resolve="sources[filter.key]!.resolve"
            :model-value="filterValue(filter)"
            placeholder="Todos"
            :aria-label="filter.label"
            @update:model-value="(value: unknown) => setQuery({ [filter.key]: value ? String(value) : null })"
          />
        </div>
      </template>
      <button v-if="activeFilters" type="button" class="pb-3 text-sm font-semibold text-action" data-test="clear-filters" @click="clearFilters">limpar filtros</button>
    </div>

    <div v-if="selected.length && bulk.length" class="mb-3 flex flex-wrap items-center gap-2 rounded-md border border-default bg-elevated px-3 py-2 text-sm" data-test="bulk">
      <strong>{{ selected.length }} marcado(s):</strong>
      <UiButton v-for="action in bulk" :key="action.key" size="sm" :variant="action.destructive ? 'danger' : 'secondary'" :data-test="`bulk-${action.key}`" @click="running = action">{{ action.label }}</UiButton>
    </div>

    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <div v-else class="finish-surface overflow-hidden rounded-lg border border-default bg-surface">
      <UiSpinner v-if="loading && !meta" />
      <template v-else>
        <UiDataTable
          v-model:selected="selected"
          :class="{ 'opacity-60': loading }"
          :columns="meta?.columns ?? []"
          :rows="rows"
          :selectable="bulk.length > 0"
          :sort-key="sortKey"
          :sort-dir="sortDir"
          :empty="empty ?? 'Nada por aqui com esse filtro.'"
          openable
          @sort="sortBy"
          @open="(id: string | number) => setQuery({ abrir: String(id) })"
        />
        <UiPagination v-model:page="page" v-model:page-size="pageSize" :total="meta?.total ?? 0" :pages="meta?.pages ?? 1" :sizes="[25, 50, 100]" />
      </template>
    </div>

    <UiDrawer :open="opened !== null" bare @close="setQuery({ abrir: null })">
      <RecordDetail v-if="opened !== null" :resource="resource" :id="opened" @changed="changed">
        <template #extra="{ detail }"><slot name="detail" :detail="detail" /></template>
      </RecordDetail>
    </UiDrawer>

    <UiDrawer :open="running !== null" :level="2" :title="running?.label" :subtitle="running?.scope === 'bulk' ? `${selected.length} marcado(s)` : undefined" @close="running = null">
      <ActionForm v-if="running" :key="running.key" :resource="resource" :action="running" :ids="selected" @done="done" @cancel="running = null" />
    </UiDrawer>
  </div>
</template>
