<script setup lang="ts">
import type { AuditEntry } from '../types';
import { formatDateTime } from '../utils/dates';
import UiAvatar from './UiAvatar.vue';

/**
 * Histórico de um registro (base: AuditHistory/AuditChanges do seadv2): quem fez o quê e quando, com o antes → depois
 * de cada campo e os detalhes (aparelho, motivo...). Os textos já chegam prontos da API (/audit/history/...).
 * Na ficha de uma tela Resource ele aparece sozinho para o super administrador; aqui é só a apresentação.
 *
 *   <UiAuditHistory :entries="entries" />
 */
withDefaults(defineProps<{ entries: AuditEntry[]; empty?: string }>(), { empty: 'Nada registrado ainda.' });
</script>

<template>
  <ol class="space-y-3" data-test="audit-history">
    <li v-for="entry in entries" :key="entry.id" class="rounded-lg border border-default p-3" data-test="audit-entry">
      <p class="flex flex-wrap items-center gap-2 text-sm">
        <UiAvatar :name="entry.actor" size="sm" />
        <strong>{{ entry.actor }}</strong>
        <span>{{ entry.action }}</span>
        <span class="text-xs text-muted">· {{ formatDateTime(entry.when) }}</span>
      </p>
      <table v-if="entry.changes.length" class="mt-2 w-full text-xs">
        <thead>
          <tr class="text-left text-muted">
            <th class="py-1 pr-2 font-normal">Campo</th>
            <th class="py-1 pr-2 font-normal">Antes</th>
            <th class="py-1 font-normal">Depois</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border-default)]">
          <tr v-for="change in entry.changes" :key="change.field" class="align-top">
            <td class="py-1 pr-2 text-secondary">{{ change.field }}</td>
            <td class="py-1 pr-2 break-words text-muted">
              <span :class="{ 'line-through': change.before !== '—' }">{{ change.before }}</span>
            </td>
            <td class="py-1 font-semibold break-words">{{ change.after }}</td>
          </tr>
        </tbody>
      </table>
      <dl v-if="entry.details.length" class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 text-xs">
        <template v-for="detail in entry.details" :key="detail.label">
          <dt class="text-secondary">{{ detail.label }}</dt>
          <dd class="break-words">{{ detail.value }}</dd>
        </template>
      </dl>
    </li>
    <li v-if="!entries.length" class="text-sm text-secondary">{{ empty }}</li>
  </ol>
</template>
