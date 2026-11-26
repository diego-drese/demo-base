import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createMemoryHistory, createRouter } from 'vue-router';

const calls: { method: string; path: string; body?: unknown }[] = [];
let handler: (method: string, path: string, body?: unknown) => unknown;

vi.mock('@demo-base/api-client', async (original) => {
  const real = await original<typeof import('@demo-base/api-client')>();

  return {
    ...real,
    api: vi.fn(async (method: string, path: string, body?: unknown) => {
      calls.push({ method, path, body });
      // O Catálogo (/dev/componentes) busca estados e cidades nas fontes do select2.
      if (path.startsWith('/options/')) return { items: [], total: 0 };

      return handler(method, path, body);
    }),
  };
});

const { ApiError } = await import('@demo-base/api-client');
const { routes } = await import('./router');
const { installAuthGuards: installGuards } = await import('@demo-base/auth');
const { default: App } = await import('./App.vue');

/** Senhas de teste geradas na hora: nada que pareça senha fica escrito no repositório. */
const pw = crypto.randomUUID();
const newPw = crypto.randomUUID();

const me = { user: { id: 1, name: 'Ana', email: 'ana@empresa.com', avatar: null, home_path: null, is_superadmin: false }, role: null, permissions: [] as string[], mfa: { required: false, enabled: false, passed: true }, product: { name: 'Demo Base' } };

async function boot(path: string) {
  const pinia = createPinia();
  setActivePinia(pinia);
  const router = createRouter({ history: createMemoryHistory(), routes });
  installGuards(router);
  await router.push(path);
  const wrapper = mount(App, { global: { plugins: [pinia, router] }, attachTo: document.body });
  await flushPromises();

  return { wrapper, router };
}

describe('login e sessão', () => {
  beforeEach(() => {
    calls.length = 0;
    document.body.innerHTML = '';
    handler = (method, path) => {
      if (path === '/auth/me') throw new ApiError(401, 'Não autenticado.');
      if (path === '/auth/login') return { data: me };
      if (path === '/auth/access-link') return { data: { sent: true, minutes: 15 } };
      if (path.startsWith('/auth/access/')) {
        if (method === 'GET') return { data: { name: 'Novo', email: 'novo@empresa.com', first_access: true, password_hint: 'Pelo menos 8 caracteres.' } };

        return { data: { ...me, user: { id: 2, name: 'Novo', email: 'novo@empresa.com', avatar: null, home_path: null, is_superadmin: false } } };
      }

      return {};
    };
  });

  it('quem não entrou vai para /entrar e volta para onde queria depois do login', async () => {
    const { wrapper, router } = await boot('/dev/componentes');
    expect(router.currentRoute.value.fullPath).toBe('/entrar?voltar=/dev/componentes');

    await wrapper.get('input[type="email"]').setValue('ana@empresa.com');
    await wrapper.get('input[type="password"]').setValue(pw);
    await wrapper.get('[data-test="login-form"]').trigger('submit');
    await flushPromises();

    expect(calls.find((call) => call.path === '/auth/login')?.body).toEqual({ email: 'ana@empresa.com', password: pw });
    // A página do Catálogo é carregada sob demanda (e é pesada): espera a navegação terminar.
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/dev/componentes'), { timeout: 5000 });
    wrapper.unmount();
  });

  it('senha errada mostra o erro no campo e fica na tela', async () => {
    handler = (_method, path) => {
      if (path === '/auth/me') throw new ApiError(401, 'Não autenticado.');
      throw new ApiError(422, 'E-mail ou senha incorretos.', { email: ['E-mail ou senha incorretos.'] });
    };
    const { wrapper, router } = await boot('/entrar');

    await wrapper.get('[data-test="login-form"]').trigger('submit');
    await flushPromises();

    expect(wrapper.text()).toContain('E-mail ou senha incorretos.');
    expect(router.currentRoute.value.path).toBe('/entrar');
    wrapper.unmount();
  });

  it('esqueci a senha manda o link e avisa sem dizer se o e-mail existe', async () => {
    const { wrapper } = await boot('/entrar');

    await wrapper.get('[data-test="use-link"]').trigger('click');
    await wrapper.get('[data-test="link-form"] input').setValue('ana@empresa.com');
    await wrapper.get('[data-test="link-form"]').trigger('submit');
    await flushPromises();

    expect(calls.find((call) => call.path === '/auth/access-link')?.body).toEqual({ email: 'ana@empresa.com' });
    expect(wrapper.get('[data-test="link-sent"]').text()).toContain('Se o e-mail estiver cadastrado');
    wrapper.unmount();
  });

  it('o link de primeiro acesso pede a senha e já entra', async () => {
    const { wrapper, router } = await boot('/acesso/abc123');

    expect(wrapper.text()).toContain('Bem-vindo, Novo');
    const [password, confirmation] = wrapper.findAll('input[type="password"]');
    await password!.setValue(newPw);
    await confirmation!.setValue(newPw);
    await wrapper.get('[data-test="access-form"]').trigger('submit');
    await flushPromises();

    expect(calls.find((call) => call.method === 'POST')).toEqual({ method: 'POST', path: '/auth/access/abc123', body: { password: newPw, password_confirmation: newPw } });
    expect(router.currentRoute.value.path).toBe('/');
    expect(wrapper.get('[data-test="home-email"]').text()).toContain('novo@empresa.com');
    wrapper.unmount();
  });

  it('logado: /entrar leva ao Início, o menu mostra a pessoa e o Sair encerra', async () => {
    handler = (_method, path) => (path === '/auth/me' ? { data: me } : {});
    const { wrapper, router } = await boot('/entrar');

    expect(router.currentRoute.value.path).toBe('/');
    expect(wrapper.get('[data-test="profile-link"]').text()).toContain('Ana');

    await wrapper.get('[data-test="logout"]').trigger('click');
    await flushPromises();
    expect(calls.some((call) => call.path === '/auth/logout')).toBe(true);
    expect(router.currentRoute.value.path).toBe('/entrar');
    wrapper.unmount();
  });

  it('sessão encerrada no meio do uso volta para Entrar', async () => {
    handler = (_method, path) => (path === '/auth/me' ? { data: me } : {});
    const { wrapper, router } = await boot('/');

    window.dispatchEvent(new CustomEvent('demo:session-ended'));
    await flushPromises();

    expect(router.currentRoute.value.path).toBe('/entrar');
    wrapper.unmount();
  });

  it('sem ?voltar=, a pessoa cai na página inicial dela', async () => {
    handler = (_method, path) => {
      if (path === '/auth/me') throw new ApiError(401, 'Não autenticado.');
      if (path === '/auth/login') return { data: { ...me, user: { ...me.user, home_path: '/administracao/usuarios' }, permissions: ['users.view'] } };

      return { data: [], meta: { total: 0, pages: 1, page: 1, columns: [], situations: [], situation: null, filters: [], actions: [], exportable: true } };
    };
    const { wrapper, router } = await boot('/entrar');

    await wrapper.get('[data-test="login-form"]').trigger('submit');
    await flushPromises();

    expect(router.currentRoute.value.path).toBe('/administracao/usuarios');
    wrapper.unmount();
  });

  it('o menu e a rota respeitam a permissão; o Administrador ("*") vê tudo', async () => {
    handler = (_method, path) => (path === '/auth/me' ? { data: me } : {});
    const { wrapper, router } = await boot('/administracao/usuarios');

    expect(router.currentRoute.value.path).toBe('/');
    expect(wrapper.find('[data-test="nav-/administracao/usuarios"]').exists()).toBe(false);
    wrapper.unmount();

    handler = (_method, path) => (path === '/auth/me' ? { data: { ...me, permissions: ['*'] } } : {});
    const admin = await boot('/');
    expect(admin.wrapper.find('[data-test="nav-/administracao/usuarios"]').exists()).toBe(true);
    admin.wrapper.unmount();
  });

  it('quem precisa de MFA vai para a verificação antes de qualquer tela e volta depois do código', async () => {
    let passed = false;
    handler = (_method, path) => {
      if (path === '/auth/me') return { data: { ...me, mfa: { required: true, enabled: true, passed } } };
      if (path === '/auth/mfa/verify') {
        passed = true;

        return { data: { passed: true } };
      }

      return {};
    };
    const { wrapper, router } = await boot('/perfil');
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/verificacao'));
    expect(router.currentRoute.value.query).toEqual({ voltar: '/perfil' });

    await wrapper.get('[data-test="mfa-verify"] input').setValue('123456');
    await wrapper.get('[data-test="mfa-verify"]').trigger('submit');
    await flushPromises();

    expect(calls.find((call) => call.path === '/auth/mfa/verify')?.body).toEqual({ code: '123456' });
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/perfil'));
    wrapper.unmount();
  });

  it('o não fui eu encerra o acesso sem pedir login', async () => {
    handler = (method, path) => {
      if (path === '/auth/me') throw new ApiError(401, 'Não autenticado.');
      if (path.startsWith('/auth/not-me/') && method === 'GET') return { data: { device: 'Chrome no Windows', ip: '1.2.3.4', created_at: '2026-11-26T10:00:00Z', active: true } };

      return { data: { revoked: true } };
    };
    const { wrapper, router } = await boot('/nao-fui-eu/tok123');
    await vi.waitFor(() => expect(wrapper.text()).toContain('Chrome no Windows'));

    await wrapper.get('[data-test="not-me-confirm"]').trigger('click');
    await flushPromises();

    expect(calls.some((call) => call.method === 'POST' && call.path === '/auth/not-me/tok123')).toBe(true);
    expect(wrapper.find('[data-test="not-me-done"]').exists()).toBe(true);
    expect(router.currentRoute.value.path).toBe('/nao-fui-eu/tok123');
    wrapper.unmount();
  });
});
