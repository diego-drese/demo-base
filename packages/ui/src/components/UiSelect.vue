<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import type { SelectOption } from '../types';

/**
 * O select do sistema, estilo select2 (base: UiSelect do rodaro): campo fechado mostrando a escolha (ou as escolhas como
 * etiquetas, com `multiple`) que abre uma lista com busca. Teclado: ↑ ↓ movem, Enter escolhe, Esc fecha, Backspace com a
 * busca vazia tira a última etiqueta. Para lista curta e conhecida (situação, tipo, perfil).
 * Lista grande (cidades, clientes) usa o `UiSelect2`, que busca no servidor e é construído sobre este (modo `remote`).
 */
const props = withDefaults(
  defineProps<{
    options: SelectOption[];
    multiple?: boolean;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    ariaLabel?: string;
    id?: string;
    emptyText?: string;
    /** Escolha única: oferece "Nenhum" (volta para ''). */
    clearable?: boolean;
    /** A busca não filtra aqui: emite `search` e quem usa troca as `options` (UiSelect2). */
    remote?: boolean;
    /** Opções já escolhidas que podem não estar em `options` (modo remoto): só para mostrar o nome. */
    known?: SelectOption[];
    loading?: boolean;
    /** Linha de rodapé da lista (ex.: "mostrando 10 de 5.570, continue digitando"). */
    footer?: string;
  }>(),
  {
    multiple: false,
    placeholder: 'Escolha…',
    disabled: false,
    invalid: false,
    ariaLabel: undefined,
    id: undefined,
    emptyText: 'Nada encontrado.',
    clearable: true,
    remote: false,
    known: () => [],
    loading: false,
    footer: undefined,
  },
);
const model = defineModel<unknown>();
const emit = defineEmits<{ search: [query: string]; open: [] }>();

const uid = useId();
const root = ref<HTMLElement | null>(null);
const input = ref<HTMLInputElement | null>(null);
const open = ref(false);
const query = ref('');
const active = ref(0);

const same = (a: unknown, b: unknown) => String(a) === String(b);
const chosen = computed<(string | number)[]>(() => {
  if (props.multiple) return Array.isArray(model.value) ? (model.value as (string | number)[]) : [];

  return model.value === null || model.value === undefined || model.value === '' ? [] : [model.value as string | number];
});
const isChosen = (value: string | number) => chosen.value.some((one) => same(one, value));
const optionOf = (value: string | number) => props.options.find((option) => same(option.value, value)) ?? props.known.find((option) => same(option.value, value));

const visible = computed(() => {
  if (props.remote) return props.options;
  const term = query.value.trim().toLocaleLowerCase('pt-BR');
  if (term === '') return props.options;

  return props.options.filter((option) => `${option.label} ${option.hint ?? ''} ${option.tag ?? ''}`.toLocaleLowerCase('pt-BR').includes(term));
});

watch(visible, () => (active.value = 0));
watch(query, (value) => {
  if (props.remote) emit('search', value);
});

function show(): void {
  if (props.disabled || open.value) return;
  open.value = true;
  emit('open');
  const index = visible.value.findIndex((option) => isChosen(option.value));
  active.value = index >= 0 ? index : 0;
  void nextTick(() => input.value?.focus());
}

function close(): void {
  open.value = false;
  query.value = '';
}

function choose(option: SelectOption | undefined): void {
  if (!option || option.disabled) return;
  if (props.multiple) {
    model.value = isChosen(option.value) ? chosen.value.filter((one) => !same(one, option.value)) : [...chosen.value, option.value];
    query.value = '';
    void nextTick(() => input.value?.focus());
  } else {
    model.value = option.value;
    close();
  }
}

function remove(value: string | number): void {
  model.value = props.multiple ? chosen.value.filter((one) => !same(one, value)) : '';
}

function scrollActive(): void {
  void nextTick(() => root.value?.querySelector(`[data-index="${active.value}"]`)?.scrollIntoView?.({ block: 'nearest' }));
}

function onKey(event: KeyboardEvent): void {
  if (event.key === 'ArrowDown') {
    event.preventDefault();
    if (!open.value) return show();
    active.value = Math.min(active.value + 1, visible.value.length - 1);
    scrollActive();
  } else if (event.key === 'ArrowUp') {
    event.preventDefault();
    active.value = Math.max(active.value - 1, 0);
    scrollActive();
  } else if (event.key === 'Enter') {
    event.preventDefault();
    if (open.value) choose(visible.value[active.value]);
    else show();
  } else if (event.key === 'Escape' && open.value) {
    event.stopPropagation();
    close();
  } else if (event.key === 'Backspace' && query.value === '' && props.multiple && chosen.value.length) {
    remove(chosen.value[chosen.value.length - 1]!);
  } else if (event.key === 'Tab') {
    close();
  }
}

function outside(event: MouseEvent): void {
  if (open.value && root.value && !root.value.contains(event.target as Node)) close();
}
document.addEventListener('mousedown', outside);
onBeforeUnmount(() => document.removeEventListener('mousedown', outside));

const tones = {
  neutral: 'border-default bg-elevated text-secondary',
  success: 'border-success/30 bg-success/10 text-success',
  warning: 'border-warning/30 bg-warning/10 text-warning',
  danger: 'border-danger/30 bg-danger/10 text-danger',
  info: 'border-info/30 bg-info/10 text-info',
} as const;
</script>

<template>
  <div ref="root" class="relative" data-test="select">
    <div
      :id="id"
      role="combobox"
      :aria-expanded="open"
      :aria-controls="`${uid}-list`"
      :aria-label="ariaLabel"
      :aria-disabled="disabled || undefined"
      :aria-invalid="invalid || undefined"
      :tabindex="open || disabled ? -1 : 0"
      class="flex min-h-[2.875rem] w-full cursor-pointer flex-wrap items-center gap-1.5 rounded-md border bg-surface px-3 py-2 text-left"
      :class="[invalid ? 'border-danger' : open ? 'border-action' : 'border-default', disabled ? 'cursor-not-allowed opacity-60' : '']"
      @click="show"
      @keydown="onKey"
    >
      <template v-if="multiple">
        <span v-for="value in chosen" :key="value" class="inline-flex max-w-full items-center gap-1 rounded-full border border-action bg-action/10 py-0.5 pr-1 pl-2.5 text-sm" data-test="select-tag">
          <span class="truncate">{{ optionOf(value)?.label ?? value }}</span>
          <button v-if="!disabled" type="button" class="grid size-5 place-items-center rounded-full hover:bg-action/20" :aria-label="`Tirar ${optionOf(value)?.label ?? value}`" @click.stop="remove(value)">×</button>
        </span>
      </template>
      <span v-else-if="chosen.length && !open" class="min-w-0 flex-1">
        <span class="block truncate">{{ optionOf(chosen[0]!)?.label ?? chosen[0] }}</span>
        <span v-if="optionOf(chosen[0]!)?.hint" class="block truncate text-xs text-muted">{{ optionOf(chosen[0]!)?.hint }}</span>
      </span>
      <input
        v-if="open"
        ref="input"
        v-model="query"
        class="min-w-[8rem] flex-1 border-0 bg-transparent p-0"
        style="outline: none"
        :placeholder="chosen.length && multiple ? 'Buscar…' : (optionOf(chosen[0]!)?.label ?? 'Buscar…')"
        autocomplete="off"
        :aria-activedescendant="visible[active] ? `${uid}-${active}` : undefined"
        aria-autocomplete="list"
        data-test="select-search"
        @keydown.stop="onKey"
      />
      <span v-else-if="!chosen.length" class="flex-1 text-muted">{{ placeholder }}</span>
      <svg v-if="loading" class="ml-auto size-4 shrink-0 animate-spin text-muted" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
      </svg>
      <svg v-else viewBox="0 0 20 20" class="ml-auto size-4 shrink-0 text-muted" fill="currentColor" aria-hidden="true"><path d="M5.5 7.5 10 12l4.5-4.5" stroke="currentColor" stroke-width="1.6" fill="none" stroke-linecap="round" /></svg>
    </div>

    <ul
      v-if="open"
      :id="`${uid}-list`"
      role="listbox"
      :aria-multiselectable="multiple || undefined"
      class="absolute z-30 mt-1 max-h-72 w-full overflow-y-auto rounded-md border border-default bg-surface py-1 text-sm shadow-lg"
      data-test="select-list"
    >
      <li v-if="!multiple && clearable && chosen.length">
        <button type="button" class="w-full px-3 py-1.5 text-left text-muted hover:bg-elevated" @mousedown.prevent="model = ''; close()">Nenhum</button>
      </li>
      <li
        v-for="(option, index) in visible"
        :id="`${uid}-${index}`"
        :key="option.value"
        role="option"
        :aria-selected="isChosen(option.value)"
        :aria-disabled="option.disabled || undefined"
        :data-index="index"
        class="flex cursor-pointer items-start gap-2 px-3 py-2"
        :class="[index === active ? 'bg-elevated' : '', isChosen(option.value) ? 'font-semibold text-action' : '', option.disabled ? 'cursor-not-allowed opacity-50' : '']"
        :data-test="`select-option-${option.value}`"
        @mouseenter="active = index"
        @mousedown.prevent="choose(option)"
      >
        <span v-if="multiple" class="mt-0.5 grid size-4 shrink-0 place-items-center rounded border text-[0.65rem]" :class="isChosen(option.value) ? 'border-action bg-action text-on-action' : 'border-default'">{{ isChosen(option.value) ? '✓' : '' }}</span>
        <span class="min-w-0 flex-1">
          <span class="block">{{ option.label }}</span>
          <span v-if="option.hint" class="block text-xs font-normal text-muted">{{ option.hint }}</span>
        </span>
        <span v-if="option.tag" class="shrink-0 rounded-full border px-2 py-0.5 text-xs font-semibold" :class="tones[option.tone ?? 'neutral']">{{ option.tag }}</span>
      </li>
      <li v-if="!visible.length && !loading" class="px-3 py-2 text-muted">{{ emptyText }}</li>
      <li v-if="footer" class="border-t border-default px-3 py-1.5 text-xs text-muted" data-test="select-footer">{{ footer }}</li>
    </ul>
  </div>
</template>
