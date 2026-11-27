<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import { formatDate, UiAlert, UiButton, UiConfirmButton, UiRichContent, UiSpinner } from '@demo-base/ui';
import AuthLayout from '../AuthLayout.vue';
import { useSessionStore } from '../session';

/**
 * Termo obrigatório novo (ADR-030): depois do login (ou no meio do uso, quando publicam), a pessoa lê e aceita cada
 * documento pendente, um de cada vez. "Não aceito" faz sair: sem aceitar, não dá para usar o sistema. No próximo login
 * a tela aparece de novo. A prova (quem, quando, IP, aparelho) fica na API.
 */
interface Pending {
  version_id: number;
  slug: string;
  name: string;
  number: number;
  summary: string | null;
  published_at: string;
  body: string;
}

const session = useSessionStore();
const route = useRoute();
const router = useRouter();
const pending = ref<Pending[]>([]);
const loading = ref(true);
const error = ref<string | null>(null);
const total = ref(0);
const current = computed(() => pending.value[0] ?? null);
const step = computed(() => total.value - pending.value.length + 1);

async function load(): Promise<void> {
  loading.value = true;
  pending.value = (await api<{ data: Pending[] }>('GET', '/me/terms')).data;
  total.value = Math.max(total.value, pending.value.length);
  loading.value = false;
  if (pending.value.length === 0) await done();
}

async function done(): Promise<void> {
  await session.refresh();
  await router.replace(session.landing(route.query.voltar));
}

async function accept(): Promise<void> {
  if (current.value === null) return;
  error.value = null;
  try {
    await api('POST', `/me/terms/${current.value.version_id}/accept`);
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Não foi possível registrar o aceite. Tente de novo.';
    await load();

    return;
  }
  pending.value = pending.value.slice(1);
  if (pending.value.length === 0) await done();
}

async function decline(): Promise<void> {
  await session.logout();
  await router.replace('/entrar');
}

onMounted(load);
</script>

<template>
  <AuthLayout
    wide
    :title="current ? current.name : 'Termos'"
    :description="current ? `Versão ${current.number}, de ${formatDate(current.published_at)}. Para continuar usando o sistema, leia e aceite.` : undefined"
  >
    <div v-if="loading" class="flex justify-center py-10"><UiSpinner /></div>
    <div v-else-if="current" class="space-y-4" data-test="terms-accept">
      <p v-if="total > 1" class="text-xs font-semibold uppercase tracking-wide text-secondary">Documento {{ step }} de {{ total }}</p>
      <UiAlert v-if="current.summary" tone="info"><strong>O que mudou:</strong> {{ current.summary }}</UiAlert>
      <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
      <div class="max-h-[55vh] overflow-y-auto rounded-md border border-default bg-elevated px-4 py-3">
        <UiRichContent :html="current.body" />
      </div>
      <p class="text-xs text-secondary">
        Também em <a :href="`/termos/${current.slug}`" target="_blank" rel="noopener" class="font-semibold text-action hover:underline">/termos/{{ current.slug }}</a>, com as versões anteriores.
      </p>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <UiConfirmButton :action="decline" question="Sem aceitar, você sai do sistema." confirm-label="Sair">Não aceito</UiConfirmButton>
        <UiButton :action="accept" data-test="terms-accept-submit">Li e aceito</UiButton>
      </div>
    </div>
  </AuthLayout>
</template>
