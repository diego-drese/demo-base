<script lang="ts">
/** Painéis abertos, do de baixo para o de cima: Esc fecha só o de cima. */
const openDrawers: symbol[] = [];
</script>

<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from 'vue';

/**
 * Painel de detalhes que entra da direita por cima da listagem: ocupa 95% da área de
 * conteúdo, e os 5% da esquerda continuam mostrando a lista por baixo (clicar ali também fecha). Entra devagar, sai mais
 * rápido. Esc fecha (só o de cima). **Empilhável** até 3 níveis (`level`): o de cima é um pouco mais estreito, e o de baixo
 * continua aparecendo (ex.: o processo aberto por cima da demanda). No celular, ocupa 95% da tela.
 */
const props = withDefaults(defineProps<{ open: boolean; title?: string; subtitle?: string; /** Sem cabeçalho próprio: o conteúdo (cards) traz o título; o botão de fechar fica no canto. */ bare?: boolean; level?: 1 | 2 | 3 }>(), { level: 1 });
const emit = defineEmits<{ close: [] }>();
const me = Symbol('drawer');

const width = computed(() => ({
  1: 'w-[95vw] lg:w-[calc((100vw_-_18rem)*0.95)] 2xl:w-[calc((100vw_-_20rem)*0.95)]',
  2: 'w-[90vw] lg:w-[calc((100vw_-_18rem)*0.88)] 2xl:w-[calc((100vw_-_20rem)*0.88)]',
  3: 'w-[85vw] lg:w-[calc((100vw_-_18rem)*0.81)] 2xl:w-[calc((100vw_-_20rem)*0.81)]',
})[props.level]);
const layer = computed(() => ({ 1: ['z-40', 'z-50'], 2: ['z-[60]', 'z-[70]'], 3: ['z-[80]', 'z-[90]'] })[props.level]);

function onKey(e: KeyboardEvent): void {
  if (e.key === 'Escape' && props.open && openDrawers[openDrawers.length - 1] === me) {
    e.stopPropagation();
    emit('close');
  }
}
function release(): void {
  const i = openDrawers.indexOf(me);
  if (i >= 0) openDrawers.splice(i, 1);
  window.removeEventListener('keydown', onKey);
}
watch(() => props.open, (open) => {
  if (open) {
    openDrawers.push(me);
    window.addEventListener('keydown', onKey);
  } else release();
}, { immediate: true });
onBeforeUnmount(release);
</script>

<template>
  <Teleport to="body">
    <Transition enter-active-class="transition-opacity duration-300" leave-active-class="transition-opacity duration-150" enter-from-class="opacity-0" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 bg-black/10" :class="layer[0]" aria-hidden="true" data-test="drawer-backdrop" @click="emit('close')" />
    </Transition>
    <Transition
      enter-active-class="transition-transform duration-300 ease-out"
      leave-active-class="transition-transform duration-150 ease-in"
      enter-from-class="translate-x-full"
      leave-to-class="translate-x-full"
    >
      <section
        v-if="open"
        class="fixed inset-y-0 right-0 flex flex-col border-l border-default bg-surface shadow-2xl" :class="[width, layer[1]]"
        role="dialog"
        aria-modal="true"
        :aria-label="title ?? 'Detalhes'"
        data-test="drawer"
      >
        <header v-if="!bare || title" class="flex items-start gap-3 border-b border-default px-4 py-3 sm:px-6">
          <div class="min-w-0 flex-1">
            <h2 class="truncate text-lg font-semibold">{{ title }}</h2>
            <p v-if="subtitle" class="truncate text-sm text-secondary">{{ subtitle }}</p>
          </div>
          <button type="button" class="shrink-0 rounded-md border border-default px-3 py-1.5 text-sm hover:bg-elevated" data-test="drawer-close" @click="emit('close')">Fechar detalhes ✕</button>
        </header>
        <button v-if="bare && !title" type="button" class="absolute top-3 right-4 z-10 rounded-md border border-default bg-surface px-3 py-1.5 text-sm hover:bg-elevated sm:right-6" data-test="drawer-close" @click="emit('close')">Fechar detalhes ✕</button>
        <div class="drawer-body min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6" :class="bare && !title ? 'pt-14' : ''">
          <slot />
        </div>
      </section>
    </Transition>
  </Teleport>
</template>

<style scoped>
/* Cards dentro do painel não precisam de moldura: o painel já é a moldura. */
.drawer-body :deep(> section.rounded-lg) { border: 0; border-radius: 0; }
.drawer-body :deep(> section.rounded-lg > header) { padding-left: 0; padding-right: 0; }
.drawer-body :deep(> section.rounded-lg > div) { padding-left: 0; padding-right: 0; }
.drawer-body :deep(> section.rounded-lg + section.rounded-lg) { border-top: 1px solid var(--border-default); margin-top: 1rem; }
</style>
