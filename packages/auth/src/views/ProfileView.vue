<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, upload } from '@demo-base/api-client';
import {
  UiAlert,
  UiAvatarUpload,
  UiBadge,
  UiButton,
  UiCard,
  UiConfirmButton,
  UiField,
  UiPageHeader,
  UiPasswordInput,
  UiSpinner,
  UiTextButton,
  formatDateTime,
  useForm,
  useToasts,
} from '@demo-base/ui';
import MfaSetup from '../MfaSetup.vue';
import InstallCard from '../InstallCard.vue';
import NotificationSettings from '../NotificationSettings.vue';
import { useSessionStore, type Me } from '../session';
import { THEME_OPTIONS, type ThemeChoice } from '../theme';

/**
 * Meu perfil (oka6: authProfile): nome e foto, senha, aparência (claro/escuro), verificação em duas etapas e os
 * aparelhos com sessão aberta.
 * E-mail, perfil e situação só a empresa muda (equipe: Administração → Usuários; cliente: Clientes do portal).
 */
interface DeviceInfo {
  id: number;
  device: string;
  ip: string | null;
  created_at: string;
  last_seen_at: string;
  current: boolean;
}

const session = useSessionStore();
const toasts = useToasts();

// ---- dados e foto
const profile = useForm({ name: session.user?.name ?? '' });
const avatar = ref<File | null>(null);
const removeAvatar = ref(false);

async function saveProfile(): Promise<void> {
  const me = await profile.submit((data) => {
    const body = new FormData();
    body.append('name', data.name);
    if (avatar.value) body.append('avatar', avatar.value);
    if (removeAvatar.value) body.append('remove_avatar', '1');

    return upload<{ data: Me }>('/me/profile', body);
  });
  if (me) {
    session.apply(me.data);
    avatar.value = null;
    removeAvatar.value = false;
    toasts.success('Perfil salvo.');
  }
}

// ---- senha
const password = useForm({ current_password: '', password: '', password_confirmation: '' });

async function savePassword(): Promise<void> {
  const response = await password.submit((data) => api<{ data: { other_sessions_closed: number } }>('PUT', '/me/password', data));
  if (response) {
    password.reset();
    const closed = response.data.other_sessions_closed;
    toasts.success(closed > 0 ? `Senha trocada. ${closed} outro(s) aparelho(s) saíram.` : 'Senha trocada.');
    await loadDevices();
  }
}

// ---- verificação em duas etapas
const configuring = ref(false);
const disable = useForm({ code: '' });

async function mfaDone(): Promise<void> {
  configuring.value = false;
  await session.refresh();
  toasts.success('Verificação em duas etapas ligada.');
}

async function turnOff(): Promise<void> {
  const ok = await disable.submit((data) => api('POST', '/auth/mfa/disable', data));
  if (ok) {
    disable.reset();
    await session.refresh();
    toasts.success('Verificação em duas etapas desligada.');
  }
}

// ---- aparelhos
const devices = ref<DeviceInfo[] | null>(null);

async function loadDevices(): Promise<void> {
  devices.value = (await api<{ data: DeviceInfo[] }>('GET', '/me/sessions')).data;
}

async function closeDevice(id: number): Promise<void> {
  await api('DELETE', `/me/sessions/${id}`);
  await loadDevices();
}

async function closeOthers(): Promise<void> {
  const response = await api<{ data: { revoked: number } }>('DELETE', '/me/sessions');
  toasts.success(`Outros aparelhos encerrados: ${response.data.revoked}.`);
  await loadDevices();
}

// ---- aparência: claro, escuro ou automático (segue a pessoa em outro aparelho, ADR-028)
const theme = computed(() => session.theme);
async function chooseTheme(choice: ThemeChoice): Promise<void> {
  await session.setTheme(choice).catch(() => toasts.error('Não foi possível guardar a escolha. Ela vale neste aparelho.'));
}

onMounted(loadDevices);
</script>

<template>
  <UiPageHeader title="Meu perfil" :description="session.user?.email" />

  <div class="grid gap-6 xl:grid-cols-2">
    <UiCard title="Dados" description="O e-mail só a empresa muda.">
      <form class="space-y-4" data-test="profile-form" @submit.prevent="saveProfile">
        <UiAvatarUpload
          :name="profile.data.name"
          :src="removeAvatar ? null : session.user?.avatar"
          @change="(file: File) => ((avatar = file), (removeAvatar = false))"
          @remove="removeAvatar = true"
        />
        <p v-if="avatar || removeAvatar" class="text-xs text-warning">A foto muda quando você salvar.</p>
        <UiAlert v-if="profile.message" tone="danger">{{ profile.message }}</UiAlert>
        <p v-if="profile.error('avatar')" class="text-sm text-danger">{{ profile.error('avatar') }}</p>
        <UiField v-model="profile.data.name" label="Nome" :error="profile.error('name')" required />
        <UiButton type="submit" :loading="profile.processing" data-test="profile-save">Salvar</UiButton>
      </form>
    </UiCard>

    <UiCard title="Senha" description="Ao trocar, os outros aparelhos saem e precisam entrar com a senha nova.">
      <form class="space-y-4" data-test="password-form" @submit.prevent="savePassword">
        <UiPasswordInput v-model="password.data.current_password" label="Senha atual" :error="password.error('current_password')" required />
        <UiPasswordInput v-model="password.data.password" label="Senha nova" autocomplete="new-password" :error="password.error('password')" required />
        <UiPasswordInput v-model="password.data.password_confirmation" label="Repita a senha nova" autocomplete="new-password" required />
        <UiButton type="submit" :loading="password.processing" data-test="password-save">Trocar a senha</UiButton>
      </form>
    </UiCard>

    <UiCard title="Verificação em duas etapas" description="Além da senha, um código do celular a cada acesso.">
      <template #actions>
        <UiBadge :tone="session.mfa.enabled ? 'success' : 'neutral'" data-test="mfa-status">{{ session.mfa.enabled ? 'Ligada' : 'Desligada' }}</UiBadge>
      </template>
      <MfaSetup v-if="configuring" @done="mfaDone" />
      <template v-else-if="session.mfa.enabled">
        <p v-if="session.mfa.required" class="text-sm text-secondary">Para a sua conta ela é obrigatória e não pode ser desligada.</p>
        <form v-else class="space-y-3" @submit.prevent="turnOff">
          <UiField v-model="disable.data.code" label="Para desligar, digite um código do aplicativo" inputmode="numeric" :error="disable.error('code')" />
          <UiButton type="submit" variant="danger" size="sm" :loading="disable.processing">Desligar</UiButton>
        </form>
        <UiButton class="mt-3" size="sm" variant="secondary" @click="configuring = true">Trocar de celular (configurar de novo)</UiButton>
      </template>
      <template v-else>
        <p class="text-sm text-secondary">Recomendado: mesmo com a senha, ninguém entra sem o seu celular.</p>
        <UiButton class="mt-3" data-test="mfa-start" @click="configuring = true">Ligar</UiButton>
      </template>
    </UiCard>

    <UiCard title="Aparência" description="Claro, escuro ou automático (segue o aparelho). Vale em todo aparelho em que você entrar.">
      <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Tema" data-test="theme-choice">
        <UiButton
          v-for="option in THEME_OPTIONS"
          :key="option.value"
          size="sm"
          :variant="theme === option.value ? 'primary' : 'secondary'"
          role="radio"
          :aria-checked="theme === option.value"
          :data-test="`theme-${option.value}`"
          @click="chooseTheme(option.value)"
          >{{ option.label }}</UiButton
        >
      </div>
    </UiCard>

    <InstallCard />
    <NotificationSettings v-if="session.hasModule('notifications')" />

    <UiCard title="Aparelhos com sessão aberta" description="Não reconhece algum? Encerre e troque a senha.">
      <template #actions>
        <UiConfirmButton v-if="(devices?.length ?? 0) > 1" size="sm" :action="closeOthers" question="Encerrar todos os outros?">Encerrar os outros</UiConfirmButton>
      </template>
      <UiSpinner v-if="!devices" />
      <ul v-else class="divide-y divide-default" data-test="devices">
        <li v-for="device in devices" :key="device.id" class="flex items-start justify-between gap-3 py-2 text-sm">
          <span>
            <strong>{{ device.device }}</strong>
            <UiBadge v-if="device.current" tone="info" class="ml-2">este aparelho</UiBadge>
            <span class="block text-xs text-muted">Entrou em {{ formatDateTime(device.created_at) }} · último uso {{ formatDateTime(device.last_seen_at) }}<template v-if="device.ip"> · IP {{ device.ip }}</template></span>
          </span>
          <UiTextButton v-if="!device.current" danger :action="() => closeDevice(device.id)">encerrar</UiTextButton>
        </li>
      </ul>
    </UiCard>
  </div>
</template>
