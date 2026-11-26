<script setup lang="ts">
import { computed } from 'vue';
import type { TableCell, TableColumn, TableRow, Tone } from '../types';
import { formatDate, formatDateTime } from '../utils/dates';
import { formatCents } from '../utils/money';
import UiBadge from './UiBadge.vue';
import UiSortHeader from './UiSortHeader.vue';

/**
 * Tabela padrão (base: DataTable + CellValue do rodaro). Cada coluna diz como o valor aparece (`kind`): dinheiro em
 * centavos, data, sim/não, badge colorido... Linhas clicáveis (`openable` → emite `open`), seleção para ações em lote
 * (`v-model:selected`) e colunas ordenáveis (`sortable` → emite `sort`; quem ordena é a tela ou a API).
 */
const props = withDefaults(
  defineProps<{
    columns: TableColumn[];
    rows: TableRow[];
    selectable?: boolean;
    openable?: boolean;
    sortKey?: string;
    sortDir?: 'asc' | 'desc';
    empty?: string;
  }>(),
  { selectable: false, openable: false, sortKey: undefined, sortDir: 'asc', empty: 'Nada para mostrar.' },
);
const selected = defineModel<(string | number)[]>('selected', { default: () => [] });
const emit = defineEmits<{ open: [id: string | number]; sort: [key: string] }>();

const allChecked = computed(() => props.rows.length > 0 && props.rows.every((row) => row.id !== undefined && selected.value.includes(row.id)));

function toggle(id: string | number): void {
  selected.value = selected.value.includes(id) ? selected.value.filter((one) => one !== id) : [...selected.value, id];
}

function toggleAll(): void {
  selected.value = allChecked.value ? [] : props.rows.map((row) => row.id).filter((id): id is string | number => id !== undefined);
}

function cellOf(value: TableCell | undefined): { text: string | number | boolean | null; sub?: string | null; tone?: Tone; to?: string | null } {
  if (value !== null && typeof value === 'object') return value;

  return { text: value ?? null };
}

function show(column: TableColumn, value: TableCell | undefined): string {
  const text = cellOf(value).text;
  if (text === null || text === '') return '—';
  switch (column.kind) {
    case 'money':
      return formatCents(Number(text));
    case 'date':
      return formatDate(String(text));
    case 'datetime':
      return formatDateTime(String(text));
    case 'boolean':
      return text === true || text === 1 || text === '1' ? 'Sim' : 'Não';
    default:
      return String(text);
  }
}

const alignOf = (column: TableColumn) => ({ 'text-right': column.align === 'right' || column.kind === 'money', 'text-center': column.align === 'center' });
</script>

<template>
  <div class="overflow-x-auto" data-test="data-table">
    <table class="w-full text-sm">
      <thead class="border-b border-default bg-elevated text-left text-xs text-muted uppercase">
        <tr>
          <th v-if="selectable" class="w-8 px-3 py-2"><input type="checkbox" aria-label="Marcar todas" :checked="allChecked" @change="toggleAll" /></th>
          <th v-for="column in columns" :key="column.key" class="px-3 py-2 whitespace-nowrap" :class="alignOf(column)">
            <UiSortHeader v-if="column.sortable" :label="column.label" :active="sortKey === column.key" :dir="sortDir" @sort="emit('sort', column.key)" />
            <template v-else>{{ column.label }}</template>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(row, index) in rows"
          :key="row.id ?? index"
          class="border-b border-default last:border-0"
          :class="{ 'cursor-pointer hover:bg-elevated': openable }"
          :data-test="`row-${row.id ?? index}`"
          @click="openable && row.id !== undefined ? emit('open', row.id) : undefined"
        >
          <td v-if="selectable" class="px-3 py-2" @click.stop>
            <input v-if="row.id !== undefined" type="checkbox" :aria-label="`Marcar ${row.id}`" :checked="selected.includes(row.id)" @change="toggle(row.id)" />
          </td>
          <td v-for="column in columns" :key="column.key" class="px-3 py-2 align-top" :class="alignOf(column)">
            <UiBadge v-if="column.kind === 'badge' && cellOf(row[column.key]).text" :tone="cellOf(row[column.key]).tone ?? 'neutral'">{{ show(column, row[column.key]) }}</UiBadge>
            <RouterLink v-else-if="cellOf(row[column.key]).to" :to="cellOf(row[column.key]).to!" class="font-semibold text-action hover:underline" @click.stop>{{ show(column, row[column.key]) }}</RouterLink>
            <span
              v-else
              :class="{ 'font-semibold': column.kind === 'strong', 'text-muted': column.kind === 'muted', 'whitespace-nowrap tabular-nums': column.kind === 'money' || column.kind === 'date' || column.kind === 'datetime', 'whitespace-pre-line': column.kind === 'multiline' }"
            >{{ show(column, row[column.key]) }}</span>
            <span v-if="cellOf(row[column.key]).sub" class="block text-xs text-muted">{{ cellOf(row[column.key]).sub }}</span>
          </td>
        </tr>
        <tr v-if="!rows.length">
          <td :colspan="columns.length + (selectable ? 1 : 0)" class="px-3 py-8 text-center text-muted">{{ empty }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
