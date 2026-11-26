<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import type { NavGroup, NavItem } from '../types';
import UiAvatar from './UiAvatar.vue';
import UiBrandLogo from './UiBrandLogo.vue';

/**
 * A moldura das telas de quem está logado (base: AppShell do seadv2/rodaro): menu lateral com grupos, cabeçalho no
 * celular e a pessoa no rodapé do menu. Item com `permission` só aparece para quem tem (`can`); a API barra de novo.
 * O menu de cada app fica no `nav.ts` do app; a moldura não sabe de regra nenhuma.
 *
 * Duas áreas com menu próprio (base: seadv2, ADR-027): a do sistema e a da plataforma (super administrador). O app passa
 * o menu da área em que está, e a moldura mostra:
 * - `back`: o botão de voltar no topo do menu (ex.: "Voltar para o sistema", "Voltar ao escritório");
 * - `note`: uma frase sob o botão, dizendo onde a pessoa está;
 * - `shortcuts`: atalhos no rodapé, acima da pessoa (ex.: "Plataforma", só para quem tem a permissão).
 */
const props = withDefaults(
  defineProps<{
    productName: string;
    nav: NavGroup[];
    can?: (permission: string) => boolean;
    userName?: string | null;
    userPhoto?: string | null;
    /** Endereço do "meu perfil" (o nome da pessoa no rodapé leva para lá). */
    profileTo?: string;
    back?: { label: string; to: string } | null;
    note?: string | null;
    shortcuts?: NavItem[];
    /** A logo da instalação (Administração → Aparência); sem ela, o símbolo + o nome. */
    logo?: string | null;
  }>(),
  { can: () => true, userName: null, userPhoto: null, profileTo: '/perfil', back: null, note: null, shortcuts: () => [], logo: null },
);
const emit = defineEmits<{ logout: [] }>();
const route = useRoute();
const open = ref(false);

watch(() => route.fullPath, () => (open.value = false));

const groups = computed(() =>
  props.nav
    .map((group) => ({ ...group, items: group.items.filter((item) => !item.permission || props.can(item.permission)) }))
    .filter((group) => group.items.length > 0),
);

const visibleShortcuts = computed(() => props.shortcuts.filter((item) => !item.permission || props.can(item.permission)));

/** Só um item marcado: o link mais específico que bate com o endereço. */
const activeTo = computed(() => {
  const links = groups.value.flatMap((group) => group.items.map((item) => item.to));
  const matches = links.filter((to) => route.path === to || (to !== '/' && route.path.startsWith(`${to}/`)));

  return matches.sort((a, b) => b.length - a.length)[0] ?? null;
});
</script>

<template>
  <div class="min-h-dvh lg:flex">
    <header class="sticky top-0 z-20 flex items-center justify-between border-b border-default bg-surface px-4 py-3 lg:hidden" data-print-hide>
      <RouterLink to="/" class="text-lg"><UiBrandLogo :name="productName" :image="logo" /></RouterLink>
      <button type="button" class="rounded-md p-2 hover:bg-elevated" :aria-expanded="open" aria-label="Abrir menu" data-test="menu-toggle" @click="open = !open">
        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" /></svg>
      </button>
    </header>

    <div v-if="open" class="fixed inset-0 z-30 bg-primary/30 lg:hidden" @click="open = false" />

    <aside
      data-print-hide
      class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col border-r border-default bg-surface transition-transform lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 2xl:w-72"
      :class="open ? 'translate-x-0' : '-translate-x-full'"
    >
      <RouterLink to="/" class="px-5 pt-5 pb-4 text-xl"><UiBrandLogo :name="productName" :image="logo" /></RouterLink>

      <nav class="flex-1 overflow-y-auto px-3 pb-4" aria-label="Menu" data-test="nav">
        <RouterLink v-if="back" :to="back.to" class="mb-2 flex items-center gap-2 rounded-md bg-action px-3 py-2 text-sm font-semibold text-on-action hover:brightness-110" data-test="nav-back">
          <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
          {{ back.label }}
        </RouterLink>
        <p v-if="note" class="mb-3 rounded-md bg-elevated px-3 py-2 text-xs text-secondary" data-test="nav-note">{{ note }}</p>
        <div v-for="group in groups" :key="group.label" class="mt-3 first:mt-0">
          <p class="px-3 pb-1 text-xs font-semibold tracking-wide text-muted uppercase">{{ group.label }}</p>
          <RouterLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            class="block rounded-md px-3 py-1.5 text-sm font-semibold hover:bg-elevated hover:text-primary"
            :class="item.to === activeTo ? 'bg-action/10 text-action' : 'text-secondary'"
            :aria-current="item.to === activeTo ? 'page' : undefined"
            :data-test="`nav-${item.to}`"
          >
            {{ item.label }}
          </RouterLink>
        </div>
      </nav>

      <div v-if="visibleShortcuts.length" class="border-t border-default px-3 pt-3">
        <RouterLink
          v-for="item in visibleShortcuts"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-semibold text-secondary hover:bg-elevated hover:text-primary"
          :data-test="`shortcut-${item.to}`"
        >
          <svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" /><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" /></svg>
          {{ item.label }}
        </RouterLink>
      </div>

      <div v-if="userName" class="flex items-center gap-2 border-t border-default p-3">
        <RouterLink :to="profileTo" class="flex min-w-0 flex-1 items-center gap-3 rounded-md px-2 py-2 hover:bg-elevated" data-test="profile-link">
          <UiAvatar :name="userName" :src="userPhoto" />
          <span class="truncate text-sm font-semibold">{{ userName }}</span>
        </RouterLink>
        <button type="button" class="rounded-md px-2 py-2 text-sm text-secondary hover:bg-elevated hover:text-primary" data-test="logout" @click="emit('logout')">Sair</button>
      </div>
    </aside>

    <main class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
      <slot />
    </main>
  </div>
</template>
