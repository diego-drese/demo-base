<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiSpinner } from '@demo-base/ui';
import HelpText from '../HelpText.vue';

interface Manual {
  pages: { key: string; title: string }[];
  current: string;
  html: string;
}

/** A central de ajuda (/ajuda, ADR-032): as páginas do manual. A ajuda de cada tela fica no "?" ao lado do título. */
const route = useRoute();
const manual = ref<Manual | null>(null);
const error = ref<string | null>(null);

watch(
  () => route.params.page,
  async (page) => {
    error.value = null;
    try {
      manual.value = (await api<{ data: Manual }>('GET', `/help/manual${typeof page === 'string' && page ? `/${page}` : ''}`)).data;
    } catch (failure) {
      error.value = failure instanceof ApiError ? failure.message : 'Não foi possível abrir a ajuda.';
    }
  },
  { immediate: true },
);
</script>

<template>
  <div class="grid gap-6 lg:grid-cols-[16rem_1fr]" data-test="manual">
    <nav aria-label="Páginas da ajuda" class="lg:sticky lg:top-6 lg:self-start">
      <p class="px-3 pb-1 text-xs font-semibold tracking-wide text-muted uppercase">Central de ajuda</p>
      <RouterLink
        v-for="(page, index) in manual?.pages ?? []"
        :key="page.key"
        :to="index === 0 ? '/ajuda' : `/ajuda/${page.key}`"
        class="block rounded-md px-3 py-1.5 text-sm font-semibold hover:bg-elevated"
        :class="page.key === manual?.current ? 'bg-action/10 text-action' : 'text-secondary'"
        :data-test="`manual-${page.key}`"
        >{{ page.title }}</RouterLink
      >
      <p class="mt-4 px-3 text-xs text-muted">Cada tela também tem a sua ajuda: o botão <strong>?</strong> ao lado do título.</p>
    </nav>
    <article class="max-w-3xl rounded-md border border-default bg-surface p-6">
      <UiAlert v-if="error" tone="info">{{ error }}</UiAlert>
      <UiSpinner v-else-if="!manual" />
      <HelpText v-else :html="manual.html" />
    </article>
  </div>
</template>
