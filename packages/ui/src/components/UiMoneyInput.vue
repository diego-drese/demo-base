<script setup lang="ts">
import { computed } from 'vue';
import { centsToInput, toCents, typeMoney } from '../utils/money';

/**
 * Moeda (R$). O v-model é em CENTAVOS (inteiro), como a API e o banco guardam (ADR-012). Digita-se como em app de banco:
 * os números entram pelos centavos ("123456" → 1.234,56). Com `signed`, "-" no começo deixa negativo.
 * Base: campo `money` do rodaro + utils/money do prospek. Use dentro de um `UiFormGroup`.
 */
const props = withDefaults(defineProps<{ id?: string; signed?: boolean; invalid?: boolean; disabled?: boolean; placeholder?: string }>(), {
  signed: false,
  invalid: false,
  disabled: false,
  placeholder: '0,00',
});
const model = defineModel<number | null>({ default: null });
const shown = computed(() => centsToInput(model.value));

function onInput(event: Event): void {
  const target = event.target as HTMLInputElement;
  const typed = typeMoney(target.value, props.signed);
  target.value = typed;
  model.value = toCents(typed);
}
</script>

<template>
  <div class="relative">
    <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">R$</span>
    <input
      :id="id"
      :value="shown"
      inputmode="numeric"
      autocomplete="off"
      :placeholder="placeholder"
      :disabled="disabled"
      :aria-invalid="invalid ? 'true' : undefined"
      class="block w-full rounded-md border bg-surface py-2.5 pr-3 pl-10 text-right text-primary tabular-nums focus:border-action focus:outline-none disabled:opacity-60"
      :class="invalid ? 'border-danger' : 'border-default'"
      data-test="money-input"
      @input="onInput"
    />
  </div>
</template>
