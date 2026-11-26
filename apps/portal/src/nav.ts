/**
 * O menu do portal do cliente. Tela nova do projeto (pedidos, faturas...) = uma linha aqui e uma rota em router.ts.
 */
import type { NavGroup } from '@demo-base/ui';

export const NAV: NavGroup[] = [{ label: 'Portal', items: [{ label: 'Início', to: '/' }, { label: 'Meu perfil', to: '/perfil' }] }];
