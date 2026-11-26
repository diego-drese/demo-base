import { createRouter, createWebHistory, type Router, type RouteRecordRaw } from 'vue-router';
import AppLayout from './layouts/AppLayout.vue';
import { screenRoutes } from './screens';
import { useSessionStore } from './stores/session';
import HomeView from './views/HomeView.vue';
import NotFoundView from './views/NotFoundView.vue';

/**
 * Rotas do app da equipe. Tudo exige login, menos as de `meta.public` (entrar e o link de acesso). Quem não está
 * logado vai para /entrar e volta para onde queria depois (?voltar=). Rota com `meta.permission` que a pessoa não tem
 * leva ao Início (a API barra de novo).
 */
export const routes: RouteRecordRaw[] = [
  { path: '/entrar', name: 'login', component: () => import('./views/auth/LoginView.vue'), meta: { public: true, guestOnly: true } },
  { path: '/acesso/:token', name: 'access', component: () => import('./views/auth/AccessView.vue'), meta: { public: true } },
  {
    path: '/',
    component: AppLayout,
    children: [
      { path: '', name: 'home', component: HomeView },
      ...screenRoutes(),
      // Só no ambiente de desenvolvimento (some do build de produção).
      ...(import.meta.env.DEV ? [{ path: 'dev/componentes', name: 'dev.catalog', component: () => import('./views/dev/CatalogView.vue') }] : []),
      { path: ':path(.*)*', name: 'not-found', component: NotFoundView },
    ],
  },
];

export function installGuards(router: Router): void {
  router.beforeEach(async (to) => {
    const session = useSessionStore();
    if (!session.loaded) await session.load();

    if (to.meta.guestOnly && session.loggedIn) return { path: '/' };
    if (to.meta.public) return true;
    if (!session.loggedIn) return { path: '/entrar', query: to.fullPath === '/' ? {} : { voltar: to.fullPath } };

    const permission = to.matched.map((record) => record.meta.permission as string | undefined).find(Boolean);
    if (permission && !session.can(permission)) return { path: '/' };

    return true;
  });
}

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (to) => (to.hash ? { el: to.hash, behavior: 'smooth' } : to.query.abrir ? false : { top: 0 }),
});
installGuards(router);
