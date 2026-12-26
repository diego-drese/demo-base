import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import { useForm } from '../composables/useForm';
import { lookupPostalCode } from '../composables/usePostalCode';
import { useToasts } from '../composables/useToasts';
import { useUrlQuery } from '../composables/useUrlQuery';
import { ApiError } from '@demo-base/api-client';
import UiAppShell from './UiAppShell.vue';
import UiToasts from './UiToasts.vue';

vi.mock('vue-chartjs', () => ({
  Bar: defineComponent({ name: 'Bar', props: ['data', 'options'], setup: (props) => () => h('canvas', { 'data-chart': 'bar', 'data-series': JSON.stringify((props.data as { datasets: unknown[] }).datasets.length) }) }),
  Line: defineComponent({ name: 'Line', setup: () => () => h('canvas', { 'data-chart': 'line' }) }),
  Pie: defineComponent({ name: 'Pie', setup: () => () => h('canvas', { 'data-chart': 'pie' }) }),
  Doughnut: defineComponent({ name: 'Doughnut', setup: () => () => h('canvas', { 'data-chart': 'doughnut' }) }),
}));

function routerAt(path: string) {
  const empty = defineComponent({ render: () => null });
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: empty }] });
  void router.push(path);

  return router;
}

describe('UiAppShell', () => {
  const nav = [
    { label: 'Cadastros', items: [{ label: 'Contatos', to: '/contatos' }, { label: 'Usuários', to: '/usuarios', permission: 'users.manage' }] },
    { label: 'Operação', items: [{ label: 'Horizon', to: '/operacao/horizon', permission: 'operations.horizon' }] },
  ];

  it('esconde o que a pessoa não pode e marca a tela atual', async () => {
    const router = routerAt('/contatos/12');
    await router.isReady();
    const wrapper = mount(UiAppShell, {
      props: { productName: 'Demo', nav, can: (p: string) => p === 'users.manage', userName: 'Ana' },
      global: { plugins: [router] },
    });
    await flushPromises();

    const links = wrapper.get('[data-test="nav"]').findAll('a');
    expect(links.map((a) => a.text())).toEqual(['Contatos', 'Usuários']);
    expect(wrapper.text()).not.toContain('Operação');
    expect(links[0]!.attributes('aria-current')).toBe('page');

    await wrapper.get('[data-test="logout"]').trigger('click');
    expect(wrapper.emitted('logout')).toHaveLength(1);
  });

  it('no rodapé, abaixo da pessoa: Sair e o tema, que alterna Automático → Claro → Escuro', async () => {
    const router = routerAt('/');
    await router.isReady();
    const wrapper = mount(UiAppShell, { props: { productName: 'Demo', nav, userName: 'Ana', userSubtitle: 'Administrador', theme: 'auto' }, global: { plugins: [router] } });

    expect(wrapper.get('[data-test="user-subtitle"]').text()).toBe('Administrador');
    const toggle = wrapper.get('[data-test="theme-toggle"]');
    expect(toggle.text()).toBe('Automático');
    await toggle.trigger('click');
    expect(wrapper.emitted('theme')?.[0]).toEqual(['light']);
    await wrapper.setProps({ theme: 'dark' });
    await wrapper.get('[data-test="theme-toggle"]').trigger('click');
    expect(wrapper.emitted('theme')?.[1]).toEqual(['auto']);

    const noTheme = mount(UiAppShell, { props: { productName: 'Demo', nav, userName: 'Ana' }, global: { plugins: [router] } });
    expect(noTheme.find('[data-test="theme-toggle"]').exists()).toBe(false);
  });

  it('o sino mostra as não lidas e leva para a central', async () => {
    const router = routerAt('/');
    await router.isReady();
    const wrapper = mount(UiAppShell, { props: { productName: 'Demo', nav, userName: 'Ana', bell: { count: 120, to: '/notificacoes' } }, global: { plugins: [router] } });

    expect(wrapper.get('[data-test="bell"]').attributes('href')).toBe('/notificacoes');
    expect(wrapper.get('[data-test="bell-count"]').text()).toBe('99+');
    await wrapper.setProps({ bell: { count: 0, to: '/notificacoes' } });
    expect(wrapper.find('[data-test="bell-count"]').exists()).toBe(false);
  });

  it('atalho no rodapé só para quem pode; na outra área, o botão de voltar no topo', async () => {
    const router = routerAt('/');
    await router.isReady();
    const shortcuts = [{ label: 'Plataforma', to: '/plataforma', permission: 'system.panel' }];
    const common = { productName: 'Demo', nav, userName: 'Ana', shortcuts };

    const team = mount(UiAppShell, { props: { ...common, can: () => false }, global: { plugins: [router] } });
    expect(team.find('[data-test="shortcut-/plataforma"]').exists()).toBe(false);
    const superadmin = mount(UiAppShell, { props: { ...common, can: () => true }, global: { plugins: [router] } });
    expect(superadmin.get('[data-test="shortcut-/plataforma"]').text()).toBe('Plataforma');
    expect(superadmin.find('[data-test="nav-back"]').exists()).toBe(false);

    const platform = mount(UiAppShell, { props: { ...common, shortcuts: [], back: { label: 'Voltar ao escritório', to: '/' }, note: 'Área da plataforma.' }, global: { plugins: [router] } });
    expect(platform.get('[data-test="nav-back"]').text()).toBe('Voltar ao escritório');
    expect(platform.get('[data-test="nav-back"]').attributes('href')).toBe('/');
    expect(platform.get('[data-test="nav-note"]').text()).toBe('Área da plataforma.');
  });
});

describe('UiChart', () => {
  it('desenha o tipo pedido com uma série por conjunto', async () => {
    const { default: UiChart } = await import('./UiChart.vue');
    const wrapper = mount(UiChart, { props: { type: 'bar', labels: ['Jan', 'Fev'], series: [{ label: 'A', data: [1, 2] }, { label: 'B', data: [3, 4] }] } });

    expect(wrapper.get('canvas').attributes('data-chart')).toBe('bar');
    expect(wrapper.get('canvas').attributes('data-series')).toBe('2');
  });
});

describe('UiHeatmap', () => {
  it('uma coluna por semana, o dia mais cheio no nível 4 e os dias depois do fim escondidos', async () => {
    const { default: UiHeatmap } = await import('./UiHeatmap.vue');
    // 2026-12-23 é uma quarta: a última coluna vai de domingo 20 a sábado 26, com quinta a sábado escondidos.
    const wrapper = mount(UiHeatmap, { props: { weeks: 4, end: '2026-12-23', unit: ['cadastro', 'cadastros'], days: [{ date: '2026-12-22', count: 8 }, { date: '2026-12-01', count: 1 }, { date: '2020-01-01', count: 99 }] } });

    expect(wrapper.findAll('[data-date]')).toHaveLength(28);
    expect(wrapper.get('[data-date="2026-11-29"]').attributes('data-level')).toBe('0');
    expect(wrapper.get('[data-date="2026-12-22"]').attributes('data-level')).toBe('4');
    expect(wrapper.get('[data-date="2026-12-01"]').attributes('data-level')).toBe('1');
    expect(wrapper.get('[data-date="2026-12-24"]').classes()).toContain('invisible');
    expect(wrapper.get('[data-test="heatmap-summary"]').text()).toBe('9 cadastros nas últimas 4 semanas.');
  });
});

describe('useToasts + UiToasts', () => {
  it('mostra o aviso e fecha', async () => {
    const wrapper = mount(UiToasts);
    const toasts = useToasts();

    toasts.success('Salvo.');
    await flushPromises();
    expect(wrapper.get('[data-test="toast"]').text()).toContain('Salvo.');

    await wrapper.get('[aria-label="Fechar aviso"]').trigger('click');
    expect(wrapper.findAll('[data-test="toast"]')).toHaveLength(0);
  });
});

describe('useForm', () => {
  it('põe os erros 422 em cada campo', async () => {
    const form = useForm({ email: '' });

    await form.submit(async () => {
      throw new ApiError(422, 'x', { email: ['E-mail inválido.'] });
    });

    expect(form.error('email')).toBe('E-mail inválido.');
    expect(form.message).toBe('');
    expect(form.processing).toBe(false);
  });

  it('outros erros viram a mensagem geral', async () => {
    const form = useForm({ email: '' });

    await form.submit(async () => {
      throw new ApiError(500, 'Não foi possível concluir agora.');
    });

    expect(form.message).toBe('Não foi possível concluir agora.');
  });
});

describe('useUrlQuery', () => {
  it('lê e escreve os filtros na URL, tirando o que é padrão', async () => {
    const router = routerAt('/contatos?busca=ana');
    await router.isReady();
    let query!: ReturnType<typeof useUrlQuery<{ busca: string; situacao: string }>>;
    mount(defineComponent({ setup: () => { query = useUrlQuery({ busca: '', situacao: 'ativos' }); return () => null; } }), { global: { plugins: [router] } });

    expect(query.busca).toBe('ana');
    expect(query.situacao).toBe('ativos');

    query.set({ situacao: 'inativos', busca: '' });
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ situacao: 'inativos' });
    expect(query.situacao).toBe('inativos');
  });
});

describe('lookupPostalCode', () => {
  afterEach(() => vi.unstubAllGlobals());

  it('traz o endereço do ViaCEP e ignora CEP incompleto', async () => {
    const fetchMock = vi.fn().mockResolvedValue(new Response(JSON.stringify({ cep: '90010-000', logradouro: 'Rua X', bairro: 'Centro', localidade: 'Porto Alegre', uf: 'RS', ibge: '4314902' })));
    vi.stubGlobal('fetch', fetchMock);

    expect(await lookupPostalCode('123')).toBeNull();
    expect(await lookupPostalCode('90010-000')).toMatchObject({ city: 'Porto Alegre', state: 'RS', ibge: '4314902', cityId: 4314902, stateId: 43 });
    expect(fetchMock).toHaveBeenCalledWith('https://viacep.com.br/ws/90010000/json/');
  });
});
