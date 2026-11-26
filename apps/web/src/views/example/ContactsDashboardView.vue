<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiCard, UiChart, UiPageHeader, UiSpinner, UiStatCard, formatCents } from '@demo-base/ui';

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
  by_state: Series;
  by_tag: Series;
}

const summary = ref<Summary | null>(null);
const error = ref<string | null>(null);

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
        <UiStatCard :count="summary.companies" label="Empresas" tone="info" to="/cadastros/contatos?situacao=empresas" />
        <UiStatCard :count="summary.credit_limit_cents" label="Limite somado" tone="success" :display="formatCents(summary.credit_limit_cents)" />
      </div>
      <div class="grid gap-6 lg:grid-cols-2">
        <UiCard title="Cadastrados por mês" :description="`${summary.new_this_month} neste mês.`">
          <UiChart type="line" :labels="summary.by_month.labels" :series="[{ label: 'Cadastrados', data: summary.by_month.data }]" />
        </UiCard>
        <UiCard title="Por estado" description="Os 8 com mais contatos.">
          <UiChart type="bar" :labels="summary.by_state.labels" :series="[{ label: 'Contatos', data: summary.by_state.data }]" />
        </UiCard>
        <UiCard title="Por etiqueta">
          <UiChart type="doughnut" :labels="summary.by_tag.labels" :series="[{ label: 'Contatos', data: summary.by_tag.data }]" />
        </UiCard>
      </div>
    </template>
  </div>
</template>
