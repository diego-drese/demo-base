/**
 * O menu do app da equipe. Item com `permission` só aparece para quem tem (a API barra de novo).
 * As telas de lista/cadastro (screens.ts) entram aqui pelo grupo que o projeto escolher.
 */
import type { NavGroup } from '@demo-base/ui';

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
    ],
  },
  // Painel do sistema: só super administrador (ADR-019/024). Horizon e Pulse abrem pela tela Saúde.
  {
    label: 'Sistema',
    items: [
      { label: 'Saúde', to: '/sistema/saude', permission: 'system.panel' },
      { label: 'Backups', to: '/sistema/backups', permission: 'system.panel' },
      { label: 'Auditoria', to: '/sistema/auditoria', permission: 'system.panel' },
    ],
  },
  ...(import.meta.env.DEV ? [{ label: 'Desenvolvimento', items: [{ label: 'Catálogo de componentes', to: '/dev/componentes' }] }] : []),
];
