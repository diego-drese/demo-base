<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api, ApiError, upload } from '@demo-base/api-client';
import { loadBrand } from '@demo-base/auth';
import { UiAlert, UiButton, UiCard, UiField, UiPageHeader, UiSpinner, useForm, useToasts } from '@demo-base/ui';

/**
 * Administração → Aparência (ADR-028; base: seadv2 "Tema e identidade" e rodaro "Aparência"). Só super administrador.
 * - Temas prontos (claro + escuro) para começar, cada um mostrado numa amostra dos dois; cada cor pode ser ajustada.
 * - Prévia ao vivo, na forma da tela de entrar; o contraste é conferido pela API ao salvar (uma marca nunca deixa o
 *   sistema ilegível).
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
/** Qual dos dois temas está sendo editado. Abre no escuro, que é o padrão de quem ainda não escolheu. */
const mode = ref<'light' | 'dark'>('dark');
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
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-test="presets">
          <button
            v-for="(preset, key) in data.presets"
            :key="key"
            type="button"
            class="overflow-hidden rounded-lg border text-left text-sm font-semibold transition hover:-translate-y-0.5"
            :class="form.data.preset === key ? 'border-action ring-2 ring-action/30' : 'border-default'"
            :data-test="`preset-${key}`"
            :aria-pressed="form.data.preset === key"
            @click="applyPreset(String(key))"
          >
            <!-- Amostra: metade no claro, metade no escuro, cada uma com um cartão, duas linhas de texto e o botão. -->
            <span class="grid grid-cols-2" aria-hidden="true">
              <span v-for="(side, at) in [preset.tokens, preset.dark_tokens]" :key="at" class="block p-2.5" :style="{ background: side.background_page }">
                <span class="block rounded-md border p-2" :style="{ background: side.background_surface, borderColor: side.border_default }">
                  <span class="block h-1.5 w-3/4 rounded-full" :style="{ background: side.text_primary }" />
                  <span class="mt-1.5 block h-1.5 w-1/2 rounded-full" :style="{ background: side.text_muted }" />
                  <span class="mt-2.5 flex items-center gap-1.5">
                    <span class="block h-3.5 w-9 rounded" :style="{ background: side.action_primary }" />
                    <span class="block size-1.5 rounded-full" :style="{ background: side.brand_accent }" />
                  </span>
                </span>
              </span>
            </span>
            <span class="flex items-center justify-between gap-2 border-t border-default px-3 py-2">
              {{ preset.label }}
              <span v-if="form.data.preset === key" class="text-xs font-semibold text-action">Em uso</span>
            </span>
          </button>
        </div>
        <p v-if="!form.data.preset" class="mt-3 text-xs text-muted">Cores personalizadas.</p>
      </UiCard>

      <div class="grid gap-6 xl:grid-cols-[3fr_2fr]">
        <UiCard title="Cores">
          <template #actions>
            <div class="flex gap-1" role="tablist">
              <UiButton v-for="tab in (['dark', 'light'] as const)" :key="tab" size="sm" :variant="mode === tab ? 'primary' : 'ghost'" role="tab" :aria-selected="mode === tab" :data-test="`mode-${tab}`" @click="mode = tab">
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

        <!--
          A prévia é a tela de entrar em miniatura, com as cores que estão sendo editadas: fundo, marca, cartão, campos,
          botão principal e o segundo botão. Embaixo, o que a tela de entrar não mostra: link, destaque e os status.
          Tudo por `var(--...)` no estilo, porque as variáveis valem só dentro desta caixa.
        -->
        <UiCard class="self-start xl:sticky xl:top-6" :title="mode === 'light' ? 'Prévia: tema claro' : 'Prévia: tema escuro'" description="A tela de entrar com estas cores. Só esta caixa muda enquanto você mexe; o sistema muda ao salvar.">
          <div
            class="overflow-hidden rounded-xl border"
            role="img"
            :aria-label="`Prévia da tela de entrar no tema ${mode === 'light' ? 'claro' : 'escuro'}`"
            :style="{ ...preview, colorScheme: mode, background: 'var(--bg-page)', color: 'var(--text-primary)', borderColor: 'var(--border-default)' }"
            data-test="preview"
          >
            <div
              class="px-5 pt-7 pb-6"
              :style="{
                backgroundImage:
                  'radial-gradient(26rem 13rem at 92% -14%, color-mix(in srgb, var(--brand-primary) 16%, transparent), transparent 66%), radial-gradient(color-mix(in srgb, var(--text-primary) 15%, transparent) 1px, transparent 1.4px)',
                backgroundSize: 'auto, 18px 18px',
              }"
            >
              <p class="flex items-center justify-center gap-2 text-lg font-extrabold tracking-tight" data-test="preview-brand">
                <span class="grid size-7 place-items-center rounded-md text-base" :style="{ background: 'var(--action-primary)', color: 'var(--action-primary-text)' }">
                  {{ form.data.product_name.trim().charAt(0).toUpperCase() || '•' }}
                </span>
                <span class="truncate">{{ form.data.product_name }}</span>
              </p>

              <div class="mx-auto mt-5 max-w-xs rounded-xl border p-5" :style="{ background: 'var(--bg-surface)', borderColor: 'var(--border-default)', boxShadow: '0 18px 40px -24px rgb(0 0 0 / 0.55)' }">
                <p class="text-center text-base font-extrabold">Acesse a sua conta</p>
                <p class="mt-1 text-center text-xs" :style="{ color: 'var(--text-secondary)' }">Entre com o seu e-mail e a sua senha.</p>

                <p class="mt-4 text-xs font-semibold">E-mail <span :style="{ color: 'var(--status-danger)' }">*</span></p>
                <p class="mt-1 rounded-md border px-2.5 py-1.5 text-xs" :style="{ borderColor: 'var(--border-default)', color: 'var(--text-secondary)' }">ana@empresa.com.br</p>
                <p class="mt-3 text-xs font-semibold">Senha <span :style="{ color: 'var(--status-danger)' }">*</span></p>
                <p class="mt-1 rounded-md border px-2.5 py-1.5 text-xs tracking-widest" :style="{ borderColor: 'var(--action-primary)', boxShadow: '0 0 0 3px color-mix(in srgb, var(--action-primary) 22%, transparent)', color: 'var(--text-muted)' }">••••••••</p>

                <p
                  class="mt-4 rounded-md py-2 text-center text-xs font-bold"
                  :style="{
                    background: 'linear-gradient(180deg, rgb(255 255 255 / 0.26), rgb(255 255 255 / 0) 52%, rgb(0 0 0 / 0.1)), var(--action-primary)',
                    color: 'var(--action-primary-text)',
                    boxShadow: 'inset 0 1px 0 rgb(255 255 255 / 0.38), 0 8px 18px -10px var(--action-primary)',
                  }"
                >
                  Entrar
                </p>
                <p class="mt-3 flex items-center gap-2 text-[0.65rem] font-semibold" :style="{ color: 'var(--text-muted)' }">
                  <span class="flex-1 border-t" :style="{ borderColor: 'var(--border-default)' }" />ou<span class="flex-1 border-t" :style="{ borderColor: 'var(--border-default)' }" />
                </p>
                <p class="mt-3 rounded-md border py-2 text-center text-xs font-bold" :style="{ borderColor: 'var(--border-default)' }">Receber um link por e-mail</p>
                <p class="mt-2 text-center text-[0.65rem]" :style="{ color: 'var(--text-muted)' }">Para quem esqueceu a senha.</p>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t px-5 py-3 text-xs font-semibold" :style="{ background: 'var(--bg-elevated)', borderColor: 'var(--border-default)' }">
              <span :style="{ color: 'var(--action-primary)' }">Um link</span>
              <span :style="{ color: 'var(--brand-accent)' }">Destaque</span>
              <span v-for="status in [['--status-success', 'Sucesso'], ['--status-warning', 'Atenção'], ['--status-danger', 'Erro'], ['--status-info', 'Informação']]" :key="status[0]" class="flex items-center gap-1.5" :style="{ color: `var(${status[0]})` }">
                <span class="size-1.5 rounded-full" :style="{ background: `var(${status[0]})` }" />{{ status[1] }}
              </span>
            </div>
          </div>
        </UiCard>
      </div>
    </template>
  </div>
</template>
