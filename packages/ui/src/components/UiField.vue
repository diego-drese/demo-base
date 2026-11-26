<script setup lang="ts">
import { computed, useId } from 'vue';
import { applyMask, digits, documentProblem, type MaskName } from '../utils/masks';

/**
 * Campo de texto padrão: rótulo + campo + erro do servidor, acessível (base: UiField do seadv2).
 * Serve também para data (`type="date"`), data e hora (`type="datetime-local"`), e-mail, número.
 * Com `mask` (cpf, cnpj, cpf_cnpj, phone, cep) mostra formatado e o v-model recebe SÓ OS DÍGITOS; CPF/CNPJ com dígito
 * errado mostram o aviso antes de enviar (o servidor valida de novo).
 */
const props = withDefaults(
  defineProps<{
    label: string;
    type?: string;
    error?: string;
    hint?: string;
    autocomplete?: string;
    required?: boolean;
    disabled?: boolean;
    placeholder?: string;
    inputmode?: 'text' | 'email' | 'numeric' | 'decimal' | 'tel';
    mask?: MaskName;
    /** Não deixar o navegador/gerenciador de senhas preencher (ids, rótulos). */
    noAutofill?: boolean;
  }>(),
  { type: 'text', required: false, disabled: false, noAutofill: false },
);

const model = defineModel<string | number | null>();
const id = useId();

const shown = computed(() => (props.mask ? applyMask(model.value === null || model.value === undefined ? '' : String(model.value), props.mask) : model.value));
const problem = computed(() => (props.mask && !props.error ? documentProblem(String(model.value ?? ''), props.mask) : null));
const message = computed(() => props.error ?? problem.value ?? undefined);

function onInput(event: Event): void {
  const target = event.target as HTMLInputElement;
  if (props.mask) {
    model.value = digits(target.value);
    // Reescreve na hora o que aparece (máscara), mesmo se o modelo não mudou.
    target.value = applyMask(target.value, props.mask);
  } else {
    model.value = target.value;
  }
}
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-semibold">{{ label }}<span v-if="required" class="text-danger"> *</span></label>
    <input
      :id="id"
      :value="shown"
      :type="type"
      :autocomplete="noAutofill ? 'off' : autocomplete"
      :required="required"
      :disabled="disabled"
      :placeholder="placeholder"
      :inputmode="mask ? (mask === 'phone' ? 'tel' : 'numeric') : inputmode"
      :data-1p-ignore="noAutofill ? 'true' : undefined"
      :data-lpignore="noAutofill ? 'true' : undefined"
      :aria-invalid="message ? 'true' : undefined"
      :aria-describedby="message || hint ? `${id}-help` : undefined"
      class="block w-full rounded-md border bg-surface px-3 py-2.5 text-primary placeholder:text-muted focus:border-action focus:outline-none disabled:opacity-60"
      :class="message ? 'border-danger' : 'border-default'"
      @input="onInput"
    />
    <p v-if="message" :id="`${id}-help`" class="mt-1.5 text-sm text-danger">{{ message }}</p>
    <p v-else-if="hint" :id="`${id}-help`" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
  </div>
</template>
