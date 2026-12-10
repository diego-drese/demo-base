import { createPinia, setActivePinia } from 'pinia';
import { describe, expect, it } from 'vitest';
import { defineComponent } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import { authRoutes, installAuthGuards } from './routes';
import { useSessionStore } from './session';

/** As telas de entrar são as mesmas nos dois apps; os fluxos completos estão em apps/web (auth.test) e apps/portal (app.test). */
describe('@demo-base/auth', () => {
  it('traz as rotas públicas de entrar, a do código do MFA e as dos termos', () => {
    const routes = authRoutes();

    expect(routes.map((route) => route.path)).toEqual(['/entrar', '/acesso/:token', '/nao-fui-eu/:token', '/verificacao', '/termos/aceitar', '/termos/:slug', '/termos/:slug/versao/:number(\\d+)']);
    expect(routes.filter((route) => route.meta?.public).length).toBe(5);
  });

  it('o cliente do portal não tem permissões; system.* só o super administrador', () => {
    setActivePinia(createPinia());
    const session = useSessionStore();
    session.apply({ user: { id: 1, name: 'Carla', email: 'c@x.com', avatar: null, home_path: null, is_superadmin: false }, role: null, permissions: [], mfa: { required: false, enabled: false, passed: true }, product: { name: 'X' } });

    expect(session.can(undefined)).toBe(true);
    expect(session.can('users.view')).toBe(false);
    expect(session.can('system.panel')).toBe(false);
  });

  it('tela de módulo desligado em Plataforma → Módulos é "não encontrada" (ADR-037)', async () => {
    setActivePinia(createPinia());
    const session = useSessionStore();
    const me = { user: { id: 1, name: 'Bia', email: 'b@x.com', avatar: null, home_path: null, is_superadmin: false }, role: null, permissions: ['*'], mfa: { required: false, enabled: false, passed: true }, product: { name: 'X' } };
    session.apply({ ...me, modules: ['identity', 'notifications'] });
    expect(session.hasModule('notifications')).toBe(true);
    expect(session.hasModule('example')).toBe(false);
    expect(session.hasModule(undefined)).toBe(true);

    const blank = defineComponent({ render: () => null });
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/', component: blank },
        { path: '/notificacoes', component: blank, meta: { module: 'notifications' } },
        { path: '/cadastros/painel-de-contatos', component: blank, meta: { module: 'example' } },
        { path: '/:path(.*)*', name: 'not-found', component: blank },
      ],
    });
    installAuthGuards(router);
    await router.push('/notificacoes');
    expect(router.currentRoute.value.name).toBeUndefined();
    await router.push('/cadastros/painel-de-contatos');
    expect(router.currentRoute.value.name).toBe('not-found');
    expect(router.currentRoute.value.path).toBe('/cadastros/painel-de-contatos');

    // Sem a lista (API antiga), nada some: quem barra é a API.
    session.apply(me);
    expect(session.hasModule('example')).toBe(true);
  });
});
