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
    // Uma tela leve (a do Catálogo é pesada e estourava o tempo com todos os testes rodando juntos).
    const { wrapper, router } = await boot('/perfil');
    expect(router.currentRoute.value.fullPath).toBe('/entrar?voltar=/perfil');

    await wrapper.get('input[type="email"]').setValue('ana@empresa.com');
    await wrapper.get('input[type="password"]').setValue(pw);
    await wrapper.get('[data-test="login-form"]').trigger('submit');
    await flushPromises();

    expect(calls.find((call) => call.path === '/auth/login')?.body).toEqual({ email: 'ana@empresa.com', password: pw });
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/perfil'), { timeout: 5000 });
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

  it('o menu vem da API com ícones; a rota respeita a permissão; na plataforma o menu troca', async () => {
    const main = [{ label: 'Geral', icon: 'home', items: [{ label: 'Início', to: '/', icon: 'home' }] }];
    const admin = [{ label: 'Administração', icon: 'settings', items: [{ label: 'Usuários', to: '/administracao/usuarios', icon: 'user' }] }];
    const platform = [{ label: 'Operação', icon: 'activity', items: [{ label: 'Saúde do sistema', to: '/plataforma/saude', icon: 'activity' }] }];

    handler = (_method, path) => (path === '/auth/me' ? { data: me } : path === '/me/menu' ? { data: { main, platform: [] } } : {});
    const { wrapper, router } = await boot('/administracao/usuarios');
    expect(router.currentRoute.value.path).toBe('/');
    await flushPromises();
    expect(wrapper.find('[data-test="nav-/"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="nav-/administracao/usuarios"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="nav-group-Geral"] [data-icon="home"]').exists()).toBe(true);
    wrapper.unmount();

    // O Administrador recebe da API o menu com Administração (a API já filtra).
    handler = (_method, path) => (path === '/auth/me' ? { data: { ...me, permissions: ['*'] } } : path === '/me/menu' ? { data: { main: [...main, ...admin], platform: [] } } : {});
    const full = await boot('/');
    await flushPromises();
    expect(full.wrapper.find('[data-test="nav-/administracao/usuarios"] [data-icon="user"]').exists()).toBe(true);
    full.wrapper.unmount();

    // Super administrador na plataforma: o menu dela e o botão de voltar.
    const superMe = { ...me, user: { ...me.user, is_superadmin: true }, permissions: ['*'] };
    handler = (_method, path) => (path === '/auth/me' ? { data: superMe } : path === '/me/menu' ? { data: { main, platform } } : path === '/system/status' ? { data: {} } : {});
    const plat = await boot('/plataforma/backups');
    await flushPromises();
    expect(plat.wrapper.find('[data-test="nav-back"]').text()).toContain('Voltar para o sistema');
    expect(plat.wrapper.find('[data-test="nav-/plataforma/saude"]').exists()).toBe(true);
    expect(plat.wrapper.find('[data-test="nav-/"]').exists()).toBe(false);
    plat.wrapper.unmount();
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

  it('termo obrigatório novo: lê e aceita antes de qualquer tela; "Não aceito" faz sair', async () => {
    let accepted = false;
    const term = { version_id: 7, slug: 'termos-de-uso', name: 'Termos de uso', number: 2, summary: 'Mudou a cláusula 3.', published_at: '2026-11-28T10:00:00Z', body: '<p>Texto do termo</p>' };
    handler = (method, path) => {
      if (path === '/auth/me') return { data: { ...me, terms_pending: accepted ? 0 : 1 } };
      if (path === '/me/terms') return { data: accepted ? [] : [term] };
      if (path === '/me/terms/7/accept' && method === 'POST') {
        accepted = true;

        return { data: { accepted: true } };
      }

      return {};
    };
    const { wrapper, router } = await boot('/perfil');
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/termos/aceitar'));
    await vi.waitFor(() => expect(wrapper.text()).toContain('Texto do termo'));
    expect(wrapper.text()).toContain('Mudou a cláusula 3.');

    await wrapper.get('[data-test="terms-accept-submit"]').trigger('click');
    await flushPromises();
    expect(calls.some((call) => call.method === 'POST' && call.path === '/me/terms/7/accept')).toBe(true);
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/perfil'));
    wrapper.unmount();

    // Quem recusa sai do sistema.
    accepted = false;
    const second = await boot('/');
    await vi.waitFor(() => expect(second.router.currentRoute.value.path).toBe('/termos/aceitar'));
    await vi.waitFor(() => expect(second.wrapper.text()).toContain('Não aceito'));
    const decline = second.wrapper.findAll('button').find((button) => button.text() === 'Não aceito');
    await decline?.trigger('click');
    const leave = second.wrapper.findAll('button').find((button) => button.text() === 'Sair');
    await leave?.trigger('click');
    await flushPromises();
    expect(calls.some((call) => call.method === 'POST' && call.path === '/auth/logout')).toBe(true);
    await vi.waitFor(() => expect(second.router.currentRoute.value.path).toBe('/entrar'));
    second.wrapper.unmount();
  });

  it('a página pública do termo abre sem login e mostra as versões', async () => {
    handler = (_method, path) => {
      if (path === '/auth/me') throw new ApiError(401, 'Não autenticado.');
      if (path === '/terms/termos-de-uso') {
        return { data: { slug: 'termos-de-uso', name: 'Termos de uso', description: null, current: true, version: { number: 2, summary: null, published_at: '2026-11-28T10:00:00Z', body: '<p>Versão dois</p>' }, versions: [{ number: 2, summary: null, published_at: '2026-11-28T10:00:00Z' }, { number: 1, summary: 'Primeira.', published_at: '2026-11-01T10:00:00Z' }] } };
      }

      return {};
    };
    const { wrapper, router } = await boot('/termos/termos-de-uso');
    await vi.waitFor(() => expect(wrapper.text()).toContain('Versão dois'));
    expect(router.currentRoute.value.path).toBe('/termos/termos-de-uso');
    expect(wrapper.find('a[href="/termos/termos-de-uso/versao/1"]').exists()).toBe(true);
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
