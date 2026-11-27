import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it } from 'vitest';
import { NAV, PLATFORM, SHORTCUTS } from './nav';
import { useSessionStore } from '@demo-base/auth';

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

  it('o menu do sistema não tem a plataforma; ela entra por um atalho só do super administrador', () => {
    // No menu do sistema, só a Aparência é do super administrador (ADR-028); o resto da plataforma tem menu próprio.
    expect(NAV.flatMap((group) => group.items).filter((item) => item.permission === 'system.panel').map((item) => item.to)).toEqual(['/administracao/aparencia']);
    expect(SHORTCUTS).toEqual([{ label: 'Plataforma', to: '/plataforma/saude', permission: 'system.panel' }]);
    expect(PLATFORM.nav.flatMap((group) => group.items).map((item) => item.to)).toEqual(['/plataforma/saude', '/plataforma/backups', '/plataforma/auditoria', '/plataforma/termos', '/plataforma/termos/aceites']);
    expect(PLATFORM.back).toEqual({ label: 'Voltar para o sistema', to: '/' });

    const session = useSessionStore();
    session.apply({ ...base, user: user(true), permissions: ['*'] });
    expect(session.can('system.panel')).toBe(true);
  });
});
