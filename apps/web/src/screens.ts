/**
 * As telas de lista/cadastro deste app (padrão Resource, ADR-011/015): endereço, chave do Resource na API, título,
 * descrição e permissão. Cada uma vira uma rota que abre a ResourceScreen. Tela nova = uma linha aqui
 * (receita em docs/PADROES.md, "Criar uma tela de lista/cadastro").
 */
import type { RouteRecordRaw } from 'vue-router';
import { ResourceScreen } from '@demo-base/ui';

export interface Screen {
  path: string;
  resource: string;
  title: string;
  description?: string;
  /** Texto da lista vazia. */
  empty?: string;
  /** A mesma do Resource::permission() (some do menu de quem não tem; a API barra de novo). */
  permission: string;
}

export const SCREENS: Screen[] = [
  // [exemplo:inicio]
  {
    path: '/cadastros/contatos',
    resource: 'contatos',
    title: 'Contatos',
    description: 'Exemplo de tela de cadastro com todos os tipos de campo. Apague com make remove-example.',
    empty: 'Nenhum contato com esse filtro.',
    permission: 'example.contacts.view',
  },
  // [exemplo:fim]
  {
    path: '/administracao/usuarios',
    resource: 'usuarios',
    title: 'Usuários',
    description: 'Quem opera o sistema. Ao cadastrar, a pessoa recebe por e-mail o link para o primeiro acesso.',
    empty: 'Ninguém com esse filtro.',
    permission: 'users.view',
  },
  {
    path: '/administracao/perfis',
    resource: 'perfis',
    title: 'Perfis',
    description: 'O que cada perfil pode ver e fazer. Permissão nova aparece aqui sozinha.',
    permission: 'roles.view',
  },
  {
    path: '/administracao/clientes-do-portal',
    resource: 'clientes-portal',
    title: 'Clientes do portal',
    description: 'Quem entra no portal do cliente. Ao cadastrar, o cliente recebe por e-mail o link para o primeiro acesso.',
    empty: 'Nenhum cliente com esse filtro.',
    permission: 'portal_users.view',
  },
  {
    path: '/plataforma/auditoria',
    resource: 'auditoria',
    title: 'Auditoria',
    description: 'Quem fez o quê, quando e de onde. Só o super administrador vê.',
    empty: 'Nada registrado com esse filtro.',
    permission: 'system.panel',
  },
  {
    path: '/plataforma/termos',
    resource: 'termos',
    title: 'Termos e políticas',
    description: 'Cada documento vale para um front. Publicar congela a versão e pede o aceite de novo; quem aceitou a anterior é avisado.',
    permission: 'system.panel',
  },
  {
    path: '/plataforma/termos/aceites',
    resource: 'termos-aceites',
    title: 'Aceites dos termos',
    description: 'A prova de cada aceite: quem, qual versão, quando, de qual IP e aparelho. Nada se apaga.',
    empty: 'Nenhum aceite com esse filtro.',
    permission: 'system.panel',
  },
  {
    path: '/plataforma/menus',
    resource: 'menus',
    title: 'Menus',
    description: 'Os menus vêm do código. Aqui se troca nome, ícone, grupo, ordem e "escondido", por cima do código.',
    empty: 'Nenhum item com esse filtro.',
    permission: 'system.panel',
  },
  {
    path: '/plataforma/permissoes',
    resource: 'permissoes',
    title: 'Permissões',
    description: 'As permissões vêm do código. Aqui se troca como aparecem em Perfis, e se apagam as órfãs.',
    empty: 'Nenhuma permissão com esse filtro.',
    permission: 'system.panel',
  },
];

export function screenRoutes(screens: Screen[] = SCREENS): RouteRecordRaw[] {
  return screens.map((screen) => ({
    path: screen.path,
    name: `screen.${screen.resource}`,
    component: ResourceScreen,
    props: { resource: screen.resource, title: screen.title, description: screen.description, empty: screen.empty },
    // A ajuda da tela é a do Resource (resources/manual/web/telas/<chave>.md, ADR-032).
    meta: { permission: screen.permission, help: screen.resource },
  }));
}
