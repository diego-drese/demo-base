<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import {
  ArcElement,
  BarElement,
  CategoryScale,
  Chart as ChartJS,
  type ChartData,
  type ChartOptions,
  Filler,
  Legend,
  LinearScale,
  LineElement,
  PointElement,
  Tooltip,
} from 'chart.js';
import { Bar, Doughnut, Line, Pie } from 'vue-chartjs';
import type { ChartSeries } from '../types';

ChartJS.register(ArcElement, BarElement, CategoryScale, Filler, Legend, LinearScale, LineElement, PointElement, Tooltip);

/**
 * Gráfico padrão (ADR-012: Chart.js + vue-chartjs): barras, linhas, pizza ou rosca. As cores vêm do tema
 * (`--action-primary`, `--brand-accent`, status...), então acompanham o `tokens.css` do projeto.
 * Valores em centavos: passe `money` para o eixo e a dica mostrarem "R$".
 *
 *   <UiChart type="bar" :labels="['Jan', 'Fev']" :series="[{ label: 'Vendas', data: [10, 20] }]" />
 */
const props = withDefaults(
  defineProps<{
    type: 'bar' | 'line' | 'pie' | 'doughnut';
    labels: string[];
    series: ChartSeries[];
    money?: boolean;
    height?: number;
    /** Barras deitadas (bom para nomes longos). */
    horizontal?: boolean;
    stacked?: boolean;
  }>(),
  { money: false, height: 280, horizontal: false, stacked: false },
);

const palette = ref<string[]>(['#1f5fae', '#0e7490', '#047857', '#b45309', '#dc2626', '#4b5563']);
const textColor = ref('#4b5563');
const gridColor = ref('#dde3ea');

onMounted(() => {
  const css = getComputedStyle(document.documentElement);
  const read = (name: string) => css.getPropertyValue(name).trim();
  const fromTheme = ['--action-primary', '--brand-accent', '--status-success', '--status-warning', '--status-danger', '--brand-secondary', '--status-info'].map(read).filter(Boolean);
  if (fromTheme.length) palette.value = fromTheme;
  textColor.value = read('--text-secondary') || textColor.value;
  gridColor.value = read('--border-default') || gridColor.value;
});

const round = props.type === 'pie' || props.type === 'doughnut';
const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const format = (value: number) => (props.money ? brl.format(value / 100) : value.toLocaleString('pt-BR'));

const data = computed(() => ({
  labels: props.labels,
  datasets: props.series.map((serie, index) => {
    const color = palette.value[index % palette.value.length]!;

    return {
      label: serie.label,
      data: serie.data,
      backgroundColor: round ? props.labels.map((_, i) => palette.value[i % palette.value.length]!) : props.type === 'line' ? `${color}22` : color,
      borderColor: round ? '#ffffff' : color,
      borderWidth: round ? 2 : props.type === 'line' ? 2 : 0,
      borderRadius: props.type === 'bar' ? 4 : 0,
      fill: props.type === 'line' && props.series.length === 1,
      tension: 0.3,
      pointRadius: 3,
    };
  }),
}));

const options = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  indexAxis: props.horizontal ? 'y' : 'x',
  plugins: {
    legend: { display: round || props.series.length > 1, position: 'bottom', labels: { color: textColor.value, boxWidth: 12 } },
    tooltip: { callbacks: { label: (context: { dataset: { label?: string }; parsed: number | { x: number; y: number } }) => {
      const raw = typeof context.parsed === 'number' ? context.parsed : props.horizontal ? context.parsed.x : context.parsed.y;

      return `${context.dataset.label ?? ''}: ${format(raw)}`;
    } } },
  },
  scales: round
    ? {}
    : {
        x: { stacked: props.stacked, grid: { display: props.horizontal, color: gridColor.value }, ticks: { color: textColor.value, ...(props.horizontal ? { callback: (value: string | number) => format(Number(value)) } : {}) } },
        y: { stacked: props.stacked, beginAtZero: true, grid: { display: !props.horizontal, color: gridColor.value }, ticks: { color: textColor.value, ...(props.horizontal ? {} : { callback: (value: string | number) => format(Number(value)) }) } },
      },
}));

const component = computed(() => ({ bar: Bar, line: Line, pie: Pie, doughnut: Doughnut })[props.type]);
</script>

<template>
  <div :style="{ height: `${height}px` }" class="relative" data-test="chart">
    <component :is="component" :data="data as ChartData<never>" :options="options as ChartOptions<never>" />
  </div>
</template>
