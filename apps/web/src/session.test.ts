import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it } from 'vitest';
import { PLATFORM, SHORTCUTS } from './nav';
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
    // Os itens dos dois menus vêm da API (ADR-031); o app guarda só a entrada da plataforma e o botão de voltar.
    expect(SHORTCUTS).toEqual([{ label: 'Plataforma', to: '/plataforma/saude', icon: 'settings', permission: 'system.panel' }]);
    expect(PLATFORM.prefix).toBe('/plataforma');
    expect(PLATFORM.back).toEqual({ label: 'Voltar para o sistema', to: '/' });

    const session = useSessionStore();
    session.apply({ ...base, user: user(true), permissions: ['*'] });
    expect(session.can('system.panel')).toBe(true);
  });
});
