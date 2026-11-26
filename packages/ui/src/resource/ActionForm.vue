<script setup lang="ts">
import { computed } from 'vue';
import { api, upload } from '@demo-base/api-client';
import UiAlert from '../components/UiAlert.vue';
import UiButton from '../components/UiButton.vue';
import { useForm } from '../composables/useForm';
import { usePostalCode } from '../composables/usePostalCode';
import FieldInput from './FieldInput.vue';
import { fieldWidth, type ActionInfo, type FieldInfo, type Outcome } from './types';

/**
 * O formulário de uma ação (Novo, Editar ou uma ação da tela), desenhado pelo que o servidor descreve (base: rodaro).
 * Quem valida é o servidor: os erros caem em cada campo e a recusa do domínio aparece em cima.
 */
const props = defineProps<{ resource: string; action: ActionInfo; ids: (string | number)[] }>();
const emit = defineEmits<{ done: [outcome: Outcome]; cancel: [] }>();

const empty = (field: FieldInfo): unknown => (field.multiple ? [] : field.type === 'boolean' ? false : field.type === 'file' || field.type === 'money' ? null : '');
const initial = Object.fromEntries(
  props.action.fields.filter((field) => field.type !== 'note').map((field) => [field.key, props.action.values?.[field.key] ?? field.default ?? empty(field)]),
) as Record<string, unknown>;
const form = useForm(initial);
const hasFile = computed(() => props.action.fields.some((field) => field.type === 'file'));

// CEP: preenche os campos marcados com address() quando completa.
const postal = props.action.fields.find((field) => field.postal_code);
if (postal) {
  usePostalCode(
    () => form.data[postal.key] as string,
    (address) => {
      for (const field of props.action.fields) {
        if (field.address && address[field.address]) form.data[field.key] = address[field.address];
      }
    },
  );
}

/** Campo com `when`: só aparece enquanto o outro tem um dos valores. */
function shown(field: FieldInfo): boolean {
  if (!field.when) return true;
  const current = form.data[field.when.field];

  return field.when.values.some((value) => String(value) === String(current));
}

async function submit(): Promise<void> {
  const response = await form.submit(async (data) => {
    const path = `/resources/${props.resource}/actions/${props.action.key}`;
    // Campo escondido vai vazio, nunca com um valor velho.
    const payload = Object.fromEntries(
      Object.entries(data).map(([key, value]) => {
        const field = props.action.fields.find((one) => one.key === key);

        return [key, field && !shown(field) ? empty(field) : value];
      }),
    );
    if (!hasFile.value) {
      return api<{ data: Outcome }>('POST', path, props.action.scope === 'standalone' ? payload : { ...payload, ids: props.ids });
    }
    const body = new FormData();
    if (props.action.scope !== 'standalone') props.ids.forEach((id) => body.append('ids[]', String(id)));
    for (const [key, value] of Object.entries(payload)) {
      if (value === null || value === undefined || value === '') continue;
      if (Array.isArray(value)) value.forEach((one) => body.append(`${key}[]`, String(one)));
      else if (typeof value === 'boolean') body.append(key, value ? '1' : '0');
      else body.append(key, value instanceof File ? value : String(value));
    }

    return upload<{ data: Outcome }>(path, body);
  });
  if (response) emit('done', response.data);
}
</script>

<template>
  <form class="space-y-4" :data-test="`action-form-${action.key}`" @submit.prevent="submit">
    <p v-if="action.explanation" class="rounded-md bg-elevated px-4 py-3 text-sm text-secondary">{{ action.explanation }}</p>
    <UiAlert v-if="form.message" tone="danger" data-test="action-error">{{ form.message }}</UiAlert>

    <div class="grid grid-cols-6 gap-4">
      <template v-for="field in action.fields" :key="field.key">
        <div v-if="shown(field)" :class="fieldWidth(field)">
          <FieldInput v-model="form.data[field.key]" :field="field" :error="form.error(field.key)" :values="form.data" />
        </div>
      </template>
    </div>

    <p v-if="form.error('ids')" class="text-sm text-danger">{{ form.error('ids') }}</p>
    <div class="flex flex-wrap gap-2 pt-2">
      <UiButton type="submit" :variant="action.destructive ? 'danger' : 'primary'" :loading="form.processing" data-test="action-submit">{{ action.button }}</UiButton>
      <UiButton variant="ghost" @click="emit('cancel')">Cancelar</UiButton>
    </div>
  </form>
</template>
