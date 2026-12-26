<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import {
  ArcElement,
  BarElement,
  CategoryScale,
  Chart as ChartJS,
  type ChartData,
  type ChartOptions,
  type Plugin,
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
 * (`--brand-primary`, `--brand-secondary`, `--brand-accent`, status...), então acompanham o `tokens.css` do projeto.
 * Valores em centavos: passe `money` para o eixo e a dica mostrarem "R$".
 * Acabamento (igual em qualquer tema, porque sai dos tokens):
 * - barras em degradê, com o topo arredondado; com uma série só, a maior fica em destaque com o valor em cima e as
 *   outras recuam (`highlight="none"` desliga);
 * - barras deitadas com uma série viram um ranking: trilho atrás de cada barra, ponta arredondada e o valor no fim da
 *   linha, no lugar do eixo;
 * - a primeira linha preenche a área em degradê e marca o último ponto; a segunda série vem em tom neutro, para as duas
 *   não se confundirem;
 * - a rosca usa tons da cor principal (uma família só, em vez de um arco-íris) e, com `center`, mostra o total no meio;
 * - os elementos entram em sequência quando o gráfico aparece na tela, e não antes (parado para quem pede menos
 *   movimento); a dica e a grade seguem o tema.
 *
 *   <UiChart type="bar" :labels="['Jan', 'Fev']" :series="[{ label: 'Vendas', data: [10, 20] }]" />
 *   <UiChart type="doughnut" :labels="['A', 'B']" :series="[{ label: 'Itens', data: [3, 5] }]" center="itens" />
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
    /** Rosca: escreve o total no meio, com este rótulo embaixo (ex.: "contatos"). */
    center?: string;
    /** Barras com uma série: `max` destaca a maior (padrão); `none` pinta todas iguais. */
    highlight?: 'max' | 'none';
  }>(),
  { money: false, height: 280, horizontal: false, stacked: false, center: undefined, highlight: 'max' },
);

const palette = ref<string[]>(['#8a5a00', '#57534a', '#a16207', '#0f7b4f', '#b45309', '#c92a2a']);
const textColor = ref('#57534a');
const mutedColor = ref('#6f6a60');
const strongColor = ref('#1a1916');
const gridColor = ref('#e0dacd');
const surfaceColor = ref('#ffffff');
const elevatedColor = ref('#eeeae0');

/** Lê as cores do tema. Roda ao montar e de novo quando a pessoa troca entre claro e escuro. */
function readTheme(): void {
  const css = getComputedStyle(document.documentElement);
  const read = (name: string) => css.getPropertyValue(name).trim();
  const fromTheme = ['--brand-primary', '--brand-secondary', '--brand-accent', '--status-success', '--status-warning', '--status-danger', '--status-info'].map(read).filter(Boolean);
  if (fromTheme.length) palette.value = fromTheme;
  textColor.value = read('--text-secondary') || textColor.value;
  mutedColor.value = read('--text-muted') || mutedColor.value;
  strongColor.value = read('--text-primary') || strongColor.value;
  gridColor.value = read('--border-default') || gridColor.value;
  surfaceColor.value = read('--bg-surface') || surfaceColor.value;
  elevatedColor.value = read('--bg-elevated') || elevatedColor.value;
}

/** O gráfico só é desenhado quando aparece na tela: quem rola a página vê a entrada, em vez de chegar com ela acabada. */
const frame = ref<HTMLElement | null>(null);
const seen = ref(typeof IntersectionObserver === 'undefined');
let visibility: IntersectionObserver | null = null;

let themeWatcher: MutationObserver | null = null;
const deviceScheme = typeof window !== 'undefined' && typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-color-scheme: dark)') : null;

onMounted(() => {
  readTheme();
  themeWatcher = new MutationObserver(readTheme);
  themeWatcher.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
  deviceScheme?.addEventListener('change', readTheme);
  if (!seen.value && frame.value) {
    visibility = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return;
      seen.value = true;
      visibility?.disconnect();
    }, { threshold: 0.2 });
    visibility.observe(frame.value);
  }
});

onBeforeUnmount(() => {
  themeWatcher?.disconnect();
  visibility?.disconnect();
  deviceScheme?.removeEventListener('change', readTheme);
});

const round = props.type === 'pie' || props.type === 'doughnut';
const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const format = (value: number) => (props.money ? brl.format(value / 100) : value.toLocaleString('pt-BR'));
const FONT = "'Manrope Variable', ui-sans-serif, system-ui, sans-serif";

/** Mistura duas cores #RRGGBB: `amount` 1 devolve a primeira, 0 a segunda. Cor em outro formato volta como veio. */
function mix(color: string, other: string, amount: number): string {
  const parse = (hex: string) => (/^#[0-9a-f]{6}$/i.test(hex) ? [1, 3, 5].map((at) => parseInt(hex.slice(at, at + 2), 16)) : null);
  const a = parse(color);
  const b = parse(other);
  if (!a || !b) return color;

  return `#${a.map((channel, index) => Math.round(channel * amount + b[index]! * (1 - amount)).toString(16).padStart(2, '0')).join('')}`;
}
const alpha = (color: string, opacity: number) => (/^#[0-9a-f]{6}$/i.test(color) ? `${color}${Math.round(opacity * 255).toString(16).padStart(2, '0')}` : color);

/** Rosca e pizza: tons da cor principal, do mais forte ao mais apagado. */
const tones = computed(() => [1, 0.64, 0.4, 0.25, 0.15, 0.09].map((amount) => mix(palette.value[0]!, surfaceColor.value, amount)));

interface Area {
  top: number;
  bottom: number;
  left: number;
  right: number;
}
interface Paint {
  chart: { ctx: CanvasRenderingContext2D; chartArea?: Area };
  dataIndex: number;
}

const isBar = props.type === 'bar';
const single = computed(() => props.series.length === 1 && !props.stacked);
/** Barras deitadas com uma série: o ranking (trilho + valor no fim da linha, sem eixo de valores). */
const ranking = computed(() => isBar && props.horizontal && single.value);
/** A barra em destaque: a maior, quando há uma série só. */
const peak = computed(() => {
  if (!isBar || !single.value || props.highlight === 'none') return -1;
  const values = props.series[0]?.data ?? [];

  return values.length ? values.indexOf(Math.max(...values)) : -1;
});
const calm = typeof window !== 'undefined' && typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const compact = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', notation: 'compact', maximumFractionDigits: 1 });
/** O valor no eixo: curto ("R$ 2 mil"), porque o valor inteiro está na dica e em cima da barra em destaque. */
const short = (value: number) => (props.money ? compact.format(value / 100) : value.toLocaleString('pt-BR'));

/** Degradê ao longo da área do gráfico: de cima para baixo nas barras em pé e nas áreas, da esquerda para a direita nas deitadas. */
function fade({ chart }: Paint, stops: [number, string][], across = false): CanvasGradient | string {
  const area = chart.chartArea;
  if (!area) return stops[0]![1];
  const gradient = across ? chart.ctx.createLinearGradient(area.left, 0, area.right, 0) : chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
  for (const [at, color] of stops) gradient.addColorStop(at, color);

  return gradient;
}

/** A cor de uma barra: a de destaque brilha, as outras recuam para o fundo; com várias séries, todas na cor cheia. */
function barFill(paint: Paint, color: string): CanvasGradient | string {
  const surface = surfaceColor.value;
  if (ranking.value) return fade(paint, [[0, mix(color, surface, 0.38)], [1, color]], true);
  if (peak.value >= 0 && paint.dataIndex !== peak.value) return fade(paint, [[0, mix(color, surface, 0.6)], [1, mix(color, surface, 0.26)]]);

  return fade(paint, [[0, mix(color, '#ffffff', 0.78)], [0.3, color], [1, mix(color, surface, 0.5)]]);
}

const data = computed(() => ({
  labels: props.labels,
  datasets: props.series.map((serie, index) => {
    const color = palette.value[index % palette.value.length]!;
    const line = props.type === 'line';
    const last = serie.data.length - 1;

    return {
      label: serie.label,
      data: serie.data,
      backgroundColor: round
        ? props.labels.map((_, i) => tones.value[i % tones.value.length]!)
        : line
          ? (paint: Paint) => fade(paint, [[0, alpha(color, single.value ? 0.34 : 0.2)], [1, alpha(color, 0)]])
          : (paint: Paint) => barFill(paint, color),
      hoverBackgroundColor: round || line ? undefined : (paint: Paint) => fade(paint, [[0, mix(color, '#ffffff', 0.7)], [1, color]], ranking.value),
      borderColor: round ? surfaceColor.value : color,
      borderWidth: round ? 3 : line ? 2.5 : 0,
      borderRadius: isBar ? (ranking.value ? 999 : 8) : round ? 6 : 0,
      ...(ranking.value ? { borderSkipped: false, barThickness: 14 } : isBar ? { maxBarThickness: 46, categoryPercentage: 0.74, barPercentage: 0.84 } : {}),
      hoverOffset: round ? 6 : 0,
      // Só a primeira linha preenche a área: duas áreas sobrepostas viram uma mancha.
      fill: line && index === 0,
      tension: 0.4,
      // O último ponto da primeira linha fica marcado: é o "onde estamos".
      pointRadius: line && index === 0 ? (point: { dataIndex: number }) => (point.dataIndex === last ? 4.5 : 0) : 0,
      pointHoverRadius: 5,
      pointHitRadius: 18,
      pointBackgroundColor: color,
      pointBorderColor: surfaceColor.value,
      pointBorderWidth: 2,
    };
  }),
}));

const options = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  indexAxis: props.horizontal ? 'y' : 'x',
  interaction: { mode: round ? 'nearest' : 'index', intersect: round },
  ...(props.type === 'doughnut' ? { cutout: '74%' } : {}),
  // Espaço para o valor em cima da barra em destaque e, no ranking, para o valor no fim de cada linha.
  layout: { padding: { top: isBar && !props.horizontal && peak.value >= 0 ? 26 : 4, right: ranking.value ? (props.money ? 92 : 46) : 0 } },
  // Os elementos entram em sequência, um depois do outro. Quem pede menos movimento vê tudo já no lugar.
  animation: calm
    ? false
    : {
        duration: 900,
        easing: 'easeOutQuart',
        delay: (step: { type: string; mode: string; dataIndex: number }) => (step.type === 'data' && step.mode === 'default' && !round && props.type !== 'line' ? step.dataIndex * 80 : 0),
      },
  plugins: {
    legend: {
      display: round || props.series.length > 1,
      position: 'bottom',
      labels: { color: textColor.value, usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16, font: { family: FONT, size: 12, weight: 600 } },
    },
    tooltip: {
      backgroundColor: elevatedColor.value,
      borderColor: gridColor.value,
      borderWidth: 1,
      titleColor: strongColor.value,
      bodyColor: textColor.value,
      titleFont: { family: FONT, size: 12, weight: 700 },
      bodyFont: { family: FONT, size: 12, weight: 600 },
      padding: 10,
      cornerRadius: 8,
      boxPadding: 4,
      usePointStyle: true,
      callbacks: {
        // A cor do marcador da dica é a da série (o preenchimento é um degradê, que a dica não sabe desenhar).
        labelColor: (context: { datasetIndex: number; dataIndex: number }) => {
          const color = round ? tones.value[context.dataIndex % tones.value.length]! : palette.value[context.datasetIndex % palette.value.length]!;

          return { borderColor: color, backgroundColor: color };
        },
        label: (context: { dataset: { label?: string }; parsed: number | { x: number; y: number } }) => {
          const raw = typeof context.parsed === 'number' ? context.parsed : props.horizontal ? context.parsed.x : context.parsed.y;

          return `${context.dataset.label ?? ''}: ${format(raw)}`;
        },
      },
    },
  },
  scales: round
    ? {}
    : {
        x: {
          stacked: props.stacked,
          display: !ranking.value,
          border: { display: false, dash: [3, 5] },
          grid: { display: props.horizontal, color: alpha(gridColor.value, 0.7), drawTicks: false },
          ticks: { color: mutedColor.value, padding: 8, font: { family: FONT, size: 11, weight: 600 }, ...(props.horizontal ? { callback: (value: string | number) => short(Number(value)) } : {}) },
        },
        y: {
          stacked: props.stacked,
          beginAtZero: true,
          border: { display: false, dash: [3, 5] },
          grid: { display: !props.horizontal, color: alpha(gridColor.value, 0.7), drawTicks: false },
          ticks: {
            color: ranking.value ? textColor.value : mutedColor.value,
            padding: ranking.value ? 12 : 10,
            // No ranking cada linha tem o seu nome: nenhum é pulado.
            ...(ranking.value ? { autoSkip: false } : { maxTicksLimit: 6 }),
            font: { family: FONT, size: ranking.value ? 12 : 11, weight: 600 },
            ...(props.horizontal ? {} : { callback: (value: string | number) => short(Number(value)) }),
          },
        },
      },
}));

interface Bar {
  x: number;
  y: number;
  height: number;
}
interface Drawn {
  ctx: CanvasRenderingContext2D;
  chartArea: Area;
  getDatasetMeta(index: number): { data: Bar[] };
}

/** O que o Chart.js não desenha sozinho: o trilho do ranking e os valores escritos junto das barras. */
const finish = {
  id: 'finish',
  beforeDatasetsDraw(chart: Drawn): void {
    if (!ranking.value) return;
    const { ctx, chartArea } = chart;
    ctx.save();
    ctx.fillStyle = alpha(gridColor.value, 0.55);
    for (const bar of chart.getDatasetMeta(0).data) {
      ctx.beginPath();
      if (typeof ctx.roundRect === 'function') ctx.roundRect(chartArea.left, bar.y - bar.height / 2, chartArea.right - chartArea.left, bar.height, bar.height / 2);
      else ctx.rect(chartArea.left, bar.y - bar.height / 2, chartArea.right - chartArea.left, bar.height);
      ctx.fill();
    }
    ctx.restore();
  },
  afterDatasetsDraw(chart: Drawn): void {
    if (!isBar || !single.value) return;
    const values = props.series[0]?.data ?? [];
    const bars = chart.getDatasetMeta(0).data;
    const { ctx, chartArea } = chart;
    ctx.save();
    ctx.textBaseline = 'middle';
    if (ranking.value) {
      ctx.textAlign = 'left';
      bars.forEach((bar, index) => {
        ctx.font = `${index === peak.value ? 800 : 600} 12px ${FONT}`;
        ctx.fillStyle = index === peak.value ? strongColor.value : textColor.value;
        ctx.fillText(format(values[index] ?? 0), chartArea.right + 12, bar.y + 1);
      });
    } else if (!props.horizontal && peak.value >= 0 && bars[peak.value]) {
      const bar = bars[peak.value]!;
      ctx.textAlign = 'center';
      ctx.font = `800 12px ${FONT}`;
      ctx.fillStyle = strongColor.value;
      ctx.fillText(format(values[peak.value] ?? 0), bar.x, bar.y - 13);
    }
    ctx.restore();
  },
};

/** O total da rosca, escrito no meio dela pelo HTML (acompanha a fonte e o tema sem desenhar no canvas). */
const total = computed(() => (props.center && props.type === 'doughnut' ? (props.series[0]?.data ?? []).reduce((sum, value) => sum + value, 0) : null));

const component = computed(() => ({ bar: Bar, line: Line, pie: Pie, doughnut: Doughnut })[props.type]);
</script>

<template>
  <div ref="frame" :style="{ height: `${height}px` }" class="relative" data-test="chart">
    <component :is="component" v-if="seen" :data="data as unknown as ChartData<never>" :options="options as unknown as ChartOptions<never>" :plugins="[finish as unknown as Plugin<never>]" />
    <!-- A legenda fica embaixo e ocupa uns 40 px: o meio da rosca é o meio do que sobra. -->
    <div v-if="total !== null && seen" class="pointer-events-none absolute inset-x-0 top-0 bottom-10 grid place-items-center text-center" data-test="chart-center">
      <p>
        <span class="block text-3xl leading-none font-extrabold tracking-tight tabular-nums">{{ format(total) }}</span>
        <span class="mt-1 block text-xs font-semibold tracking-wide text-muted uppercase">{{ center }}</span>
      </p>
    </div>
  </div>
</template>
