<script setup lang="ts">
import { useId } from 'vue';

/** Texto longo sem formatação (base: prospek). Para texto com negrito, listas e títulos, use o `UiRichText`. */
defineProps<{ label: string; error?: string; hint?: string; rows?: number; required?: boolean; placeholder?: string; /** Letra de código (Markdown). */ monospace?: boolean }>();
const model = defineModel<string | null>();
const id = useId();
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-semibold">{{ label }}<span v-if="required" class="text-danger"> *</span></label>
    <textarea
      :id="id"
      v-model="model"
      :rows="rows ?? 4"
      :required="required"
      :placeholder="placeholder"
      :aria-invalid="error ? 'true' : undefined"
      class="block w-full rounded-md border bg-surface px-3 py-2.5 text-primary placeholder:text-muted focus:border-action focus:outline-none"
      :class="[error ? 'border-danger' : 'border-default', monospace ? 'font-mono text-sm' : '']"
    />
    <p v-if="error" class="mt-1.5 text-sm text-danger">{{ error }}</p>
    <p v-else-if="hint" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
  </div>
</template>
