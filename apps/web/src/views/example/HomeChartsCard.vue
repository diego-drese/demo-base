<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiCard, UiChart, UiSpinner, UiStatCard } from '@demo-base/ui';

/**
 * Gráficos de contatos no Início (EXEMPLO, ADR-032): só aparece para quem tem a permissão
 * `example.dashboard.view` ("Ver os gráficos de contatos no Início"), e a API confere de novo. Mostra como uma
 * permissão muda o que uma tela mostra. `make remove-example` apaga este arquivo.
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
  by_month: Series;
  by_tag: Series;
}

const summary = ref<Summary | null>(null);
const error = ref<string | null>(null);

/** O total do período do gráfico e o mês mais forte: é o que a pessoa lê antes de olhar a curva. */
const period = computed(() => {
  const months = summary.value?.by_month;
  if (!months?.data.length) return null;
  const peak = months.data.indexOf(Math.max(...months.data));

  return { total: months.data.reduce((sum, value) => sum + value, 0), count: months.data.length, peak: months.labels[peak], peakValue: months.data[peak] };
});

onMounted(async () => {
  try {
    summary.value = (await api<{ data: Summary }>('GET', '/example/home-charts')).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Não foi possível carregar os gráficos.';
  }
});
</script>

<template>
  <section class="mt-6 space-y-6" data-test="home-charts">
    <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!summary" />
    <template v-else>
      <div class="grid gap-4 sm:grid-cols-3">
        <UiStatCard :count="summary.total" label="Contatos" to="/cadastros/contatos" />
        <UiStatCard :count="summary.people" label="Pessoas" to="/cadastros/contatos?situacao=pessoas" />
        <UiStatCard :count="summary.companies" label="Empresas" to="/cadastros/contatos?situacao=empresas" />
      </div>
      <div class="grid gap-6 lg:grid-cols-3">
        <UiCard class="lg:col-span-2" title="Contatos cadastrados por mês" :description="`${summary.new_this_month} neste mês.`">
          <div v-if="period" class="mb-5 flex flex-wrap items-end justify-between gap-x-6 gap-y-2" data-test="home-charts-period">
            <p class="flex items-end gap-3">
              <span class="text-5xl leading-none font-extrabold tracking-tight tabular-nums">{{ period.total.toLocaleString('pt-BR') }}</span>
              <span class="pb-1 text-sm text-secondary">cadastrados em {{ period.count }} meses</span>
            </p>
            <p class="rounded-full border border-brand/30 bg-brand/10 px-3 py-1 text-xs font-semibold text-brand">Mês mais forte: {{ period.peak }}, com {{ period.peakValue }}</p>
          </div>
          <UiChart type="line" :height="260" :labels="summary.by_month.labels" :series="[{ label: 'Cadastrados', data: summary.by_month.data }]" />
        </UiCard>
        <UiCard title="Contatos por etiqueta" description="Um contato pode ter mais de uma.">
          <UiChart type="doughnut" :height="300" :labels="summary.by_tag.labels" :series="[{ label: 'Contatos', data: summary.by_tag.data }]" center="marcações" />
        </UiCard>
      </div>
    </template>
  </section>
</template>
