<script setup lang="ts">
import { ref, watch } from 'vue';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiDrawer, UiSpinner } from '@demo-base/ui';
import HelpText from './HelpText.vue';

/** A ajuda de uma tela (o "?" do cabeçalho, ADR-032): para que serve e como usar, com o link para a central de ajuda. */
const props = defineProps<{ open: boolean; helpKey: string | null }>();
const emit = defineEmits<{ close: [] }>();
const html = ref<string | null>(null);
const error = ref<string | null>(null);

watch(
  () => [props.open, props.helpKey] as const,
  async ([open, key]) => {
    if (!open || !key) return;
    html.value = null;
    error.value = null;
    try {
      html.value = (await api<{ data: { html: string } }>('GET', `/help/screens/${key}`)).data.html;
    } catch (failure) {
      error.value = failure instanceof ApiError ? failure.message : 'Não foi possível abrir a ajuda.';
    }
  },
  { immediate: true },
);
</script>

<template>
  <UiDrawer :open="open" :level="2" title="Ajuda" @close="emit('close')">
    <UiSpinner v-if="!html && !error" />
    <UiAlert v-else-if="error" tone="info">{{ error }}</UiAlert>
    <div v-else-if="html" class="max-w-3xl space-y-6" data-test="help-drawer">
      <HelpText :html="html" @follow="emit('close')" />
      <p class="text-sm">
        <RouterLink to="/ajuda" class="font-semibold text-action hover:underline" @click="emit('close')">Abrir a central de ajuda →</RouterLink>
      </p>
    </div>
  </UiDrawer>
</template>
