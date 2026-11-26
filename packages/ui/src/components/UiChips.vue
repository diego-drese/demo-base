<script setup lang="ts" generic="K extends string">
/** Filtro rápido em pílulas, com contagem (ex.: Todas 328 · Identificadas 219 · Não identificadas 109). */
defineProps<{ options: { key: K; label: string; count?: number }[] }>();
const model = defineModel<K>({ required: true });
</script>

<template>
  <div class="flex flex-wrap items-center gap-2 text-sm">
    <button v-for="o in options" :key="o.key" type="button" class="rounded-full border px-3 py-1"
      :class="model === o.key ? 'border-action bg-action text-on-action' : 'border-default hover:bg-elevated'"
      :data-test="`chip-${o.key}`" @click="model = o.key">
      {{ o.label }} <strong v-if="o.count !== undefined">{{ o.count }}</strong>
    </button>
  </div>
</template>
