<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@demo-base/api-client';
import { UiAlert, UiButton, UiField, UiPasswordInput, useForm } from '@demo-base/ui';
import AuthLayout from '../AuthLayout.vue';
import { useSessionStore } from '../session';

/**
 * Entrar. Dois jeitos na mesma tela: e-mail + senha, ou "receber um link por e-mail" (para quem esqueceu a senha ou
 * prefere entrar sem ela), que manda o link de uso único. O link também é o primeiro acesso de quem foi cadastrado.
 * No portal, se o servidor ligar (PORTAL_GOOGLE_ENABLED), aparece "Entrar com o Google"; a volta com erro chega em ?erro=.
 */
const session = useSessionStore();
const route = useRoute();
const router = useRouter();
const mode = ref<'password' | 'link'>('password');
const sentMinutes = ref<number | null>(null);

const login = useForm({ email: '', password: '' });
const link = useForm({ email: '' });
const google = ref<string | null>(null);
const failure = typeof route.query.erro === 'string' ? route.query.erro : null;

onMounted(async () => {
  const options = await api<{ data: { google: string | null; product: { name: string } } }>('GET', '/auth/options').catch(() => null);
  google.value = options?.data?.google ?? null;
  if (options?.data?.product) session.productName = options.data.product.name;
});

async function enter(): Promise<void> {
  const ok = await login.submit(async (data) => {
    await session.login(data.email, data.password);

    return true;
  });
  if (ok) await router.replace(session.landing(route.query.voltar));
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
  <AuthLayout v-if="mode === 'password'" title="Acesse a sua conta" description="Entre com o seu e-mail e a sua senha.">
    <form class="space-y-4" data-test="login-form" @submit.prevent="enter">
      <UiAlert v-if="login.message || failure" tone="danger" data-test="login-error">{{ login.message || failure }}</UiAlert>
      <UiField v-model="login.data.email" label="E-mail" type="email" autocomplete="username" :error="login.error('email')" required />
      <UiPasswordInput v-model="login.data.password" label="Senha" autocomplete="current-password" :error="login.error('password')" required />
      <UiButton type="submit" block :loading="login.processing" data-test="login-submit">Entrar</UiButton>
    </form>
    <div v-if="google" class="mt-4">
      <a :href="google" class="flex w-full items-center justify-center gap-2 rounded-md border border-default bg-surface px-4 py-2 text-sm font-semibold hover:bg-elevated" data-test="login-google">
        <span aria-hidden="true" class="font-extrabold">G</span> Entrar com o Google
      </a>
    </div>
    <!-- O segundo jeito de entrar fica separado do primeiro, como um botão, e não como um link perdido no rodapé. -->
    <div class="mt-6 flex items-center gap-3 text-xs font-semibold text-muted" aria-hidden="true">
      <span class="flex-1 border-t border-default" />ou<span class="flex-1 border-t border-default" />
    </div>
    <UiButton class="mt-6" variant="secondary" block data-test="use-link" @click="useLink">Receber um link por e-mail</UiButton>
    <p class="mt-3 text-center text-xs text-muted">Para quem esqueceu a senha ou prefere entrar sem ela.</p>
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
