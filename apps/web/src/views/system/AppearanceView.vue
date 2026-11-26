<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, ApiError, upload } from '@demo-base/api-client';
import { loadBrand } from '@demo-base/auth';
import { UiAlert, UiButton, UiCard, UiField, UiPageHeader, UiSpinner, useForm, useToasts } from '@demo-base/ui';

/**
 * Administração → Aparência (ADR-028; base: seadv2 "Tema e identidade" e rodaro "Aparência"). Só super administrador.
 * - 10 temas prontos (claro + escuro) para começar; cada cor pode ser ajustada.
 * - Prévia ao vivo; o contraste é conferido pela API ao salvar (uma marca nunca deixa o sistema ilegível).
 * - Nome, logo e ícone. Vale na hora para o app da equipe, o portal e os e-mails, sem novo deploy.
 */
type Colors = Record<string, string>;
interface Appearance {
  product_name: string;
  preset: string | null;
  colors: Colors;
  dark_colors: Colors;
  tokens: Record<string, { variable: string; label: string }>;
  presets: Record<string, { label: string; tokens: Colors; dark_tokens: Colors }>;
  files: { logo: string | null; icon: string | null };
}

const data = ref<Appearance | null>(null);
const loadError = ref<string | null>(null);
const mode = ref<'light' | 'dark'>('light');
const form = useForm({ product_name: '', preset: null as string | null, colors: {} as Colors, dark_colors: {} as Colors });
const toasts = useToasts();
const fileError = ref<string | null>(null);

function fill(value: Appearance): void {
  data.value = value;
  form.data.product_name = value.product_name;
  form.data.preset = value.preset;
  form.data.colors = { ...value.colors };
  form.data.dark_colors = { ...value.dark_colors };
}

onMounted(async () => {
  try {
    fill((await api<{ data: Appearance }>('GET', '/system/appearance')).data);
  } catch (failure) {
    loadError.value = failure instanceof ApiError ? failure.message : 'Algo deu errado.';
  }
});

const editing = computed(() => (mode.value === 'dark' ? form.data.dark_colors : form.data.colors));
const hex = /^#[0-9A-Fa-f]{6}$/;

/** As variáveis CSS da prévia (só a caixa da prévia muda; o resto do sistema, só ao salvar). */
const preview = computed(() => {
  const tokens = data.value?.tokens ?? {};
  return Object.fromEntries(Object.entries(editing.value).map(([key, value]) => [tokens[key]?.variable ?? key, hex.test(value) ? value : '#000000']));
});

function applyPreset(key: string): void {
  const preset = data.value?.presets[key];
  if (!preset) return;
  form.data.preset = key;
  form.data.colors = { ...preset.tokens };
  form.data.dark_colors = { ...preset.dark_tokens };
}

function setColor(key: string, value: string): void {
  editing.value[key] = value.toUpperCase();
  form.data.preset = null;
}

async function save(): Promise<void> {
  const result = await form.submit((body) => api<{ data: Appearance }>('PUT', '/system/appearance', body));
  if (result) {
    fill(result.data);
    await loadBrand();
    toasts.success('Aparência salva. Já vale para todos.');
  }
}

async function sendFile(kind: 'logo' | 'icon', event: Event): Promise<void> {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;
  fileError.value = null;
  const body = new FormData();
  body.append('file', file);
  try {
    fill((await upload<{ data: Appearance }>(`/system/appearance/${kind}`, body)).data);
    await loadBrand();
  } catch (failure) {
    fileError.value = failure instanceof ApiError ? failure.message : 'Não foi possível enviar.';
  } finally {
    input.value = '';
  }
}

async function removeFile(kind: 'logo' | 'icon'): Promise<void> {
  fill((await api<{ data: Appearance }>('DELETE', `/system/appearance/${kind}`)).data);
  await loadBrand();
}
</script>

<template>
  <div class="space-y-6">
    <UiPageHeader title="Aparência" description="Nome, cores do tema claro e do escuro, logo e ícone. Vale na hora para o sistema, o portal e os e-mails.">
      <UiButton :loading="form.processing" :disabled="!data" data-test="appearance-save" @click="save">Salvar</UiButton>
    </UiPageHeader>

    <UiAlert v-if="loadError" tone="danger">{{ loadError }}</UiAlert>
    <UiSpinner v-else-if="!data" />
    <template v-else>
      <UiAlert v-if="form.message || form.error('colors')" tone="danger" data-test="appearance-error">{{ form.message || form.error('colors') }}</UiAlert>

      <UiCard title="Nome e arquivos">
        <div class="grid gap-6 lg:grid-cols-3">
          <UiField v-model="form.data.product_name" label="Nome do sistema" :error="form.error('product_name')" required />
          <div v-for="kind in (['logo', 'icon'] as const)" :key="kind" class="space-y-2" :data-test="`file-${kind}`">
            <p class="text-sm font-semibold">{{ kind === 'logo' ? 'Logo' : 'Ícone' }}</p>
            <p class="text-xs text-muted">{{ kind === 'logo' ? 'Horizontal, já com o nome. PNG, JPG ou WEBP até 2 MB.' : 'Quadrado: aba do navegador e atalho no celular.' }}</p>
            <img v-if="data.files[kind]" :src="data.files[kind]!" alt="" class="max-h-12 rounded border border-default bg-surface p-1" />
            <div class="flex flex-wrap gap-2">
              <label class="cursor-pointer rounded-md border border-default px-3 py-1.5 text-sm font-semibold hover:bg-elevated">
                {{ data.files[kind] ? 'Trocar' : 'Enviar' }}
                <input type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="sendFile(kind, $event)" />
              </label>
              <UiButton v-if="data.files[kind]" size="sm" variant="ghost" @click="removeFile(kind)">Tirar</UiButton>
            </div>
          </div>
        </div>
        <UiAlert v-if="fileError" tone="danger" class="mt-3">{{ fileError }}</UiAlert>
      </UiCard>

      <UiCard title="Temas prontos" description="Escolha um para começar; depois ajuste as cores, se quiser. Cada um tem o claro e o escuro.">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" data-test="presets">
          <button
            v-for="(preset, key) in data.presets"
            :key="key"
            type="button"
            class="rounded-lg border p-3 text-left text-sm font-semibold hover:bg-elevated"
            :class="form.data.preset === key ? 'border-action ring-2 ring-action/30' : 'border-default'"
            :data-test="`preset-${key}`"
            @click="applyPreset(String(key))"
          >
            <span class="mb-2 flex gap-1" aria-hidden="true">
              <span class="size-5 rounded" :style="{ background: preset.tokens.action_primary }" />
              <span class="size-5 rounded" :style="{ background: preset.tokens.brand_accent }" />
              <span class="size-5 rounded border border-default" :style="{ background: preset.dark_tokens.background_page }" />
              <span class="size-5 rounded" :style="{ background: preset.dark_tokens.action_primary }" />
            </span>
            {{ preset.label }}
          </button>
        </div>
        <p v-if="!form.data.preset" class="mt-3 text-xs text-muted">Cores personalizadas.</p>
      </UiCard>

      <div class="grid gap-6 xl:grid-cols-[3fr_2fr]">
        <UiCard title="Cores">
          <template #actions>
            <div class="flex gap-1" role="tablist">
              <UiButton v-for="tab in (['light', 'dark'] as const)" :key="tab" size="sm" :variant="mode === tab ? 'primary' : 'ghost'" role="tab" :aria-selected="mode === tab" :data-test="`mode-${tab}`" @click="mode = tab">
                {{ tab === 'light' ? 'Tema claro' : 'Tema escuro' }}
              </UiButton>
            </div>
          </template>
          <div class="grid gap-3 sm:grid-cols-2" data-test="colors">
            <label v-for="(token, key) in data.tokens" :key="key" class="flex items-center gap-3 text-sm">
              <input type="color" :value="editing[key]" class="size-9 shrink-0 cursor-pointer rounded border border-default bg-surface" :aria-label="token.label" @input="setColor(String(key), ($event.target as HTMLInputElement).value)" />
              <span class="min-w-0 flex-1">
                <span class="block truncate font-semibold">{{ token.label }}</span>
                <input
                  :value="editing[key]"
                  class="w-24 rounded border border-default bg-surface px-1.5 py-0.5 font-mono text-xs uppercase"
                  maxlength="7"
                  :aria-label="`${token.label} (hex)`"
                  @change="setColor(String(key), ($event.target as HTMLInputElement).value)"
                />
              </span>
            </label>
          </div>
        </UiCard>

        <UiCard :title="mode === 'light' ? 'Prévia: tema claro' : 'Prévia: tema escuro'" description="Só esta caixa muda enquanto você mexe; o sistema muda ao salvar.">
          <div class="space-y-3 rounded-lg p-4" :style="{ ...preview, background: 'var(--bg-page)', color: 'var(--text-primary)' }" data-test="preview">
            <div class="rounded-lg border p-4" :style="{ background: 'var(--bg-surface)', borderColor: 'var(--border-default)' }">
              <p class="font-extrabold" :style="{ color: 'var(--brand-primary)' }">{{ form.data.product_name }}</p>
              <p class="text-sm" :style="{ color: 'var(--text-secondary)' }">Texto secundário de uma tela.</p>
              <p class="text-xs" :style="{ color: 'var(--text-muted)' }">Texto discreto: datas, dicas.</p>
              <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="rounded-md px-3 py-1.5 text-sm font-semibold" :style="{ background: 'var(--action-primary)', color: 'var(--action-primary-text)' }">Botão principal</span>
                <span class="text-sm font-semibold" :style="{ color: 'var(--action-primary)' }">Um link</span>
                <span class="text-sm font-semibold" :style="{ color: 'var(--brand-accent)' }">Destaque</span>
              </div>
              <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                <span :style="{ color: 'var(--status-success)' }">Sucesso</span>
                <span :style="{ color: 'var(--status-warning)' }">Atenção</span>
                <span :style="{ color: 'var(--status-danger)' }">Erro</span>
                <span :style="{ color: 'var(--status-info)' }">Informação</span>
              </div>
            </div>
            <div class="rounded-md p-3 text-sm" :style="{ background: 'var(--bg-elevated)' }">Superfície elevada (menus, destaques).</div>
          </div>
        </UiCard>
      </div>
    </template>
  </div>
</template>
