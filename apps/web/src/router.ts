import { authRoutes, HelpView, installAuthGuards, NotificationsView, ProfileView } from '@demo-base/auth';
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
      // `meta.help`: a chave da ajuda da tela (o "?" ao lado do título; resources/manual/web/telas/<chave>.md, ADR-032).
      // `meta.module`: o módulo da tela (o slug); desligado em Plataforma → Módulos, a tela é "não encontrada" (ADR-037).
      { path: '', name: 'home', component: HomeView, meta: { help: 'inicio' } },
      { path: 'perfil', name: 'profile', component: ProfileView, meta: { help: 'perfil' } },
      { path: 'notificacoes', name: 'notifications', component: NotificationsView, meta: { help: 'notificacoes', module: 'notifications' } },
      { path: 'ajuda/:page?', name: 'help', component: HelpView },
      // Área da plataforma: só super administrador, com menu próprio (ADR-019/024/027). A Auditoria é uma tela Resource (screens.ts).
      // Aparência: no menu do sistema (Administração), mas só para super administrador (ADR-028).
      { path: 'administracao/aparencia', name: 'appearance', component: () => import('./views/system/AppearanceView.vue'), meta: { permission: 'system.panel', help: 'aparencia' } },
      { path: 'plataforma', redirect: PLATFORM.home },
      { path: 'plataforma/saude', name: 'system.health', component: () => import('./views/system/HealthView.vue'), meta: { permission: 'system.panel', help: 'saude' } },
      { path: 'plataforma/backups', name: 'system.backups', component: () => import('./views/system/BackupsView.vue'), meta: { permission: 'system.panel', help: 'backups' } },
      { path: 'plataforma/cache', name: 'system.cache', component: () => import('./views/system/CacheView.vue'), meta: { permission: 'system.panel', help: 'cache' } },
      { path: 'plataforma/modulos', name: 'system.modules', component: () => import('./views/system/ModulesView.vue'), meta: { permission: 'system.panel', help: 'modulos' } },
      // [exemplo:inicio]
      { path: 'cadastros/painel-de-contatos', name: 'example.dashboard', component: () => import('./views/example/ContactsDashboardView.vue'), meta: { permission: 'example.contacts.view', help: 'painel-de-contatos', module: 'example' } },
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
