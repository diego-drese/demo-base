<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiCard, UiSpinner } from '@demo-base/ui';

/** Tela provisória do esqueleto (bloco 1): prova que o app fala com a API pelo proxy. O login substitui no bloco 4. */
const system = ref<{ name: string; timezone: string } | null>(null);
const error = ref<string | null>(null);
const dev = import.meta.env.DEV;

onMounted(async () => {
  try {
    system.value = await api<{ name: string; timezone: string }>('GET', '/system');
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Erro inesperado.';
  }
});
</script>

<template>
  <main class="mx-auto max-w-xl p-6">
    <UiCard title="Demo Base" description="Casca do demo-base">
      <UiSpinner v-if="!system && !error" />
      <p v-else-if="error" class="text-danger" data-test="error">{{ error }}</p>
      <p v-else data-test="system">API conectada: <strong>{{ system?.name }}</strong> ({{ system?.timezone }})</p>
      <RouterLink v-if="dev" to="/dev/componentes" class="mt-3 inline-block font-semibold text-action">Catálogo de componentes →</RouterLink>
    </UiCard>
  </main>
</template>
