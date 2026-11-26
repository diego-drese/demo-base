<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@demo-base/api-client';
import { UiAlert, UiButton, UiField, UiSpinner, useForm } from '@demo-base/ui';

/**
 * Configurar a verificação em duas etapas: o QR para o aplicativo autenticador (Google Authenticator, Microsoft
 * Authenticator, 1Password...), o código para confirmar e os 8 códigos de recuperação, mostrados uma vez só.
 * Usado no primeiro acesso de quem é obrigado e em "Meu perfil".
 */
const emit = defineEmits<{ done: [] }>();
const setup = ref<{ secret: string; qr_svg: string } | null>(null);
const codes = ref<string[] | null>(null);
const error = ref<string | null>(null);
const form = useForm({ code: '' });
const copied = ref(false);

onMounted(async () => {
  try {
    setup.value = (await api<{ data: { secret: string; qr_svg: string } }>('POST', '/auth/mfa/setup')).data;
  } catch (failure) {
    error.value = failure instanceof Error ? failure.message : 'Não foi possível começar.';
  }
});

async function confirm(): Promise<void> {
  const response = await form.submit((data) => api<{ data: { recovery_codes: string[] } }>('POST', '/auth/mfa/confirm', data));
  if (response) codes.value = response.data.recovery_codes;
}

async function copy(): Promise<void> {
  await navigator.clipboard?.writeText((codes.value ?? []).join('\n'));
  copied.value = true;
}
</script>

<template>
  <UiAlert v-if="error" tone="danger">{{ error }}</UiAlert>
  <UiSpinner v-else-if="!setup" />

  <div v-else-if="codes" class="space-y-4" data-test="recovery-codes">
    <UiAlert tone="success">Pronto: a verificação em duas etapas está ligada.</UiAlert>
    <p class="text-sm">
      <strong>Guarde estes códigos de recuperação</strong> num lugar seguro (gerenciador de senhas, papel). Cada um vale uma vez e serve para
      entrar se você perder o celular. Eles não aparecem de novo.
    </p>
    <ul class="grid grid-cols-2 gap-2 rounded-md bg-elevated p-3 font-mono text-sm">
      <li v-for="code in codes" :key="code">{{ code }}</li>
    </ul>
    <div class="flex flex-wrap gap-2">
      <UiButton variant="secondary" @click="copy">{{ copied ? 'Copiados ✓' : 'Copiar os códigos' }}</UiButton>
      <UiButton data-test="mfa-finish" @click="emit('done')">Já guardei, continuar</UiButton>
    </div>
  </div>

  <form v-else class="space-y-4" data-test="mfa-setup" @submit.prevent="confirm">
    <ol class="list-decimal space-y-1 pl-5 text-sm text-secondary">
      <li>Abra o aplicativo autenticador no celular.</li>
      <li>Leia o QR abaixo (ou digite a chave).</li>
      <li>Digite o código de 6 números que aparecer.</li>
    </ol>
    <img :src="setup.qr_svg" alt="QR para o aplicativo autenticador" class="mx-auto size-52 rounded-md border border-default bg-white p-2" />
    <p class="text-center text-xs text-muted">Chave: <code class="break-all">{{ setup.secret }}</code></p>
    <UiField v-model="form.data.code" label="Código do aplicativo" inputmode="numeric" autocomplete="one-time-code" :error="form.error('code')" required />
    <UiButton type="submit" block :loading="form.processing" data-test="mfa-confirm">Ligar a verificação</UiButton>
  </form>
</template>
