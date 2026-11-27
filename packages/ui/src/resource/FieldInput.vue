<script setup lang="ts">
import { computed } from 'vue';
import UiCheckboxGroups from '../components/UiCheckboxGroups.vue';
import UiField from '../components/UiField.vue';
import UiFormGroup from '../components/UiFormGroup.vue';
import UiMoneyInput from '../components/UiMoneyInput.vue';
import UiRichText from '../components/UiRichText.vue';
import UiSelect from '../components/UiSelect.vue';
import UiSelect2 from '../components/UiSelect2.vue';
import UiTextarea from '../components/UiTextarea.vue';
import UiIconPicker from '../components/UiIconPicker.vue';
import { toLocalInput } from '../utils/dates';
import { optionsSource } from './optionsSource';
import type { FieldInfo } from './types';

/**
 * Um campo descrito pelo servidor (App\Http\Panel\Field), desenhado com os componentes padrão: cada tipo vira sempre
 * o mesmo componente, em qualquer tela (base: FieldInput do rodaro). `values` são os outros campos do formulário
 * (para o select2 dependente).
 */
const props = defineProps<{ field: FieldInfo; error?: string; values?: Record<string, unknown> }>();
const model = defineModel<unknown>();

const source = computed(() => (props.field.source ? optionsSource(props.field.source) : null));
const dependency = computed(() => props.field.depends_on ?? null);
const dependencyValue = computed(() => (dependency.value ? props.values?.[dependency.value.field] : undefined));
const params = computed(() => {
  if (!dependency.value) return {};
  const value = dependencyValue.value;

  return { [dependency.value.param]: Array.isArray(value) ? value : value === null || value === undefined || value === '' ? [] : [value] };
});
const waiting = computed(() => {
  if (!dependency.value) return undefined;
  const value = dependencyValue.value;
  const empty = value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0);

  return empty ? 'Preencha o campo anterior primeiro.' : undefined;
});

const text = computed({
  get: () => {
    if (model.value === null || model.value === undefined) return '';
    // Data e hora: a API manda o instante em UTC; o campo mostra a hora local da pessoa (ADR-033).
    if (props.field.type === 'datetime' && typeof model.value === 'string' && /[zZ]|[+-]\d{2}:?\d{2}$/.test(model.value)) return toLocalInput(model.value);

    return model.value as string | number;
  },
  set: (value: string | number | null | undefined) => (model.value = value),
});
const htmlType = computed(() => ({ email: 'email', date: 'date', datetime: 'datetime-local', number: 'number' })[props.field.type as string] ?? 'text');

function onFile(event: Event): void {
  const files = Array.from((event.target as HTMLInputElement).files ?? []);
  model.value = files[0] ?? null;
}
</script>

<template>
  <p v-if="field.type === 'note'" class="text-sm whitespace-pre-line text-secondary">{{ field.label }}</p>

  <label v-else-if="field.type === 'boolean'" class="flex items-start gap-2 pt-1 text-sm">
    <input v-model="model" type="checkbox" class="mt-0.5" :data-test="`field-${field.key}`" />
    <span>
      <span class="font-semibold">{{ field.label }}</span>
      <span v-if="field.help" class="block text-muted">{{ field.help }}</span>
      <span v-if="error" class="block text-danger">{{ error }}</span>
    </span>
  </label>

  <UiField
    v-else-if="['text', 'email', 'mask', 'date', 'datetime', 'number'].includes(field.type)"
    v-model="text"
    :label="field.label"
    :type="htmlType"
    :mask="field.mask"
    :required="field.required"
    :disabled="field.readonly"
    :error="error"
    :hint="field.help"
    :data-test="`field-${field.key}`"
  />

  <UiTextarea v-else-if="field.type === 'textarea'" v-model="model as string" :label="field.label" :rows="field.rows" :monospace="field.monospace" :required="field.required" :error="error" :hint="field.help" :data-test="`field-${field.key}`" />

  <UiFormGroup v-else v-slot="{ id, invalid }" :label="field.label" :required="field.required" :error="error" :hint="field.help">
    <UiMoneyInput v-if="field.type === 'money'" :id="id" v-model="model as number | null" :signed="field.signed" :invalid="invalid" :disabled="field.readonly" :data-test="`field-${field.key}`" />
    <UiRichText v-else-if="field.type === 'richtext'" :id="id" v-model="model as string" :invalid="invalid" :disabled="field.readonly" :data-test="`field-${field.key}`" />
    <UiIconPicker v-else-if="field.type === 'icon'" :id="id" v-model="model as string" :invalid="invalid" :disabled="field.readonly" />
    <UiSelect v-else-if="field.type === 'select'" :id="id" v-model="model" :options="field.options ?? []" :multiple="field.multiple" :invalid="invalid" :disabled="field.readonly" :data-test="`field-${field.key}`" />
    <UiSelect2
      v-else-if="field.type === 'select2' && source"
      :id="id"
      v-model="model"
      :search="source.search"
      :resolve="source.resolve"
      :params="params"
      :multiple="field.multiple"
      :invalid="invalid"
      :disabled="field.readonly"
      :waiting-text="waiting"
      :data-test="`field-${field.key}`"
    />
    <UiCheckboxGroups v-else-if="field.type === 'checkbox_groups'" :id="id" v-model="model as string[]" :groups="field.groups ?? []" :disabled="field.readonly" :data-test="`field-${field.key}`" />
    <input v-else-if="field.type === 'file'" :id="id" type="file" class="ui-control" :accept="field.accept" :data-test="`field-${field.key}`" @change="onFile" />
  </UiFormGroup>
</template>
