<script setup lang="ts">
import { UiIcon } from '@demo-base/ui';
import { useSessionStore } from './session';

/** Os passos para instalar no iPhone/iPad (ADR-034; base: travacerca). Lá não há botão: é pelo Safari. */
const session = useSessionStore();
</script>

<template>
  <ol class="list-decimal space-y-1 pl-5 text-sm" data-test="ios-steps">
    <li>
      No <strong>Safari</strong>, toque em <strong>Compartilhar</strong>
      <UiIcon name="share" :size="4" class="inline align-text-bottom" />
      (embaixo, ou em cima no iPad).
    </li>
    <li>Escolha <strong>Adicionar à Tela de Início</strong> e toque em <strong>Adicionar</strong>.</li>
    <li>Abra o {{ session.productName }} pelo <strong>ícone novo</strong>. No iPhone, os avisos no celular só chegam assim.</li>
  </ol>
</template>
