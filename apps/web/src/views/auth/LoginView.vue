<script setup lang="ts">
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@demo-base/api-client';
import { UiAlert, UiButton, UiField, UiPasswordInput, useForm } from '@demo-base/ui';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useSessionStore } from '@/stores/session';

/**
 * Entrar. Dois jeitos na mesma tela: e-mail + senha, ou "esqueci a senha / entrar sem senha", que manda o link de uso
 * único por e-mail. O link também é o primeiro acesso de quem foi cadastrado.
 */
const session = useSessionStore();
const route = useRoute();
const router = useRouter();
const mode = ref<'password' | 'link'>('password');
const sentMinutes = ref<number | null>(null);

const login = useForm({ email: '', password: '' });
const link = useForm({ email: '' });

function target(): string {
  const back = typeof route.query.voltar === 'string' ? route.query.voltar : '';

  return back.startsWith('/') && !back.startsWith('//') ? back : '/';
}

async function enter(): Promise<void> {
  const ok = await login.submit(async (data) => {
    await session.login(data.email, data.password);

    return true;
  });
  if (ok) await router.replace(target());
}

async function sendLink(): Promise<void> {
  const response = await link.submit((data) => api<{ data: { minutes: number } }>('POST', '/auth/access-link', data));
  if (response) sentMinutes.value = response.data.minutes;
}

function useLink(): void {
  link.data.email = login.data.email;
  sentMinutes.value = null;
  mode.value = 'link';
}
</script>

<template>
  <AuthLayout v-if="mode === 'password'" title="Entrar" description="Use o seu e-mail e a sua senha.">
    <form class="space-y-4" data-test="login-form" @submit.prevent="enter">
      <UiAlert v-if="login.message" tone="danger">{{ login.message }}</UiAlert>
      <UiField v-model="login.data.email" label="E-mail" type="email" autocomplete="username" :error="login.error('email')" required />
      <UiPasswordInput v-model="login.data.password" label="Senha" autocomplete="current-password" :error="login.error('password')" required />
      <UiButton type="submit" block :loading="login.processing" data-test="login-submit">Entrar</UiButton>
    </form>
    <p class="mt-6 text-center text-sm">
      <button type="button" class="font-semibold text-action hover:underline" data-test="use-link" @click="useLink">Esqueci a senha ou quero entrar sem senha</button>
    </p>
  </AuthLayout>

  <AuthLayout v-else title="Receber um link de acesso" description="Mandamos um link para o seu e-mail. Com ele você entra e, se quiser, escolhe uma senha nova.">
    <UiAlert v-if="sentMinutes" tone="success" data-test="link-sent">
      Se o e-mail estiver cadastrado, o link chega em instantes. Ele vale {{ sentMinutes }} minutos e só pode ser usado uma vez.
    </UiAlert>
    <form v-else class="space-y-4" data-test="link-form" @submit.prevent="sendLink">
      <UiAlert v-if="link.message" tone="danger">{{ link.message }}</UiAlert>
      <UiField v-model="link.data.email" label="E-mail" type="email" autocomplete="username" :error="link.error('email')" required />
      <UiButton type="submit" block :loading="link.processing" data-test="link-submit">Mandar o link</UiButton>
    </form>
    <p class="mt-6 text-center text-sm">
      <button type="button" class="font-semibold text-action hover:underline" @click="mode = 'password'">Voltar e entrar com senha</button>
    </p>
  </AuthLayout>
</template>
