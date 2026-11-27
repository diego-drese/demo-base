import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createMemoryHistory, createRouter } from 'vue-router';

let me: unknown = null;
let google: string | null = null;
const calls: { method: string; path: string }[] = [];

vi.mock('@demo-base/api-client', async (original) => {
  const real = await original<typeof import('@demo-base/api-client')>();

  return {
    ...real,
    api: vi.fn(async (method: string, path: string) => {
      calls.push({ method, path });
      if (path === '/auth/options') return { data: { google, product: { name: 'Empresa X' } } };
      if (path === '/auth/me') {
        if (me === null) throw new real.ApiError(401, 'Entre.');

        return { data: me };
      }
      if (path === '/me/menu') return { data: { main: [{ label: 'Portal', icon: 'home', items: [{ label: 'Início', to: '/', icon: 'home' }, { label: 'Meu perfil', to: '/perfil', icon: 'user' }] }], platform: [] } };

      return { data: {} };
    }),
  };
});

const { routes } = await import('./router');
const { installAuthGuards } = await import('@demo-base/auth');
const { default: App } = await import('./App.vue');

async function boot(path: string) {
  const router = createRouter({ history: createMemoryHistory(), routes });
  installAuthGuards(router);
  await router.push(path);
  const wrapper = mount(App, { global: { plugins: [router] }, attachTo: document.body });
  await flushPromises();

  return { wrapper, router };
}

describe('portal do cliente', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    document.body.innerHTML = '';
    calls.length = 0;
    me = null;
    google = null;
  });

  it('quem não entrou vai para Entrar, com o nome da empresa e sem Google', async () => {
    const { wrapper, router } = await boot('/perfil');

    expect(router.currentRoute.value.fullPath).toBe('/entrar?voltar=/perfil');
    expect(wrapper.text()).toContain('Empresa X');
    expect(wrapper.find('[data-test="login-google"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('com o Google ligado no servidor, aparece o botão; a recusa volta em ?erro=', async () => {
    google = '/api/v1/portal/auth/google/redirect';
    const { wrapper } = await boot('/entrar?erro=Sem%20cadastro');

    expect(wrapper.get('[data-test="login-google"]').attributes('href')).toBe('/api/v1/portal/auth/google/redirect');
    expect(wrapper.get('[data-test="login-error"]').text()).toBe('Sem cadastro');
    wrapper.unmount();
  });

  it('logado, vê o início do portal com o nome', async () => {
    me = { user: { id: 1, name: 'Carla', email: 'carla@cliente.com', avatar: null, home_path: null, is_superadmin: false }, role: null, permissions: [], mfa: { required: false, enabled: false, passed: true }, product: { name: 'Empresa X' } };
    const { wrapper } = await boot('/');

    expect(wrapper.find('[data-test="portal-home"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Olá, Carla');
    // O menu vem da API (ADR-031), com ícones.
    await flushPromises();
    expect(wrapper.find('[data-test="nav-/perfil"] [data-icon="user"]').exists()).toBe(true);
    wrapper.unmount();
  });
});
