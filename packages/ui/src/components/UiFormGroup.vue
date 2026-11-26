<script setup lang="ts">
import { useId } from 'vue';

/**
 * Rótulo + erro + dica em volta de qualquer controle que não seja o `UiField` (select, select2, editor, moeda...).
 * O slot recebe o `id` para ligar o rótulo ao controle:
 *
 *   <UiFormGroup label="Cidade" :error="form.error('city_id')" v-slot="{ id }">
 *     <UiSelect2 :id="id" v-model="form.data.city_id" ... />
 *   </UiFormGroup>
 */
defineProps<{ label: string; error?: string; hint?: string; required?: boolean }>();
const id = useId();
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-semibold">{{ label }}<span v-if="required" class="text-danger"> *</span></label>
    <slot :id="id" :invalid="!!error" />
    <p v-if="error" class="mt-1.5 text-sm text-danger" role="alert">{{ error }}</p>
    <p v-else-if="hint" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
  </div>
</template>
