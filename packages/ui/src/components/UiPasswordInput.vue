<script setup lang="ts">
import { ref, useId } from 'vue';

/**
 * Campo de senha com mostrar/ocultar (base: PasswordInput do allux). Use `autocomplete="current-password"` no login e
 * `"new-password"` na troca, para o gerenciador de senhas do navegador funcionar.
 */
withDefaults(defineProps<{ label: string; error?: string; hint?: string; autocomplete?: string; required?: boolean }>(), {
  autocomplete: 'current-password',
  required: false,
});
const model = defineModel<string>({ default: '' });
const visible = ref(false);
const id = useId();
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-semibold">{{ label }}<span v-if="required" class="text-danger"> *</span></label>
    <div class="relative">
      <input
        :id="id"
        v-model="model"
        :type="visible ? 'text' : 'password'"
        :autocomplete="autocomplete"
        :required="required"
        :aria-invalid="error ? 'true' : undefined"
        class="block w-full rounded-md border bg-surface py-2.5 pr-11 pl-3 text-primary focus:border-action focus:outline-none"
        :class="error ? 'border-danger' : 'border-default'"
      />
      <button
        type="button"
        class="absolute inset-y-0 right-0 grid w-11 place-items-center text-muted hover:text-primary"
        :aria-label="visible ? 'Ocultar senha' : 'Mostrar senha'"
        :aria-pressed="visible"
        data-test="password-toggle"
        @click="visible = !visible"
      >
        <svg v-if="!visible" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" />
        </svg>
        <svg v-else viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94" /><path d="M9.9 4.24A9.12 9.12 0 0 1 12 5c6.5 0 10 7 10 7a18.6 18.6 0 0 1-2.16 3.19" /><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" /><line x1="2" y1="2" x2="22" y2="22" />
        </svg>
      </button>
    </div>
    <p v-if="error" class="mt-1.5 text-sm text-danger">{{ error }}</p>
    <p v-else-if="hint" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
  </div>
</template>
