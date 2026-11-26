import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import { screenRoutes } from './screens';
import HomeView from './views/HomeView.vue';
import NotFoundView from './views/NotFoundView.vue';

/** Telas que só existem no ambiente de desenvolvimento (somem do build de produção). */
const devRoutes: RouteRecordRaw[] = import.meta.env.DEV ? [{ path: '/dev/componentes', name: 'dev.catalog', component: () => import('./views/dev/CatalogView.vue') }] : [];

export const router = createRouter({
  history: createWebHistory(),
  routes: [{ path: '/', name: 'home', component: HomeView }, ...screenRoutes(), ...devRoutes, { path: '/:path(.*)*', name: 'not-found', component: NotFoundView }],
  scrollBehavior: (to) => (to.hash ? { el: to.hash, behavior: 'smooth' } : to.path === '/' || !to.query.abrir ? { top: 0 } : false),
});
