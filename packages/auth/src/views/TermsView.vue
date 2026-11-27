<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import { formatDate, UiAlert, UiRichContent, UiSpinner } from '@demo-base/ui';
import AuthLayout from '../AuthLayout.vue';

/**
 * Página pública de um documento (ADR-030), sem login: /termos/{slug} mostra a versão em vigor e
 * /termos/{slug}/versao/{n} uma anterior. Serve para o rodapé, o cadastro e um app.
 */
interface Version {
  number: number;
  summary: string | null;
  published_at: string;
  body?: string;
}
interface Document {
  slug: string;
  name: string;
  description: string | null;
  current: boolean;
  version: Version & { body: string };
  versions: Version[];
}

const route = useRoute();
const doc = ref<Document | null>(null);
const missing = ref(false);

async function load(): Promise<void> {
  doc.value = null;
  missing.value = false;
  const number = typeof route.params.number === 'string' ? `/${route.params.number}` : '';
  try {
    doc.value = (await api<{ data: Document }>('GET', `/terms/${String(route.params.slug)}${number}`)).data;
  } catch (failure) {
    if (failure instanceof ApiError && failure.status === 404) missing.value = true;
    else throw failure;
  }
}

watch(() => route.fullPath, load, { immediate: true });
</script>

<template>
  <AuthLayout v-if="missing" title="Documento não encontrado" description="O endereço pode estar errado, ou o documento ainda não foi publicado." />
  <AuthLayout v-else-if="doc" wide :title="doc.name" :description="`Versão ${doc.version.number}, de ${formatDate(doc.version.published_at)}.`">
    <div class="space-y-4" data-test="terms-page">
      <UiAlert v-if="!doc.current" tone="warning">
        Esta é uma versão antiga.
        <RouterLink :to="`/termos/${doc.slug}`" class="font-semibold text-action hover:underline">Ver a versão em vigor</RouterLink>
      </UiAlert>
      <UiAlert v-if="doc.version.summary" tone="info"><strong>O que mudou:</strong> {{ doc.version.summary }}</UiAlert>
      <UiRichContent :html="doc.version.body" />
      <section v-if="doc.versions.length > 1" class="border-t border-default pt-4">
        <h2 class="text-sm font-bold">Versões</h2>
        <ul class="mt-2 space-y-1 text-sm">
          <li v-for="version in doc.versions" :key="version.number">
            <span v-if="version.number === doc.version.number" class="font-semibold">Versão {{ version.number }}, de {{ formatDate(version.published_at) }} (esta)</span>
            <RouterLink v-else :to="`/termos/${doc.slug}/versao/${version.number}`" class="text-action hover:underline">Versão {{ version.number }}, de {{ formatDate(version.published_at) }}</RouterLink>
            <span v-if="version.summary" class="text-secondary"> · {{ version.summary }}</span>
          </li>
        </ul>
      </section>
    </div>
  </AuthLayout>
  <div v-else class="flex min-h-dvh items-center justify-center"><UiSpinner /></div>
</template>
