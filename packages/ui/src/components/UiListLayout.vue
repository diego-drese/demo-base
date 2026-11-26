<script setup lang="ts">
import UiDrawer from './UiDrawer.vue';

/**
 * Padrão das telas de listagem: a lista ocupa a largura toda e, quando algo é aberto, os
 * detalhes entram da direita num painel por cima da lista (`UiDrawer`: 95% da área de conteúdo, sai mais rápido; Esc,
 * clicar fora ou "Fechar detalhes" fecham → `close`). O conteúdo do painel vem no slot `panel` (os cards da tela).
 */
defineProps<{ open: boolean; title?: string; subtitle?: string }>();
const emit = defineEmits<{ close: [] }>();
</script>

<template>
  <div class="min-w-0"><slot /></div>
  <UiDrawer :open="open" :title="title" :subtitle="subtitle" bare @close="emit('close')">
    <slot name="panel" />
  </UiDrawer>
</template>
