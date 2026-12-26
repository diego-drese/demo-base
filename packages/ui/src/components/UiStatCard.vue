<script setup lang="ts">
import { computed } from 'vue';
import type { RouteLocationRaw } from 'vue-router';
import type { Tone } from '../types';

/**
 * Um número que pede atenção, com atalho para a lista de quem é (base: UiStatCard do rodaro). O link leva os filtros na
 * URL, então clicar abre a lista já filtrada. Com `count` 0 o cartão fica neutro. O tamanho do valor acompanha a largura
 * do cartão, para um valor em dinheiro não ser cortado.
 */
const props = withDefaults(
  defineProps<{
    count: number;
    label: string;
    tone?: Tone;
    to?: RouteLocationRaw | null;
    hint?: string;
    /** Mostrado no lugar do número (ex.: "R$ 1.234,00"); o número continua decidindo a cor. */
    display?: string;
  }>(),
  { tone: 'neutral', to: null, hint: undefined, display: undefined },
);

const tones = {
  danger: 'border-danger/30 bg-danger/5',
  warning: 'border-warning/30 bg-warning/5',
  info: 'border-info/30 bg-info/5',
  success: 'border-success/30 bg-success/5',
  neutral: 'finish-surface border-default bg-surface',
} as const;
const numbers = { danger: 'text-danger', warning: 'text-warning', info: 'text-info', success: 'text-success', neutral: 'text-primary' } as const;
const tone = computed(() => (props.count > 0 ? props.tone : 'neutral'));
</script>

<template>
  <component
    :is="to ? 'RouterLink' : 'div'"
    :to="to ?? undefined"
    class="@container block rounded-lg border p-5 transition"
    :class="[tones[tone], to ? 'hover:shadow-sm' : '']"
    :aria-label="`${display ?? count} — ${label}${to ? ': ver a lista' : ''}`"
    data-test="stat-card"
  >
    <!-- O valor diminui com a largura do cartão (não com a da tela): "R$ 158.500,00" cabe inteiro num cartão estreito. -->
    <p class="text-xl leading-9 font-extrabold tracking-tight whitespace-nowrap tabular-nums @[13.5rem]:text-2xl @[13.5rem]:leading-9 @[17rem]:text-3xl @[17rem]:leading-9" :class="numbers[tone]">{{ display ?? count.toLocaleString('pt-BR') }}</p>
    <p class="mt-1 text-sm font-semibold text-primary">{{ label }}</p>
    <p v-if="hint" class="mt-1 text-xs text-muted">{{ hint }}</p>
    <p v-if="to && count > 0" class="mt-2 text-xs font-semibold text-action">Ver a lista →</p>
  </component>
</template>
