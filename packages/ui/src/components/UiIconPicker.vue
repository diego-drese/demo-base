<script setup lang="ts">
import { computed, ref } from 'vue';
import { ICON_NAMES } from '../icons';
import UiIcon from './UiIcon.vue';

/** Escolher um ícone numa grade (ADR-031): a tela Plataforma → Menus. O valor é o nome (ex.: "truck"). */
defineProps<{ id?: string; invalid?: boolean; disabled?: boolean }>();
const model = defineModel<string | null>();
const filter = ref('');
const shown = computed(() => ICON_NAMES.filter((name) => name.includes(filter.value.trim().toLowerCase())));
</script>

<template>
  <div class="rounded-md border bg-surface p-2" :class="invalid ? 'border-danger' : 'border-default'" data-test="icon-picker">
    <div class="mb-2 flex items-center gap-2">
      <span class="inline-flex items-center gap-1.5 rounded-md bg-elevated px-2 py-1 text-sm font-semibold" data-test="icon-picker-current"><UiIcon :name="model" :size="4" />{{ model || '—' }}</span>
      <input :id="id" v-model="filter" type="search" placeholder="Filtrar ícones" class="min-w-0 flex-1 rounded-md border border-default bg-surface px-2 py-1 text-sm focus:border-action focus:outline-none" :disabled="disabled" />
    </div>
    <div class="grid max-h-48 grid-cols-6 gap-1 overflow-y-auto sm:grid-cols-10" role="listbox" aria-label="Ícones">
      <button
        v-for="name in shown"
        :key="name"
        type="button"
        role="option"
        :aria-selected="model === name"
        :title="name"
        :disabled="disabled"
        class="grid h-9 place-items-center rounded-md hover:bg-elevated"
        :class="model === name ? 'bg-action/15 text-action ring-1 ring-action' : 'text-secondary'"
        :data-test="`icon-${name}`"
        @click="model = name"
      >
        <UiIcon :name="name" />
      </button>
    </div>
  </div>
</template>
