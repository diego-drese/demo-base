/**
 * Os menus do app da equipe (ADR-027, como no seadv2). Item com `permission` só aparece para quem tem (a API barra de
 * novo). As telas de lista/cadastro (screens.ts) entram aqui pelo grupo que o projeto escolher.
 * - NAV: o menu do sistema (o dia a dia do cliente).
 * - PLATFORM: a área da plataforma, só do super administrador, com menu próprio e o botão de voltar.
 */
import type { NavGroup, NavItem } from '@demo-base/ui';

export const NAV: NavGroup[] = [
  { label: 'Geral', items: [{ label: 'Início', to: '/' }] },
  // [exemplo:inicio]
  {
    label: 'Cadastros',
    items: [
      { label: 'Contatos', to: '/cadastros/contatos', permission: 'example.contacts.view' },
      { label: 'Painel de contatos', to: '/cadastros/painel-de-contatos', permission: 'example.contacts.view' },
    ],
  },
  // [exemplo:fim]
  {
    label: 'Administração',
    items: [
      { label: 'Usuários', to: '/administracao/usuarios', permission: 'users.view' },
      { label: 'Perfis', to: '/administracao/perfis', permission: 'roles.view' },
      { label: 'Clientes do portal', to: '/administracao/clientes-do-portal', permission: 'portal_users.view' },
      // Só super administrador (ADR-028): a identidade é da instalação.
      { label: 'Aparência', to: '/administracao/aparencia', permission: 'system.panel' },
    ],
  },
  ...(import.meta.env.DEV ? [{ label: 'Desenvolvimento', items: [{ label: 'Catálogo de componentes', to: '/dev/componentes' }] }] : []),
];

/**
 * Área da plataforma (super administrador, `system.panel`): o que é da instalação, não do negócio do cliente.
 * O projeto ajusta o botão de voltar (ex.: Prospek "Voltar para a empresa", seadv2 "Voltar ao escritório") e acrescenta
 * as telas dele aqui (cada uma em /plataforma/...).
 */
export const PLATFORM = {
  /** Toda rota que começa com este endereço mostra o menu da plataforma. */
  prefix: '/plataforma',
  home: '/plataforma/saude',
  back: { label: 'Voltar para o sistema', to: '/' },
  note: 'Área da plataforma (super administrador): o que é da instalação, não do dia a dia do cliente.',
  nav: [
    {
      label: 'Operação',
      items: [
        { label: 'Saúde do sistema', to: '/plataforma/saude', permission: 'system.panel' },
        { label: 'Backups', to: '/plataforma/backups', permission: 'system.panel' },
      ],
    },
    { label: 'Segurança', items: [{ label: 'Auditoria', to: '/plataforma/auditoria', permission: 'system.panel' }] },
    {
      label: 'Termos e políticas',
      items: [
        { label: 'Documentos', to: '/plataforma/termos', permission: 'system.panel' },
        { label: 'Aceites', to: '/plataforma/termos/aceites', permission: 'system.panel' },
      ],
    },
  ] satisfies NavGroup[],
};

/** Atalhos no rodapé do menu do sistema: a entrada da plataforma, só para super administrador. */
export const SHORTCUTS: NavItem[] = [{ label: 'Plataforma', to: PLATFORM.home, permission: 'system.panel' }];
