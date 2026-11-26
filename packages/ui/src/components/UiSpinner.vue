<script setup lang="ts">
/** Carregando: o círculo girando, centralizado. */
</script>

<template>
  <div class="flex justify-center py-12" role="status" aria-label="Carregando">
    <svg class="size-6 animate-spin text-muted" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
      <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
    </svg>
  </div>
</template>
