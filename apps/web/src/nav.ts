/**
 * O menu do app da equipe vem da API (GET /me/menu, ADR-031): cada tela declara grupo, ícone e ordem no código
 * (Resource::icon(), o menu() do módulo, config/menu.php) e o super administrador ajusta em Plataforma → Menus.
 * Aqui fica só o que é do app:
 * - PLATFORM: a área da plataforma (super administrador, ADR-027): onde começa, o botão de voltar e a frase;
 * - SHORTCUTS: os atalhos do rodapé;
 * - DEV_NAV: as telas que só existem no ambiente de desenvolvimento.
 */
import type { NavGroup, NavItem } from '@demo-base/ui';

/**
 * Área da plataforma (super administrador, `system.panel`): o que é da instalação, não do negócio do cliente.
 * O projeto ajusta o botão de voltar (ex.: Prospek "Voltar para a empresa", seadv2 "Voltar ao escritório"). As telas
 * dela entram no menu sozinhas: todo endereço que começa com /plataforma vai para o menu da plataforma.
 */
export const PLATFORM = {
  /** Toda rota que começa com este endereço mostra o menu da plataforma. */
  prefix: '/plataforma',
  home: '/plataforma/saude',
  back: { label: 'Voltar para o sistema', to: '/' },
  note: 'Área da plataforma (super administrador): o que é da instalação, não do dia a dia do cliente.',
};

/** Atalhos no rodapé do menu do sistema: a entrada da plataforma, só para super administrador. */
export const SHORTCUTS: NavItem[] = [{ label: 'Plataforma', to: PLATFORM.home, icon: 'settings', permission: 'system.panel' }];

/** Só no ambiente de desenvolvimento (some do build de produção). */
export const DEV_NAV: NavGroup[] = import.meta.env.DEV ? [{ label: 'Desenvolvimento', icon: 'code', items: [{ label: 'Catálogo de componentes', to: '/dev/componentes', icon: 'grid' }] }] : [];
