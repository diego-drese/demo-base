<script setup lang="ts">
/** Estado vazio de uma lista ou área (base: prospek), com ação opcional no slot. */
defineProps<{ title: string; description?: string }>();
</script>

<template>
  <div class="flex flex-col items-center px-4 py-10 text-center">
    <div class="mb-3 grid size-11 place-items-center rounded-full bg-elevated text-muted" aria-hidden="true">
      <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h10" stroke-linecap="round" /></svg>
    </div>
    <p class="font-semibold">{{ title }}</p>
    <p v-if="description" class="mt-1 max-w-sm text-sm text-secondary">{{ description }}</p>
    <div v-if="$slots.default" class="mt-4"><slot /></div>
  </div>
</template>
