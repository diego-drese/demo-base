import { authRoutes, installAuthGuards, NotificationsView, ProfileView } from '@demo-base/auth';
import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import AppLayout from './layouts/AppLayout.vue';
import { PLATFORM } from './nav';
import { screenRoutes } from './screens';
import HomeView from './views/HomeView.vue';
import NotFoundView from './views/NotFoundView.vue';

/**
 * Rotas do app da equipe. Entrar, link de acesso, "não fui eu" e o código do MFA vêm do @demo-base/auth (as mesmas do
 * portal); as regras de login, MFA e permissão estão em installAuthGuards.
 */
export const routes: RouteRecordRaw[] = [
  ...authRoutes(),
  {
    path: '/',
    component: AppLayout,
    children: [
      { path: '', name: 'home', component: HomeView },
      { path: 'perfil', name: 'profile', component: ProfileView },
      { path: 'notificacoes', name: 'notifications', component: NotificationsView },
      // Área da plataforma: só super administrador, com menu próprio (ADR-019/024/027). A Auditoria é uma tela Resource (screens.ts).
      // Aparência: no menu do sistema (Administração), mas só para super administrador (ADR-028).
      { path: 'administracao/aparencia', name: 'appearance', component: () => import('./views/system/AppearanceView.vue'), meta: { permission: 'system.panel' } },
      { path: 'plataforma', redirect: PLATFORM.home },
      { path: 'plataforma/saude', name: 'system.health', component: () => import('./views/system/HealthView.vue'), meta: { permission: 'system.panel' } },
      { path: 'plataforma/backups', name: 'system.backups', component: () => import('./views/system/BackupsView.vue'), meta: { permission: 'system.panel' } },
      // [exemplo:inicio]
      { path: 'cadastros/painel-de-contatos', name: 'example.dashboard', component: () => import('./views/example/ContactsDashboardView.vue'), meta: { permission: 'example.contacts.view' } },
      // [exemplo:fim]
      ...screenRoutes(),
      // Só no ambiente de desenvolvimento (some do build de produção).
      ...(import.meta.env.DEV ? [{ path: 'dev/componentes', name: 'dev.catalog', component: () => import('./views/dev/CatalogView.vue') }] : []),
      { path: ':path(.*)*', name: 'not-found', component: NotFoundView },
    ],
  },
];

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (to) => (to.hash ? { el: to.hash, behavior: 'smooth' } : to.query.abrir ? false : { top: 0 }),
});
installAuthGuards(router);
