<script setup lang="ts">
import { inject } from 'vue';
import { SCREEN_HELP } from '../help';
import UiIcon from './UiIcon.vue';

/**
 * Título da tela, descrição e botões à direita (slot padrão). Slot `badges` ao lado do título.
 * Quando o app fornece a ajuda da tela (SCREEN_HELP) e esta tela tem uma, aparece o "?" ao lado do título (ADR-032).
 */
defineProps<{ title: string; description?: string }>();
const help = inject(SCREEN_HELP, null);
</script>

<template>
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-2xl font-extrabold tracking-tight">{{ title }}</h1>
        <button
          v-if="help?.key.value"
          type="button"
          class="inline-grid size-8 place-items-center rounded-full text-secondary hover:bg-elevated hover:text-action"
          title="Para que serve esta tela e como usar"
          aria-label="Ajuda desta tela"
          data-test="screen-help"
          @click="help.open()"
        >
          <UiIcon name="help" />
        </button>
        <!-- What the record is (Lead, Cliente, stage): next to its name, apart from the buttons. -->
        <slot name="badges" />
      </div>
      <p v-if="description" class="mt-1 text-secondary">{{ description }}</p>
    </div>
    <div v-if="$slots.default" class="flex flex-wrap items-center gap-2"><slot /></div>
  </div>
</template>
