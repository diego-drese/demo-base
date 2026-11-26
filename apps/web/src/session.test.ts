import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it } from 'vitest';
import { NAV } from './nav';
import { useSessionStore } from './stores/session';

const base = { role: null, mfa: { required: false, enabled: false, passed: true }, product: { name: 'Demo Base' } };
const user = (superadmin: boolean) => ({ id: 1, name: 'Ana', email: 'ana@empresa.com', avatar: null, home_path: null, is_superadmin: superadmin });

describe('permissões no front', () => {
  beforeEach(() => setActivePinia(createPinia()));

  it('o Administrador ("*") pode tudo, menos o painel do sistema', () => {
    const session = useSessionStore();
    session.apply({ ...base, user: user(false), permissions: ['*'] });

    expect(session.can('users.manage')).toBe(true);
    expect(session.can('system.panel')).toBe(false);
  });

  it('o super administrador vê o painel do sistema (Auditoria no menu)', () => {
    const session = useSessionStore();
    session.apply({ ...base, user: user(true), permissions: ['*'] });

    expect(session.can('system.panel')).toBe(true);
    const sistema = NAV.find((group) => group.label === 'Sistema');
    expect(sistema?.items.map((item) => [item.label, item.permission])).toEqual([
      ['Saúde', 'system.panel'],
      ['Backups', 'system.panel'],
      ['Auditoria', 'system.panel'],
    ]);
  });
});
