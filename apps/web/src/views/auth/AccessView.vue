<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@demo-base/api-client';
import { UiAlert, UiButton, UiPasswordInput, UiSpinner, useForm } from '@demo-base/ui';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useSessionStore, type Me } from '@/stores/session';

/**
 * O link de acesso que chegou por e-mail (/acesso/:token). Primeiro acesso: a pessoa escolhe a senha (obrigatória).
 * Esqueci a senha / entrar sem senha: a senha nova é opcional. Ao confirmar, já entra.
 */
interface Preview {
  name: string;
  email: string;
  first_access: boolean;
  password_hint: string;
}

const route = useRoute();
const router = useRouter();
const session = useSessionStore();
const token = String(route.params.token);
const preview = ref<Preview | null>(null);
const invalid = ref<string | null>(null);
const changePassword = ref(false);
const form = useForm({ password: '', password_confirmation: '' });

onMounted(async () => {
  try {
    preview.value = (await api<{ data: Preview }>('GET', `/auth/access/${token}`)).data;
    changePassword.value = preview.value.first_access;
  } catch (failure) {
    invalid.value = failure instanceof ApiError ? failure.message : 'Não foi possível abrir o link.';
  }
});

async function enter(): Promise<void> {
  const me = await form.submit((data) => api<{ data: Me }>('POST', `/auth/access/${token}`, changePassword.value ? data : {}));
  if (me) {
    session.apply(me.data);
    await router.replace(session.landing());
  } else if (form.error('token')) {
    invalid.value = form.error('token') ?? null;
  }
}
</script>

<template>
  <AuthLayout v-if="invalid" title="Este link não vale mais">
    <UiAlert tone="danger" data-test="invalid-link">{{ invalid }}</UiAlert>
    <RouterLink to="/entrar" class="mt-6 inline-block font-semibold text-action hover:underline">Ir para a tela de entrar</RouterLink>
  </AuthLayout>

  <AuthLayout v-else-if="!preview" title="Abrindo o link…"><UiSpinner /></AuthLayout>

  <AuthLayout
    v-else
    :title="preview.first_access ? `Bem-vindo, ${preview.name}` : `Olá, ${preview.name}`"
    :description="preview.first_access ? 'Escolha a sua senha para terminar o primeiro acesso.' : 'Você pode entrar agora e, se quiser, definir uma senha nova.'"
  >
    <form class="space-y-4" data-test="access-form" @submit.prevent="enter">
      <UiAlert v-if="form.message" tone="danger">{{ form.message }}</UiAlert>
      <p class="text-sm text-secondary">Entrando como <strong>{{ preview.email }}</strong>.</p>
      <label v-if="!preview.first_access" class="flex items-center gap-2 text-sm">
        <input v-model="changePassword" type="checkbox" data-test="change-password" />
        Quero definir uma senha nova
      </label>
      <template v-if="changePassword">
        <UiPasswordInput v-model="form.data.password" label="Senha nova" autocomplete="new-password" :hint="preview.password_hint" :error="form.error('password')" required />
        <UiPasswordInput v-model="form.data.password_confirmation" label="Repita a senha" autocomplete="new-password" required />
      </template>
      <UiButton type="submit" block :loading="form.processing" data-test="access-submit">{{ preview.first_access ? 'Salvar a senha e entrar' : 'Entrar' }}</UiButton>
    </form>
  </AuthLayout>
</template>
