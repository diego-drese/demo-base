<script setup lang="ts">
/** Cartão com título, descrição e ações no cabeçalho (slot `actions`). É o bloco básico das telas. */
defineProps<{ title?: string; description?: string }>();
</script>

<template>
  <section class="finish-surface rounded-lg border border-default bg-surface">
    <header v-if="title || $slots.actions" class="flex flex-wrap items-start justify-between gap-3 border-b border-default px-5 py-4">
      <div>
        <h2 v-if="title" class="font-bold">{{ title }}</h2>
        <p v-if="description" class="mt-0.5 text-sm text-secondary">{{ description }}</p>
      </div>
      <slot name="actions" />
    </header>
    <div class="px-5 py-4">
      <slot />
    </div>
  </section>
</template>
