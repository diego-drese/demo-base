import { createPinia, setActivePinia } from 'pinia';
import { describe, expect, it } from 'vitest';
import { authRoutes } from './routes';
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
});
