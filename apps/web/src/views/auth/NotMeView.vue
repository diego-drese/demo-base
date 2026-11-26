<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiButton, UiSpinner, formatDateTime } from '@demo-base/ui';
import AuthLayout from '@/layouts/AuthLayout.vue';

/** "Não fui eu" (/nao-fui-eu/:token), pelo e-mail de aparelho novo, sem login: mostra o acesso e encerra. */
const route = useRoute();
const token = String(route.params.token);
const access = ref<{ device: string; ip: string | null; created_at: string; active: boolean } | null>(null);
const error = ref<string | null>(null);
const done = ref(false);
const sending = ref(false);

onMounted(async () => {
  try {
    access.value = (await api<{ data: NonNullable<typeof access.value> }>('GET', `/auth/not-me/${token}`)).data;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Não foi possível abrir o link.';
  }
});

async function report(): Promise<void> {
  sending.value = true;
  try {
    await api('POST', `/auth/not-me/${token}`);
    done.value = true;
  } catch (failure) {
    error.value = failure instanceof ApiError ? failure.message : 'Não foi possível encerrar.';
  } finally {
    sending.value = false;
  }
}
</script>

<template>
  <AuthLayout title="Não fui eu">
    <UiAlert v-if="error" tone="danger" data-test="not-me-error">{{ error }}</UiAlert>
    <UiSpinner v-else-if="!access" />
    <div v-else-if="done" class="space-y-4" data-test="not-me-done">
      <UiAlert tone="success">Pronto: esse acesso foi encerrado e os administradores foram avisados.</UiAlert>
      <p class="text-sm">Agora troque a sua senha: na tela de entrar, use "Esqueci a senha".</p>
      <RouterLink to="/entrar" class="inline-block font-semibold text-action hover:underline">Ir para a tela de entrar</RouterLink>
    </div>
    <div v-else class="space-y-4">
      <p class="rounded-md bg-elevated p-3 text-sm">
        <strong>{{ access.device }}</strong><br />{{ formatDateTime(access.created_at) }}<template v-if="access.ip"><br />IP {{ access.ip }}</template>
      </p>
      <p class="text-sm">Se você não reconhece este acesso, encerre agora. Quem estiver usando sai na hora.</p>
      <UiButton variant="danger" block :loading="sending" data-test="not-me-confirm" @click="report">Encerrar este acesso</UiButton>
    </div>
  </AuthLayout>
</template>
