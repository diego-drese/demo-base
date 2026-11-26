<script setup lang="ts">
import UiButton from './UiButton.vue';

/** Rodapé da listagem: "1–25 de 120", tamanho da página e anterior/próxima (padrão das telas de listagem). */
withDefaults(defineProps<{ total: number; pages: number; sizes?: number[] }>(), { sizes: () => [25, 50, 100, 100000] });
const page = defineModel<number>('page', { required: true });
const pageSize = defineModel<number>('pageSize', { required: true });
</script>

<template>
  <div v-if="total" class="flex flex-wrap items-center justify-between gap-2 border-t border-default px-3 py-2 text-sm" data-test="pagination">
    <span class="text-xs text-muted">{{ (page - 1) * pageSize + 1 }}–{{ Math.min(page * pageSize, total) }} de {{ total }}</span>
    <span class="flex items-center gap-2">
      <label class="flex items-center gap-1 text-xs text-muted">Mostrar
        <select v-model.number="pageSize" class="ui-control w-auto py-1" aria-label="Itens por página"><option v-for="n in sizes" :key="n" :value="n">{{ n >= 100000 ? 'todas' : n }}</option></select>
      </label>
      <template v-if="pages > 1">
        <UiButton size="sm" variant="ghost" :disabled="page === 1" @click="page--">Anterior</UiButton>
        <span class="text-xs">{{ page }} / {{ pages }}</span>
        <UiButton size="sm" variant="ghost" :disabled="page === pages" @click="page++">Próxima</UiButton>
      </template>
    </span>
  </div>
</template>
