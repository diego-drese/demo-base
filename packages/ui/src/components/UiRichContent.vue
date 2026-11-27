<script setup lang="ts">
/**
 * Mostra um texto formatado que veio da API (ex.: um termo publicado), com a mesma tipografia do UiRichText.
 * Só para HTML que o servidor já limpou (SafeHtml: só formatação, sem atributos, links ou scripts). Nunca passe aqui
 * algo digitado e ainda não salvo.
 */
defineProps<{ html: string }>();
</script>

<template>
  <div class="rich-text text-sm leading-relaxed" data-test="rich-content" v-html="html" />
</template>

<style scoped>
.rich-text :deep(h1) { font-size: 1.4rem; font-weight: 800; margin: 1rem 0 0.35rem; }
.rich-text :deep(h2) { font-size: 1.25rem; font-weight: 700; margin: 1rem 0 0.25rem; }
.rich-text :deep(h3) { font-size: 1.05rem; font-weight: 700; margin: 0.75rem 0 0.25rem; }
.rich-text :deep(p) { margin: 0.5rem 0; }
.rich-text :deep(ul) { list-style: disc; padding-left: 1.5rem; }
.rich-text :deep(ol) { list-style: decimal; padding-left: 1.5rem; }
.rich-text :deep(blockquote) { border-left: 3px solid var(--border-default); padding-left: 0.75rem; color: var(--text-secondary); }
.rich-text :deep(hr) { margin: 0.75rem 0; border-color: var(--border-default); }
</style>
