<script setup lang="ts">
import { computed, ref } from 'vue';
import type { CheckboxGroup } from '../types';

/**
 * Vários itens marcados, organizados em grupos (ex.: as permissões de um perfil). Cada grupo tem "marcar o grupo todo"
 * (fica "meio marcado" quando só alguns estão) e mostra quantos estão marcados. Com muitos itens, a busca filtra.
 */
const props = withDefaults(defineProps<{ groups: CheckboxGroup[]; id?: string; disabled?: boolean; searchable?: boolean }>(), {
  id: undefined,
  disabled: false,
  searchable: true,
});
const model = defineModel<string[]>({ default: () => [] });
const term = ref('');

const total = computed(() => props.groups.reduce((sum, group) => sum + group.options.length, 0));
const visible = computed(() => {
  const search = term.value.trim().toLocaleLowerCase('pt-BR');
  if (search === '') return props.groups;

  return props.groups
    .map((group) => ({ ...group, options: group.options.filter((option) => `${group.label} ${option.label}`.toLocaleLowerCase('pt-BR').includes(search)) }))
    .filter((group) => group.options.length > 0);
});

const chosenIn = (group: CheckboxGroup) => group.options.filter((option) => model.value.includes(option.value)).length;

function toggle(value: string): void {
  model.value = model.value.includes(value) ? model.value.filter((one) => one !== value) : [...model.value, value];
}

function toggleGroup(group: CheckboxGroup): void {
  const values = group.options.map((option) => option.value);
  const all = values.every((value) => model.value.includes(value));
  model.value = all ? model.value.filter((value) => !values.includes(value)) : [...new Set([...model.value, ...values])];
}
</script>

<template>
  <div :id="id" class="space-y-3" data-test="checkbox-groups">
    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
      <span class="text-secondary" data-test="checkbox-count">{{ model.length }} de {{ total }} marcadas</span>
      <input v-if="searchable && total > 12" v-model="term" type="search" class="ui-control w-full sm:w-64" placeholder="Buscar" aria-label="Buscar" />
    </div>
    <fieldset v-for="group in visible" :key="group.label" class="rounded-md border border-default" :disabled="disabled" :data-test="`group-${group.label}`">
      <legend class="sr-only">{{ group.label }}</legend>
      <label class="flex items-center gap-2 border-b border-default bg-elevated px-3 py-2 text-sm font-semibold">
        <input
          type="checkbox"
          :checked="chosenIn(group) === group.options.length"
          :indeterminate.prop="chosenIn(group) > 0 && chosenIn(group) < group.options.length"
          :aria-label="`Marcar todas de ${group.label}`"
          data-test="group-toggle"
          @change="toggleGroup(group)"
        />
        <span class="flex-1">{{ group.label }}</span>
        <span class="text-xs font-normal text-muted">{{ chosenIn(group) }}/{{ group.options.length }}</span>
      </label>
      <div class="grid gap-x-4 gap-y-1.5 px-3 py-2 sm:grid-cols-2">
        <label v-for="option in group.options" :key="option.value" class="flex items-start gap-2 text-sm">
          <input type="checkbox" class="mt-0.5" :checked="model.includes(option.value)" :data-test="`option-${option.value}`" @change="toggle(option.value)" />
          <span>{{ option.label }} <code class="text-xs text-muted">{{ option.value }}</code></span>
        </label>
      </div>
    </fieldset>
    <p v-if="!visible.length" class="text-sm text-muted">Nada encontrado.</p>
  </div>
</template>
