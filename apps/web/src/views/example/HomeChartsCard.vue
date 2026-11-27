<script setup lang="ts">
import { onMounted, ref } from 'vue';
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
        <UiStatCard :count="summary.companies" label="Empresas" tone="info" to="/cadastros/contatos?situacao=empresas" />
      </div>
      <div class="grid gap-6 lg:grid-cols-2">
        <UiCard title="Contatos cadastrados por mês" :description="`${summary.new_this_month} neste mês.`">
          <UiChart type="line" :labels="summary.by_month.labels" :series="[{ label: 'Cadastrados', data: summary.by_month.data }]" />
        </UiCard>
        <UiCard title="Contatos por etiqueta">
          <UiChart type="doughnut" :labels="summary.by_tag.labels" :series="[{ label: 'Contatos', data: summary.by_tag.data }]" />
        </UiCard>
      </div>
    </template>
  </section>
</template>
