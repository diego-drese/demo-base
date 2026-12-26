<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import type { NavGroup, NavItem } from '../types';
import UiAvatar from './UiAvatar.vue';
import UiBrandLogo from './UiBrandLogo.vue';
import UiIcon from './UiIcon.vue';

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
 *
 * No rodapé, abaixo da pessoa: "Sair" e, com `theme`, o botão do tema (base: rodaro), que emite o próximo.
 *
 * Ícones (ADR-031): cada grupo e cada item podem ter `icon` (src/icons.ts). No computador, o botão "Recolher menu"
 * deixa só os ícones (o nome aparece ao passar o mouse); a escolha fica guardada neste navegador.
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
    /** Segunda linha sob o nome (ex.: o perfil da pessoa). */
    userSubtitle?: string | null;
    /** O tema da pessoa: com ele, aparece o botão que alterna Automático → Claro → Escuro (emite `theme`). */
    theme?: 'auto' | 'light' | 'dark' | null;
    /** O sino: número de não lidas e o endereço da central de notificações (ADR-029). */
    bell?: { count: number; to: string } | null;
  }>(),
  { can: () => true, userName: null, userPhoto: null, profileTo: '/perfil', back: null, note: null, shortcuts: () => [], logo: null, userSubtitle: null, theme: null, bell: null },
);
const emit = defineEmits<{ logout: []; theme: [choice: 'auto' | 'light' | 'dark'] }>();
const THEME_LABELS = { auto: 'Automático', light: 'Claro', dark: 'Escuro' } as const;
const themeLabel = computed(() => THEME_LABELS[props.theme ?? 'auto']);
const NEXT_THEME = { auto: 'light', light: 'dark', dark: 'auto' } as const;
const nextTheme = computed(() => NEXT_THEME[props.theme ?? 'auto']);
const route = useRoute();
const open = ref(false);

const COLLAPSED_KEY = 'demo-base.menu-collapsed';
function readCollapsed(): boolean {
  try {
    return localStorage.getItem(COLLAPSED_KEY) === '1';
  } catch {
    return false;
  }
}
const collapsed = ref(readCollapsed());
function toggleCollapsed(): void {
  collapsed.value = !collapsed.value;
  try {
    localStorage.setItem(COLLAPSED_KEY, collapsed.value ? '1' : '0');
  } catch {
    // sem armazenamento (aba anônima): vale só nesta tela
  }
}
/** Some no computador quando o menu está recolhido (no celular o menu abre sempre inteiro). */
const hideWhenCollapsed = computed(() => (collapsed.value ? 'lg:sr-only' : ''));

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
      <div class="flex items-center gap-1">
      <RouterLink
        v-if="bell"
        :to="bell.to"
        class="relative inline-grid size-9 shrink-0 place-items-center rounded-md text-secondary hover:bg-elevated hover:text-primary"
        :aria-label="bell.count ? `Notificações: ${bell.count} não lida(s)` : 'Notificações'"
        data-test="bell-mobile"
      >
        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0" /></svg>
        <span v-if="bell.count" class="absolute -top-0.5 -right-0.5 min-w-5 rounded-full bg-danger px-1 text-center text-[0.65rem] leading-5 font-bold text-white tabular-nums" data-test="bell-count-mobile">{{ bell.count > 99 ? '99+' : bell.count }}</span>
      </RouterLink>
            <button type="button" class="rounded-md p-2 hover:bg-elevated" :aria-expanded="open" aria-label="Abrir menu" data-test="menu-toggle" @click="open = !open">
        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" /></svg>
      </button>
      </div>
    </header>

    <div v-if="open" class="fixed inset-0 z-30 bg-primary/30 lg:hidden" @click="open = false" />

    <aside
      data-print-hide
      class="finish-rail fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col border-r border-default bg-surface transition-transform lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0"
      :class="[open ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-16' : '2xl:w-72']"
      :data-collapsed="collapsed ? 'true' : undefined"
    >
      <div class="flex items-center justify-between gap-2 pt-5 pb-4" :class="collapsed ? 'px-5 lg:flex-col lg:px-2' : 'px-5'">
        <RouterLink to="/" class="flex min-w-0 text-base" :class="collapsed ? 'lg:hidden' : ''"><UiBrandLogo :name="productName" :image="logo" /></RouterLink>
        <button
          type="button"
          class="hidden size-9 shrink-0 place-items-center rounded-md text-secondary hover:bg-elevated hover:text-primary lg:inline-grid"
          :aria-label="collapsed ? 'Abrir o menu' : 'Recolher o menu'"
          :title="collapsed ? 'Abrir o menu' : 'Recolher o menu'"
          :aria-pressed="collapsed"
          data-test="menu-collapse"
          @click="toggleCollapsed"
        >
          <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path :d="collapsed ? 'M4 4h16v16H4zM9 4v16M13 10l2 2-2 2' : 'M4 4h16v16H4zM9 4v16M16 10l-2 2 2 2'" />
          </svg>
        </button>
        <RouterLink
        v-if="bell"
        :to="bell.to"
        class="relative inline-grid size-9 shrink-0 place-items-center rounded-md text-secondary hover:bg-elevated hover:text-primary"
        :aria-label="bell.count ? `Notificações: ${bell.count} não lida(s)` : 'Notificações'"
        data-test="bell"
      >
        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0" /></svg>
        <span v-if="bell.count" class="absolute -top-0.5 -right-0.5 min-w-5 rounded-full bg-danger px-1 text-center text-[0.65rem] leading-5 font-bold text-white tabular-nums" data-test="bell-count">{{ bell.count > 99 ? '99+' : bell.count }}</span>
      </RouterLink>
      </div>

      <nav class="flex-1 overflow-y-auto pb-4" :class="collapsed ? 'px-3 lg:px-2' : 'px-3'" aria-label="Menu" data-test="nav">
        <RouterLink v-if="back" :to="back.to" :title="back.label" class="finish-action mb-2 flex items-center gap-2 rounded-md bg-action px-3 py-2 text-sm font-semibold text-on-action hover:brightness-110" data-test="nav-back">
          <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
          <span :class="hideWhenCollapsed">{{ back.label }}</span>
        </RouterLink>
        <p v-if="note" class="mb-3 rounded-md bg-elevated px-3 py-2 text-xs text-secondary" :class="collapsed ? 'lg:hidden' : ''" data-test="nav-note">{{ note }}</p>
        <div v-for="group in groups" :key="group.label" class="mt-3 first:mt-0" :data-test="`nav-group-${group.label}`">
          <p class="flex items-center gap-2 px-3 pb-1 text-xs font-semibold tracking-wide text-muted uppercase" :class="collapsed ? 'lg:hidden' : ''">
            <UiIcon v-if="group.icon" :name="group.icon" :size="4" />{{ group.label }}
          </p>
          <hr v-if="collapsed" class="mx-1 mb-1 hidden border-default lg:block" />
          <RouterLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            :title="collapsed ? item.label : undefined"
            class="flex items-center gap-3 rounded-md px-3 py-1.5 text-sm font-semibold hover:bg-elevated hover:text-primary"
            :class="[item.to === activeTo ? 'finish-current bg-action/10 text-action' : 'text-secondary', collapsed ? 'lg:justify-center lg:px-0 lg:py-2' : '']"
            :aria-current="item.to === activeTo ? 'page' : undefined"
            :data-test="`nav-${item.to}`"
          >
            <UiIcon v-if="item.icon" :name="item.icon" :size="5" />
            <span class="min-w-0 truncate" :class="hideWhenCollapsed">{{ item.label }}</span>
          </RouterLink>
        </div>
      </nav>

      <!-- Rodapé (como no rodaro): atalhos, a pessoa e, abaixo, Sair e o tema. Tudo na mesma coluna de ícones. -->
      <div v-if="userName || visibleShortcuts.length" class="space-y-1 border-t border-default p-3" data-test="shell-footer">
        <RouterLink
          v-for="item in visibleShortcuts"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-semibold text-secondary hover:bg-elevated hover:text-primary"
          :title="collapsed ? item.label : undefined"
          :data-test="`shortcut-${item.to}`"
        >
          <span class="flex size-8 shrink-0 items-center justify-center" aria-hidden="true">
            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" /><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" /></svg>
          </span>
          <span :class="hideWhenCollapsed">{{ item.label }}</span>
        </RouterLink>

        <template v-if="userName">
          <RouterLink :to="profileTo" :title="collapsed ? userName : undefined" class="flex items-center gap-3 rounded-md px-3 py-2 hover:bg-elevated" data-test="profile-link">
            <UiAvatar :name="userName" :src="userPhoto" />
            <span class="min-w-0" :class="hideWhenCollapsed">
              <span class="block truncate text-sm font-semibold">{{ userName }}</span>
              <span v-if="userSubtitle" class="block truncate text-xs text-muted" data-test="user-subtitle">{{ userSubtitle }}</span>
            </span>
          </RouterLink>
          <div class="flex gap-1" :class="collapsed ? 'lg:flex-col' : ''">
            <button type="button" class="flex-1 rounded-md px-3 py-2 text-left text-sm font-semibold text-secondary hover:bg-elevated hover:text-primary" data-test="logout" title="Sair" @click="emit('logout')">
              <svg v-if="collapsed" viewBox="0 0 24 24" class="hidden size-4 lg:block" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" /></svg>
              <span :class="hideWhenCollapsed">Sair</span>
            </button>
            <button
              v-if="theme"
              type="button"
              class="flex items-center gap-1.5 rounded-md px-3 py-2 text-xs font-semibold text-secondary hover:bg-elevated hover:text-primary"
              :title="`Tema: ${themeLabel} (clique para trocar)`"
              :aria-label="`Tema: ${themeLabel}. Trocar tema`"
              data-test="theme-toggle"
              @click="emit('theme', nextTheme)"
            >
              <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path v-if="theme === 'dark'" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8" />
                <path v-else-if="theme === 'light'" d="M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4" />
                <path v-else d="M12 21a9 9 0 1 0 0-18v18" />
              </svg>
              <span :class="hideWhenCollapsed">{{ themeLabel }}</span>
            </button>
          </div>
        </template>
      </div>
    </aside>

    <main class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
      <slot />
    </main>
  </div>
</template>
