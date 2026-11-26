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

export const SCREENS: Screen[] = [];

export function screenRoutes(screens: Screen[] = SCREENS): RouteRecordRaw[] {
  return screens.map((screen) => ({
    path: screen.path,
    name: `screen.${screen.resource}`,
    component: ResourceScreen,
    props: { resource: screen.resource, title: screen.title, description: screen.description, empty: screen.empty },
    meta: { permission: screen.permission },
  }));
}
