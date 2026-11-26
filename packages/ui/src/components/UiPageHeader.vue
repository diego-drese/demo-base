<script setup lang="ts">
/** Título da tela, descrição e botões à direita (slot padrão). Slot `badges` ao lado do título. */
defineProps<{ title: string; description?: string }>();
</script>

<template>
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <div class="flex flex-wrap items-center gap-2">
        <h1 class="text-2xl font-extrabold tracking-tight">{{ title }}</h1>
        <!-- What the record is (Lead, Cliente, stage): next to its name, apart from the buttons. -->
        <slot name="badges" />
      </div>
      <p v-if="description" class="mt-1 text-secondary">{{ description }}</p>
    </div>
    <div v-if="$slots.default" class="flex flex-wrap items-center gap-2"><slot /></div>
  </div>
</template>
