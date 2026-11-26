<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { Select2Page, SelectOption } from '../types';
import UiSelect from './UiSelect.vue';

/**
 * Busca no servidor para quem tem lista grande (ADR-012): única ou múltipla (`multiple`), SEMPRE limitada.
 * - Traz `limit` itens (10) e filtra de novo a cada tecla, esperando 250 ms; nunca carrega a lista inteira.
 * - Dependente: `params` vão junto em toda busca (ex.: `{ states: ['RS', 'SC'] }` → só cidades desses estados).
 *   Quando os `params` mudam, as escolhas que não valem mais saem sozinhas (pergunta de novo ao `resolve`).
 * - `resolve` traz o nome dos valores já escolhidos (formulário de edição, ou depois de mudar os `params`).
 *
 * Com a API, as duas funções viram uma chamada ao endpoint padrão de opções (`/api/v1/options/{fonte}`, bloco 3).
 */
const props = withDefaults(
  defineProps<{
    search: (query: string, params: Record<string, unknown>, limit: number) => Promise<Select2Page>;
    resolve: (values: (string | number)[], params: Record<string, unknown>) => Promise<SelectOption[]>;
    params?: Record<string, unknown>;
    multiple?: boolean;
    limit?: number;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    id?: string;
    ariaLabel?: string;
    /** Texto quando falta escolher o campo de que este depende (ex.: "Escolha o estado primeiro."). */
    waitingText?: string;
  }>(),
  { params: () => ({}), multiple: false, limit: 10, placeholder: 'Digite para buscar…', disabled: false, invalid: false, id: undefined, ariaLabel: undefined, waitingText: undefined },
);
const model = defineModel<unknown>();

const results = ref<SelectOption[]>([]);
const total = ref(0);
const known = ref<SelectOption[]>([]);
const loading = ref(false);
const lastQuery = ref('');
let timer: ReturnType<typeof setTimeout> | undefined;
let ticket = 0;

const values = computed<(string | number)[]>(() => {
  if (props.multiple) return Array.isArray(model.value) ? (model.value as (string | number)[]) : [];

  return model.value === null || model.value === undefined || model.value === '' ? [] : [model.value as string | number];
});
const footer = computed(() => (total.value > results.value.length ? `mostrando ${results.value.length} de ${total.value.toLocaleString('pt-BR')}, continue digitando` : undefined));

async function run(query: string): Promise<void> {
  const mine = ++ticket;
  loading.value = true;
  try {
    const page = await props.search(query, props.params, props.limit);
    if (mine !== ticket) return;
    results.value = page.items.slice(0, props.limit);
    total.value = page.total;
  } catch {
    if (mine === ticket) {
      results.value = [];
      total.value = 0;
    }
  } finally {
    if (mine === ticket) loading.value = false;
  }
}

function onSearch(query: string): void {
  lastQuery.value = query;
  clearTimeout(timer);
  timer = setTimeout(() => void run(query), 250);
}

/**
 * Lembra o nome de tudo que foi escolhido, para mostrar as etiquetas mesmo fora da página atual. Valor posto pelo código
 * (o CEP preencheu a cidade, o formulário carregou) e que não está nos resultados: pergunta o nome ao servidor.
 */
watch(model, async () => {
  const missing = values.value.filter((value) => !known.value.some((option) => String(option.value) === String(value)));
  const found = missing.map((value) => results.value.find((option) => String(option.value) === String(value))).filter((option): option is SelectOption => !!option);
  known.value = [...known.value, ...found];
  const unknown = missing.filter((value) => !found.some((option) => String(option.value) === String(value)));
  if (unknown.length) {
    const named = await props.resolve(unknown, props.params).catch(() => [] as SelectOption[]);
    known.value = [...known.value, ...named.filter((option) => !known.value.some((one) => String(one.value) === String(option.value)))];
  }
});

async function syncChosen(): Promise<void> {
  if (!values.value.length) return;
  const valid = await props.resolve(values.value, props.params);
  known.value = valid;
  const keep = values.value.filter((value) => valid.some((option) => String(option.value) === String(value)));
  if (keep.length !== values.value.length) model.value = props.multiple ? keep : (keep[0] ?? '');
}

void syncChosen();
watch(
  () => JSON.stringify(props.params),
  () => {
    results.value = [];
    total.value = 0;
    void syncChosen();
  },
);
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
  <UiSelect
    v-model="model"
    :options="results"
    :known="known"
    :multiple="multiple"
    :placeholder="waitingText ?? placeholder"
    :disabled="disabled || !!waitingText"
    :invalid="invalid"
    :id="id"
    :aria-label="ariaLabel"
    :loading="loading"
    :footer="footer"
    :empty-text="loading ? 'Buscando…' : lastQuery ? 'Nada encontrado.' : 'Digite para buscar.'"
    remote
    data-test="select2"
    @open="onSearch(lastQuery)"
    @search="onSearch"
  />
</template>
