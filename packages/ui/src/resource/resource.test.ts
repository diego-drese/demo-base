import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import type { Detail, ListMeta, ResourceRow } from './types';

const calls: { method: string; path: string; body?: unknown }[] = [];
let handler: (method: string, path: string, body?: unknown) => unknown = () => ({});

vi.mock('@demo-base/api-client', async (original) => ({
  ...(await original<typeof import('@demo-base/api-client')>()),
  api: vi.fn(async (method: string, path: string, body?: unknown) => {
    calls.push({ method, path, body });

    return handler(method, path, body);
  }),
}));

const { default: ResourceScreen } = await import('./ResourceScreen.vue');

const meta: ListMeta = {
  total: 2,
  pages: 1,
  page: 1,
  columns: [
    { key: 'name', label: 'Nome', kind: 'strong', align: 'left', sortable: true },
    { key: 'limit', label: 'Limite', kind: 'money', align: 'right', sortable: false },
  ],
  situations: [
    { key: 'todos', label: 'Todos', count: 2 },
    { key: 'ativos', label: 'Ativos', count: 1 },
  ],
  situation: 'todos',
  filters: [{ key: 'cadastro', label: 'Cadastro', type: 'date_range' }],
  actions: [
    { key: 'novo', label: 'Novo', button: 'Salvar', explanation: null, destructive: false, scope: 'standalone', fields: [{ key: 'name', label: 'Nome', type: 'text', required: true, width: 'half' }, { key: 'limit', label: 'Limite', type: 'money', width: 'small' }] },
    { key: 'excluir', label: 'Excluir', button: 'Sim, excluir', explanation: 'Não dá para desfazer.', destructive: true, scope: 'bulk', fields: [] },
  ],
  exportable: true,
};
const rows: ResourceRow[] = [
  { id: 1, name: 'Ana', limit: 150000 },
  { id: 2, name: 'Bruno', limit: null },
];
const detail: Detail = {
  id: 1,
  title: 'Ana',
  subtitle: null,
  sections: [{ title: 'Dados', items: [{ label: 'Limite', value: 150000, kind: 'money' }] }],
  actions: [{ key: 'editar', label: 'Editar', button: 'Salvar', explanation: null, destructive: false, scope: 'record', values: { name: 'Ana' }, fields: [{ key: 'name', label: 'Nome', type: 'text' }] }],
};

async function screen(path = '/contatos') {
  const empty = defineComponent({ render: () => null });
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: empty }] });
  await router.push(path);
  const wrapper = mount(ResourceScreen, { props: { resource: 'contatos', title: 'Contatos' }, global: { plugins: [router] }, attachTo: document.body });
  await flushPromises();

  return { wrapper, router };
}

describe('ResourceScreen', () => {
  beforeEach(() => {
    calls.length = 0;
    document.body.innerHTML = '';
    handler = (method, path) => {
      if (method === 'GET' && path.startsWith('/resources/contatos/1')) return { data: detail };
      if (method === 'GET') return { data: rows, meta };

      return { data: { message: 'Salvo.', tone: 'success' } };
    };
  });

  it('ao trocar de tela (outro resource no mesmo componente), carrega a lista da tela nova', async () => {
    const { wrapper } = await screen('/contatos');
    handler = (_method, path) => (path.startsWith('/resources/aceites') ? { data: [{ id: 9, name: 'Carla' }], meta: { ...meta, total: 1 } } : { data: rows, meta });
    await wrapper.setProps({ resource: 'aceites', title: 'Aceites' });
    await flushPromises();

    expect(calls.at(-1)?.path).toBe('/resources/aceites?page=1&per_page=25');
    expect(wrapper.find('[data-test="row-9"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="row-1"]').exists()).toBe(false);
  });

  it('carrega a lista com os filtros da URL e mostra pílulas, colunas e o Novo', async () => {
    const { wrapper } = await screen('/contatos?situacao=ativos&busca=ana&cadastro_de=2026-01-01');

    expect(calls[0]?.path).toBe('/resources/contatos?situacao=ativos&busca=ana&cadastro_de=2026-01-01&page=1&per_page=25');
    expect(wrapper.text()).toContain('Todos 2');
    expect(wrapper.get('[data-test="row-1"]').text().replace(/\s/g, ' ')).toContain('R$ 1.500,00');
    expect(wrapper.find('[data-test="action-novo"]').exists()).toBe(true);
    expect(wrapper.get('[data-test="export-csv"]').attributes('href')).toBe('/api/v1/resources/contatos/export?situacao=ativos&busca=ana&cadastro_de=2026-01-01&formato=csv');
    wrapper.unmount();
  });

  it('ordenar e trocar a pílula mudam a URL e recarregam', async () => {
    const { wrapper, router } = await screen();

    await wrapper.get('thead button').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ ordem: 'name' });

    await wrapper.get('[data-test="chip-ativos"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ ordem: 'name', situacao: 'ativos' });
    expect(calls.at(-1)?.path).toContain('situacao=ativos');
    wrapper.unmount();
  });

  it('Novo abre o formulário do servidor e envia (dinheiro em centavos)', async () => {
    const { wrapper } = await screen();

    await wrapper.get('[data-test="action-novo"]').trigger('click');
    await flushPromises();
    const form = document.querySelector('[data-test="action-form-novo"]') as HTMLFormElement;
    const name = form.querySelector('input') as HTMLInputElement;
    name.value = 'Carla';
    name.dispatchEvent(new Event('input'));
    const money = form.querySelector('[data-test="money-input"]') as HTMLInputElement;
    money.value = '2500';
    money.dispatchEvent(new Event('input'));
    form.dispatchEvent(new Event('submit'));
    await flushPromises();

    expect(calls.find((call) => call.method === 'POST')).toEqual({ method: 'POST', path: '/resources/contatos/actions/novo', body: { name: 'Carla', limit: 2500 } });
    expect(wrapper.get('[data-test="outcome"]').text()).toBe('Salvo.');
    wrapper.unmount();
  });

  it('marcar linhas mostra as ações em lote', async () => {
    const { wrapper } = await screen();

    await wrapper.get('[aria-label="Marcar 2"]').trigger('change');
    expect(wrapper.get('[data-test="bulk"]').text()).toContain('1 marcado(s)');
    expect(wrapper.find('[data-test="bulk-excluir"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('abrir a linha mostra a ficha, com Editar já preenchido', async () => {
    const { wrapper, router } = await screen();

    await wrapper.get('[data-test="row-1"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ abrir: '1' });
    expect(document.querySelector('[data-test="detail-title"]')?.textContent).toBe('Ana');
    expect(document.querySelector('[data-test="record-detail"]')?.textContent?.replace(/\s/g, ' ')).toContain('R$ 1.500,00');

    (document.querySelector('[data-test="action-editar"]') as HTMLButtonElement).click();
    await flushPromises();
    expect((document.querySelector('[data-test="action-form-editar"] input') as HTMLInputElement).value).toBe('Ana');
    wrapper.unmount();
  });

  it('registro auditado: o Histórico carrega ao abrir e leva para a Auditoria', async () => {
    const audited: Detail = { ...detail, history: { type: 'contact', id: '1' } };
    const entries = [{ id: 9, when: '2026-11-26T14:32:00-03:00', actor: 'Ana Souza', action: 'Contato: alteração', changes: [{ field: 'Nome', before: 'Ana', after: 'Ana Lima' }], details: [] }];
    const previous = handler;
    handler = (method, path) => (path.startsWith('/audit/history/') ? { data: entries, more: false, all: '/plataforma/auditoria?tipo=contact&registro=1' } : path.endsWith('/1') ? { data: audited } : previous(method, path));
    const { wrapper } = await screen('/contatos?abrir=1');

    expect(calls.some((call) => call.path.startsWith('/audit/'))).toBe(false);
    (document.querySelector('[data-test="detail-history"] button') as HTMLButtonElement).click();
    await flushPromises();
    expect(calls.some((call) => call.path === '/audit/history/contact/1')).toBe(true);
    const text = document.querySelector('[data-test="detail-history"]')?.textContent ?? '';
    expect(text).toContain('Ana Souza');
    expect(text).toContain('Ana Lima');
    expect(document.querySelector('[data-test="detail-history"] a')?.getAttribute('href')).toBe('/plataforma/auditoria?tipo=contact&registro=1');
    handler = previous;
    wrapper.unmount();
  });

  it('sem history (não é super administrador) não há Histórico', async () => {
    const { wrapper } = await screen('/contatos?abrir=1');
    expect(document.querySelector('[data-test="record-detail"]')).not.toBeNull();
    expect(document.querySelector('[data-test="detail-history"]')).toBeNull();
    wrapper.unmount();
  });
});
