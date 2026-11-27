import { authRoutes, installAuthGuards, NotificationsView, ProfileView } from '@demo-base/auth';
import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import PortalLayout from './layouts/PortalLayout.vue';
import HomeView from './views/HomeView.vue';
import NotFoundView from './views/NotFoundView.vue';

/**
 * Rotas do portal do cliente (ADR-025). Entrar, link, "não fui eu" e o código do MFA são as mesmas telas do app da
 * equipe (@demo-base/auth), falando com /api/v1/portal. Tudo exige login, menos as rotas públicas de entrar.
 */
export const routes: RouteRecordRaw[] = [
  ...authRoutes(),
  {
    path: '/',
    component: PortalLayout,
    children: [
      { path: '', name: 'home', component: HomeView },
      { path: 'perfil', name: 'profile', component: ProfileView },
      { path: 'notificacoes', name: 'notifications', component: NotificationsView },
      { path: ':path(.*)*', name: 'not-found', component: NotFoundView },
    ],
  },
];

export const router = createRouter({ history: createWebHistory(), routes, scrollBehavior: () => ({ top: 0 }) });
installAuthGuards(router);
