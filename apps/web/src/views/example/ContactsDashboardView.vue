<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiCard, UiChart, UiHeatmap, UiPageHeader, UiSpinner, UiStatCard, formatCents } from '@demo-base/ui';

/**
 * Painel de contatos (EXEMPLO, ADR-026): números que levam à lista filtrada (UiStatCard) e gráficos (UiChart) com os
 * dados de GET /example/contacts/summary. Copie para fazer o painel do seu projeto.
 */
interface Series {
  labels: string[];
  data: number[];
}
interface Summary {
  total: number;
  people: number;
  companies: number;
  new_this_month: number;
  credit_limit_cents: number;
  by_month: Series;
  by_day: { from: string; to: string; weeks: number; days: { date: string; count: number }[] };
  by_state: Series;
  by_tag: Series;
}

const summary = ref<Summary | null>(null);
const error = ref<string | null>(null);

/** Os três números ao lado do calendário de atividade: o total, o dia mais cheio e em quantos dias houve cadastro. */
const activity = computed(() => {
  const days = summary.value?.by_day.days ?? [];
  if (!days.length) return null;
  const best = days.reduce((top, day) => (day.count > top.count ? day : top));
  const [, month, day] = best.date.split('-');

  return { total: days.reduce((sum, one) => sum + one.count, 0), active: days.length, best: `${day}/${month}`, bestCount: best.count };
});

const WEEKDAYS = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
/** Os cadastros do calendário somados por dia da semana (a data vem como AAAA-MM-DD, já no fuso de quem vê). */
const weekdays = computed(() => {
  const totals = [0, 0, 0, 0, 0, 0, 0];
  for (const day of summary.value?.by_day.days ?? []) {
    const [year, month, date] = day.date.split('-').map(Number);
    totals[new Date(Date.UTC(year ?? 1970, (month ?? 1) - 1, date ?? 1)).getUTCDay()]! += day.count;
  }

  return totals;
});

/** O que a pessoa lê antes de olhar a curva: o total do período e o mês mais forte. */
const period = computed(() => {
  const months = summary.value?.by_month;
  if (!months?.data.length) return null;
  const peak = months.data.indexOf(Math.max(...months.data));

  return { total: months.data.reduce((sum, value) => sum + value, 0), count: months.data.length, peak: months.labels[peak], peakValue: months.data[peak] };
});

onMounted(async () => {
  try {
    summary.value = (await api<{ data: Summary }>('GET', '/example/contacts/summary')).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
});
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Painel de contatos" description="Exemplo de painel: cada número abre a lista já filtrada." />
    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!summary" />
    <template v-else>
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-test="contacts-stats">
        <UiStatCard :count="summary.total" label="Contatos" to="/cadastros/contatos" />
        <UiStatCard :count="summary.people" label="Pessoas" to="/cadastros/contatos?situacao=pessoas" />
        <UiStatCard :count="summary.companies" label="Empresas" to="/cadastros/contatos?situacao=empresas" />
        <UiStatCard :count="summary.credit_limit_cents" label="Limite somado" tone="success" :display="formatCents(summary.credit_limit_cents)" />
      </div>
      <!--
        Uma grade só, de 12 colunas, para as linhas se alinharem entre si: os 4 números em cima (3 + 3 + 3 + 3), o
        calendário e os dias da semana em metades (6 + 6), e a curva com a rosca e o ranking (6 + 3 + 3). Em tela
        média a curva ocupa a linha inteira e a rosca e o ranking dividem a seguinte.
      -->
      <div class="grid gap-6 lg:grid-cols-12" data-test="contacts-charts">
        <!-- O calendário de atividade (estilo GitHub): um quadrado por dia, mais forte quanto mais cadastros. -->
        <UiCard class="lg:col-span-6" title="Atividade de cadastros" :description="`Cada quadrado é um dia das últimas ${summary.by_day.weeks} semanas.`" data-test="contacts-activity">
          <div class="grid items-center gap-x-8 gap-y-5 2xl:grid-cols-[minmax(0,1fr)_auto]">
            <UiHeatmap :days="summary.by_day.days" :weeks="summary.by_day.weeks" :end="summary.by_day.to" :unit="['cadastro', 'cadastros']" />
            <dl v-if="activity" class="grid grid-cols-3 gap-4 border-t border-default pt-5 2xl:grid-cols-1 2xl:gap-5 2xl:border-t-0 2xl:border-l 2xl:pt-0 2xl:pl-8">
              <div>
                <dd class="text-2xl leading-none font-extrabold tracking-tight tabular-nums">{{ activity.total.toLocaleString('pt-BR') }}</dd>
                <dt class="mt-1.5 text-xs text-secondary">cadastros no período</dt>
              </div>
              <div>
                <dd class="text-2xl leading-none font-extrabold tracking-tight tabular-nums">{{ activity.active }}</dd>
                <dt class="mt-1.5 text-xs text-secondary">dias com cadastro</dt>
              </div>
              <div>
                <dd class="text-2xl leading-none font-extrabold tracking-tight text-brand tabular-nums">{{ activity.best }}</dd>
                <dt class="mt-1.5 text-xs text-secondary">dia mais cheio, com {{ activity.bestCount }}</dt>
              </div>
            </dl>
          </div>
        </UiCard>
        <UiCard class="lg:col-span-6" title="Por dia da semana" description="Em que dia a equipe mais cadastra, nas mesmas 26 semanas." data-test="contacts-weekdays">
          <UiChart type="bar" :height="224" :labels="WEEKDAYS" :series="[{ label: 'Cadastros', data: weekdays }]" />
        </UiCard>

        <UiCard class="lg:col-span-12 xl:col-span-6" title="Cadastrados por mês" :description="`${summary.new_this_month} neste mês.`" data-test="contacts-months">
          <div v-if="period" class="mb-5 flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
            <p class="flex items-end gap-3">
              <span class="text-5xl leading-none font-extrabold tracking-tight tabular-nums">{{ period.total.toLocaleString('pt-BR') }}</span>
              <span class="pb-1 text-sm text-secondary">cadastrados em {{ period.count }} meses</span>
            </p>
            <p class="rounded-full border border-brand/30 bg-brand/10 px-3 py-1 text-xs font-semibold text-brand">Mês mais forte: {{ period.peak }}, com {{ period.peakValue }}</p>
          </div>
          <UiChart type="line" :height="232" :labels="summary.by_month.labels" :series="[{ label: 'Cadastrados', data: summary.by_month.data }]" />
        </UiCard>
        <UiCard class="lg:col-span-6 xl:col-span-3" title="Por etiqueta" description="Um contato pode ter mais de uma." data-test="contacts-tags">
          <UiChart type="doughnut" :height="300" :labels="summary.by_tag.labels" :series="[{ label: 'Contatos', data: summary.by_tag.data }]" center="marcações" />
        </UiCard>
        <UiCard class="lg:col-span-6 xl:col-span-3" title="Por estado" description="Os 8 com mais contatos." data-test="contacts-states">
          <UiChart type="bar" horizontal :height="300" :labels="summary.by_state.labels" :series="[{ label: 'Contatos', data: summary.by_state.data }]" />
        </UiCard>
      </div>
    </template>
  </div>
</template>
