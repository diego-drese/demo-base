<script setup lang="ts">
import { useRouter } from 'vue-router';

/**
 * O texto da ajuda (ADR-032): HTML do nosso Markdown, sem HTML cru e sem link perigoso (HelpController). Links do
 * sistema (/administracao/perfis) abrem aqui dentro, sem recarregar; `follow` avisa quem mostra (a gaveta fecha).
 */
defineProps<{ html: string }>();
const emit = defineEmits<{ follow: [] }>();
const router = useRouter();

function onClick(event: MouseEvent): void {
  const href = (event.target as HTMLElement).closest('a')?.getAttribute('href') ?? '';
  if (href.startsWith('/') && !href.startsWith('//')) {
    event.preventDefault();
    emit('follow');
    void router.push(href);
  }
}
</script>

<template>
  <div class="help-text" data-test="help-text" @click="onClick" v-html="html" />
</template>

<style scoped>
.help-text :deep(h1) { font-size: 1.35rem; font-weight: 800; margin: 0 0 0.5rem; }
.help-text :deep(h2) { font-size: 1.05rem; font-weight: 700; margin: 1.1rem 0 0.35rem; }
.help-text :deep(h3) { font-weight: 700; margin: 0.75rem 0 0.25rem; }
.help-text :deep(p) { margin: 0.4rem 0; line-height: 1.6; }
.help-text :deep(ul) { list-style: disc; padding-left: 1.25rem; margin: 0.4rem 0; }
.help-text :deep(ol) { list-style: decimal; padding-left: 1.25rem; margin: 0.4rem 0; }
.help-text :deep(li) { margin: 0.25rem 0; line-height: 1.55; }
.help-text :deep(a) { color: var(--action-primary); font-weight: 600; text-decoration: underline; }
.help-text :deep(strong) { font-weight: 700; }
.help-text :deep(code) { background: var(--bg-elevated); padding: 0 0.25rem; border-radius: 0.25rem; }
.help-text :deep(blockquote) { border-left: 3px solid var(--border-default); padding-left: 0.75rem; color: var(--text-secondary); }
</style>
