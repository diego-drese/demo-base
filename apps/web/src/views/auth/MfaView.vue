<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router';
import { api } from '@demo-base/api-client';
import { UiButton, UiField, useForm } from '@demo-base/ui';
import MfaSetup from '@/components/MfaSetup.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useSessionStore } from '@/stores/session';

/**
 * Verificação em duas etapas antes de usar o sistema (/verificacao). Quem já ligou: o código do aplicativo (ou um código
 * de recuperação). Quem é obrigado e ainda não ligou (o super administrador no primeiro acesso): configura aqui.
 */
const session = useSessionStore();
const route = useRoute();
const router = useRouter();
const form = useForm({ code: '' });

async function proceed(): Promise<void> {
  await session.refresh();
  await router.replace(session.landing(route.query.voltar));
}

async function verify(): Promise<void> {
  const ok = await form.submit((data) => api('POST', '/auth/mfa/verify', data));
  if (ok) await proceed();
}

async function logout(): Promise<void> {
  await session.logout();
  await router.replace('/entrar');
}
</script>

<template>
  <AuthLayout v-if="session.mfa.enabled" title="Verificação em duas etapas" description="Digite o código que aparece no seu aplicativo autenticador.">
    <form class="space-y-4" data-test="mfa-verify" @submit.prevent="verify">
      <UiField v-model="form.data.code" label="Código" inputmode="numeric" autocomplete="one-time-code" hint="Perdeu o celular? Use um dos códigos de recuperação." :error="form.error('code')" required />
      <UiButton type="submit" block :loading="form.processing" data-test="mfa-verify-submit">Continuar</UiButton>
    </form>
    <p class="mt-6 text-center text-sm"><button type="button" class="font-semibold text-action hover:underline" @click="logout">Sair e entrar com outra conta</button></p>
  </AuthLayout>

  <AuthLayout v-else title="Ligue a verificação em duas etapas" description="Para a sua conta ela é obrigatória: além da senha, um código do celular a cada acesso.">
    <MfaSetup @done="proceed" />
    <p class="mt-6 text-center text-sm"><button type="button" class="font-semibold text-action hover:underline" @click="logout">Sair</button></p>
  </AuthLayout>
</template>
