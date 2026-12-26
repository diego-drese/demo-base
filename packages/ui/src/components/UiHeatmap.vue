<script setup lang="ts">
import { computed, ref } from 'vue';

/**
 * Calendário de atividade, no estilo do gráfico de contribuições do GitHub: uma coluna por semana (de domingo a
 * sábado), um quadrado por dia, mais forte quanto mais aconteceu naquele dia. As cores saem do tema (`--brand-primary`
 * sobre `--bg-elevated`). Passe só os dias em que houve algo; os outros entram vazios.
 *
 *   <UiHeatmap :days="[{ date: '2026-12-01', count: 3 }]" :weeks="26" :unit="['cadastro', 'cadastros']" />
 */
const props = withDefaults(
  defineProps<{
    days: { date: string; count: number }[];
    /** Quantas semanas mostrar, contando a atual. */
    weeks?: number;
    /** O último dia (AAAA-MM-DD). Sem ele, hoje no relógio do aparelho. */
    end?: string;
    /** O nome do que se conta, no singular e no plural: aparece na dica de cada dia. */
    unit?: [string, string];
  }>(),
  { weeks: 26, end: undefined, unit: () => ['registro', 'registros'] },
);

const DAY = 86_400_000;
const MONTHS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
/** As datas são contadas em UTC só para somar dias sem tropeçar no horário de verão; nada aqui é hora de verdade. */
const parse = (date: string) => {
  const [year, month, day] = date.split('-').map(Number);

  return Date.UTC(year ?? 1970, (month ?? 1) - 1, day ?? 1);
};
const iso = (at: number) => new Date(at).toISOString().slice(0, 10);

const last = computed(() => {
  if (props.end) return parse(props.end);
  const now = new Date();

  return Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
});
/** O domingo da primeira coluna. */
const first = computed(() => last.value - new Date(last.value).getUTCDay() * DAY - (props.weeks - 1) * 7 * DAY);
const counts = computed(() => new Map(props.days.map((day) => [day.date, day.count])));
const max = computed(() => Math.max(1, ...props.days.filter((day) => parse(day.date) >= first.value && parse(day.date) <= last.value).map((day) => day.count)));

interface Cell {
  date: string;
  count: number;
  /** 0 (nada) a 4 (o dia mais cheio). */
  level: number;
  future: boolean;
  label: string;
}

const columns = computed(() =>
  Array.from({ length: props.weeks }, (_, week) => {
    const start = first.value + week * 7 * DAY;
    const month = new Date(start).getUTCMonth();
    const cells: Cell[] = Array.from({ length: 7 }, (_, weekday) => {
      const at = start + weekday * DAY;
      const date = iso(at);
      const count = counts.value.get(date) ?? 0;
      const day = new Date(at);

      return {
        date,
        count,
        level: count === 0 ? 0 : Math.max(1, Math.ceil((count / max.value) * 4)),
        future: at > last.value,
        label: `${count === 0 ? 'Nenhum' : count.toLocaleString('pt-BR')} ${count === 1 ? props.unit[0] : props.unit[1]} em ${day.getUTCDate()} de ${MONTHS[day.getUTCMonth()]}.`,
      };
    });

    // O nome do mês aparece na primeira coluna de cada mês (e na primeira de todas, se couber antes da seguinte).
    return { cells, month: week === 0 || month !== new Date(start - 7 * DAY).getUTCMonth() ? MONTHS[month]! : '' };
  }),
);

/** Um nome de mês logo depois do outro se atropelam: o da primeira coluna some quando o mês vira na coluna seguinte. */
const months = computed(() => columns.value.map((column, index) => (index === 0 && columns.value[1]?.month ? '' : column.month)));

const total = computed(() => columns.value.reduce((sum, column) => sum + column.cells.reduce((inner, cell) => inner + (cell.future ? 0 : cell.count), 0), 0));
const summary = computed(() => `${total.value.toLocaleString('pt-BR')} ${total.value === 1 ? props.unit[0] : props.unit[1]} nas últimas ${props.weeks} semanas.`);

const FILL = ['var(--bg-elevated)', ...[26, 48, 72, 100].map((share) => `color-mix(in srgb, var(--brand-primary) ${share}%, var(--bg-elevated))`)];

/** A dica do dia sob o ponteiro, desenhada por nós (a do navegador demora e não acompanha o tema). */
const tip = ref<{ text: string; left: number; top: number } | null>(null);
const box = ref<HTMLElement | null>(null);
function show(event: MouseEvent | FocusEvent, cell: Cell): void {
  const target = (event.currentTarget as HTMLElement).getBoundingClientRect();
  const frame = box.value?.getBoundingClientRect();
  if (!frame) return;
  tip.value = { text: cell.label, left: target.left - frame.left + target.width / 2, top: target.top - frame.top };
}
</script>

<template>
  <div ref="box" class="relative" data-test="heatmap" role="img" :aria-label="summary">
    <div class="flex gap-2" :style="{ maxWidth: `${weeks * 30 + 34}px` }">
      <div class="grid shrink-0 grid-rows-7 gap-[3px] pt-5 text-[0.65rem] leading-none font-semibold text-muted" aria-hidden="true">
        <span v-for="(name, index) in ['', 'seg', '', 'qua', '', 'sex', '']" :key="index" class="flex items-center">{{ name }}</span>
      </div>
      <div class="min-w-0 flex-1">
        <div class="grid h-5 gap-[3px] text-[0.65rem] leading-none font-semibold text-muted" :style="{ gridTemplateColumns: `repeat(${weeks}, minmax(0, 1fr))` }" aria-hidden="true">
          <span v-for="(month, index) in months" :key="index" class="whitespace-nowrap">{{ month }}</span>
        </div>
        <div class="grid grid-flow-col grid-rows-7 gap-[3px]" :style="{ gridTemplateColumns: `repeat(${weeks}, minmax(0, 1fr))` }">
          <template v-for="(column, week) in columns" :key="week">
            <span
              v-for="cell in column.cells"
              :key="cell.date"
              class="heat aspect-square rounded-[3px] outline-offset-1 hover:outline hover:outline-2 hover:outline-[var(--text-primary)]"
              :class="cell.future ? 'invisible' : ''"
              :style="{ background: FILL[cell.level], animationDelay: `${week * 22}ms` }"
              :data-level="cell.level"
              :data-date="cell.date"
              @mouseenter="show($event, cell)"
              @mouseleave="tip = null"
            />
          </template>
        </div>
      </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 text-xs text-muted" :style="{ maxWidth: `${weeks * 30 + 34}px` }">
      <p data-test="heatmap-summary"><slot :total="total">{{ summary }}</slot></p>
      <p class="flex items-center gap-1.5" aria-hidden="true">
        Menos
        <span v-for="(fill, level) in FILL" :key="level" class="size-3 rounded-[3px]" :style="{ background: fill }" />
        Mais
      </p>
    </div>

    <p
      v-if="tip"
      class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-md border border-default bg-elevated px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap text-primary shadow-lg"
      :style="{ left: `${tip.left}px`, top: `${tip.top - 8}px` }"
      data-test="heatmap-tip"
    >
      {{ tip.text }}
    </p>
  </div>
</template>

<style scoped>
/* Os quadrados entram coluna por coluna, da esquerda para a direita. Parado para quem pede menos movimento. */
@media (prefers-reduced-motion: no-preference) {
  .heat {
    animation: heat-in 420ms cubic-bezier(0.2, 0.7, 0.2, 1) backwards;
  }
}
@keyframes heat-in {
  from {
    opacity: 0;
    transform: scale(0.4);
  }
}
</style>
