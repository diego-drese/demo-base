<script setup lang="ts">
import { computed, useId } from 'vue';
import type { DateRange } from '../types';
import { isoDay } from '../utils/dates';

/**
 * Intervalo de datas "de … até" com atalhos (ADR-012): hoje, ontem, 7 dias, 30 dias, este mês, mês passado.
 * Em lista, vai para a URL como `de=2026-11-01&ate=2026-11-30` (useUrlQuery). O fim é inclusivo: a API filtra até o
 * fim do dia de "até".
 */
withDefaults(defineProps<{ label?: string; shortcuts?: boolean }>(), { label: 'Período', shortcuts: true });
const model = defineModel<DateRange>({ default: () => ({ from: '', to: '' }) });
const id = useId();

function shift(days: number, base = new Date()): Date {
  const date = new Date(base);
  date.setDate(date.getDate() + days);

  return date;
}

const presets = computed(() => {
  const today = new Date();
  const firstOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
  const firstOfLast = new Date(today.getFullYear(), today.getMonth() - 1, 1);
  const lastOfLast = new Date(today.getFullYear(), today.getMonth(), 0);

  return [
    { key: 'hoje', label: 'Hoje', range: { from: isoDay(today), to: isoDay(today) } },
    { key: 'ontem', label: 'Ontem', range: { from: isoDay(shift(-1)), to: isoDay(shift(-1)) } },
    { key: '7d', label: '7 dias', range: { from: isoDay(shift(-6)), to: isoDay(today) } },
    { key: '30d', label: '30 dias', range: { from: isoDay(shift(-29)), to: isoDay(today) } },
    { key: 'mes', label: 'Este mês', range: { from: isoDay(firstOfMonth), to: isoDay(today) } },
    { key: 'mes-passado', label: 'Mês passado', range: { from: isoDay(firstOfLast), to: isoDay(lastOfLast) } },
  ];
});

const activeKey = computed(() => presets.value.find((preset) => preset.range.from === model.value.from && preset.range.to === model.value.to)?.key ?? null);
const invalid = computed(() => model.value.from !== '' && model.value.to !== '' && model.value.from > model.value.to);

function set(part: keyof DateRange, value: string): void {
  model.value = { ...model.value, [part]: value };
}
</script>

<template>
  <fieldset class="min-w-0" data-test="date-range">
    <legend class="mb-1.5 text-sm font-semibold">{{ label }}</legend>
    <div class="flex flex-wrap items-center gap-2">
      <label :for="`${id}-from`" class="sr-only">De</label>
      <input :id="`${id}-from`" type="date" class="ui-control w-auto" :value="model.from" :max="model.to || undefined" data-test="date-from" @input="set('from', ($event.target as HTMLInputElement).value)" />
      <span class="text-sm text-muted">até</span>
      <label :for="`${id}-to`" class="sr-only">Até</label>
      <input :id="`${id}-to`" type="date" class="ui-control w-auto" :value="model.to" :min="model.from || undefined" data-test="date-to" @input="set('to', ($event.target as HTMLInputElement).value)" />
      <button v-if="model.from || model.to" type="button" class="text-sm text-secondary underline" data-test="date-clear" @click="model = { from: '', to: '' }">limpar</button>
    </div>
    <div v-if="shortcuts" class="mt-2 flex flex-wrap gap-1.5">
      <button
        v-for="preset in presets"
        :key="preset.key"
        type="button"
        class="rounded-full border px-2.5 py-0.5 text-xs"
        :class="activeKey === preset.key ? 'border-action bg-action text-on-action' : 'border-default hover:bg-elevated'"
        :data-test="`date-preset-${preset.key}`"
        @click="model = { ...preset.range }"
      >
        {{ preset.label }}
      </button>
    </div>
    <p v-if="invalid" class="mt-1.5 text-sm text-danger">A data inicial é depois da final.</p>
  </fieldset>
</template>
