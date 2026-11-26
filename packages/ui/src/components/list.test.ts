import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import UiChips from './UiChips.vue';
import UiConfirmButton from './UiConfirmButton.vue';
import UiDataTable from './UiDataTable.vue';
import UiDrawer from './UiDrawer.vue';
import UiDropzone from './UiDropzone.vue';
import UiPagination from './UiPagination.vue';
import UiStatCard from './UiStatCard.vue';

const stubs = { global: { stubs: { RouterLink: RouterLinkStub } } };

describe('UiDataTable', () => {
  const columns = [
    { key: 'name', label: 'Nome', kind: 'strong' as const, sortable: true },
    { key: 'limit', label: 'Limite', kind: 'money' as const },
    { key: 'status', label: 'Situação', kind: 'badge' as const },
    { key: 'active', label: 'Ativo', kind: 'boolean' as const },
  ];
  const rows = [
    { id: 1, name: 'Ana', limit: 123456, status: { text: 'Em dia', tone: 'success' as const }, active: true },
    { id: 2, name: 'Bruno', limit: null, status: null, active: false },
  ];

  it('mostra cada valor pelo tipo da coluna', () => {
    const wrapper = mount(UiDataTable, { props: { columns, rows }, ...stubs });
    const first = wrapper.get('[data-test="row-1"]').text().replace(/\s/g, ' ');

    expect(first).toContain('Ana');
    expect(first).toContain('R$ 1.234,56');
    expect(first).toContain('Em dia');
    expect(first).toContain('Sim');
    expect(wrapper.get('[data-test="row-2"]').text()).toContain('—');
  });

  it('abre a linha, ordena e marca todas', async () => {
    const wrapper = mount(UiDataTable, { props: { columns, rows, openable: true, selectable: true, selected: [] }, ...stubs });

    await wrapper.get('[data-test="row-2"]').trigger('click');
    expect(wrapper.emitted('open')).toEqual([[2]]);

    await wrapper.get('thead button').trigger('click');
    expect(wrapper.emitted('sort')).toEqual([['name']]);

    await wrapper.get('[aria-label="Marcar todas"]').trigger('change');
    expect(wrapper.emitted('update:selected')?.at(-1)).toEqual([[1, 2]]);
  });

  it('lista vazia mostra a mensagem', () => {
    const wrapper = mount(UiDataTable, { props: { columns, rows: [], empty: 'Nenhum contato.' }, ...stubs });

    expect(wrapper.text()).toContain('Nenhum contato.');
  });
});

describe('UiChips e UiPagination', () => {
  it('troca o filtro rápido', async () => {
    const wrapper = mount(UiChips, { props: { options: [{ key: 'todos', label: 'Todos', count: 3 }, { key: 'ativos', label: 'Ativos', count: 2 }], modelValue: 'todos' } });

    await wrapper.get('[data-test="chip-ativos"]').trigger('click');
    expect(wrapper.emitted('update:modelValue')).toEqual([['ativos']]);
  });

  it('mostra a faixa e vai para a próxima página', async () => {
    const wrapper = mount(UiPagination, { props: { total: 120, pages: 5, page: 1, pageSize: 25 } });

    expect(wrapper.text()).toContain('1–25 de 120');
    await wrapper.findAll('button').find((b) => b.text() === 'Próxima')!.trigger('click');
    expect(wrapper.emitted('update:page')).toEqual([[2]]);
  });
});

describe('UiConfirmButton', () => {
  it('pede confirmação antes de rodar a ação', async () => {
    const action = vi.fn();
    const wrapper = mount(UiConfirmButton, { props: { action }, slots: { default: 'Remover' } });

    await wrapper.get('button').trigger('click');
    expect(action).not.toHaveBeenCalled();
    expect(wrapper.get('[data-test="confirm"]').text()).toContain('Tem certeza?');

    await wrapper.findAll('button').find((b) => b.text() === 'Sim, confirmar')!.trigger('click');
    // A ação roda assíncrona (o botão mostra "carregando"): espera terminar antes de conferir.
    await flushPromises();
    expect(action).toHaveBeenCalledOnce();
  });
});

describe('UiDrawer', () => {
  it('fecha com Esc', async () => {
    const wrapper = mount(UiDrawer, { props: { open: true, title: 'Detalhes' }, slots: { default: 'conteúdo' }, attachTo: document.body });
    await nextTick();

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    expect(wrapper.emitted('close')).toHaveLength(1);
    wrapper.unmount();
  });
});

describe('UiDropzone', () => {
  it('recusa arquivo maior que o limite e envia os outros', async () => {
    const send = vi.fn(async (_file: File, progress: (p: number) => void) => progress(100));
    const wrapper = mount(UiDropzone, { props: { send, maxMb: 1 } });
    const big = new File([new Uint8Array(2 * 1024 * 1024)], 'grande.pdf');
    const small = new File(['oi'], 'pequeno.txt');
    const input = wrapper.get('input[type="file"]');
    Object.defineProperty(input.element, 'files', { value: [big, small] });

    await input.trigger('change');
    expect(wrapper.text()).toContain('Maior que 1 MB.');

    await wrapper.get('[data-test="dropzone-send"]').trigger('click');
    await vi.waitFor(() => expect(wrapper.emitted('sent')).toBeTruthy());
    expect(send).toHaveBeenCalledOnce();
    expect(send.mock.calls[0]?.[0].name).toBe('pequeno.txt');
  });
});

describe('UiStatCard', () => {
  it('com número, leva para a lista; com zero, fica neutro', () => {
    const withLink = mount(UiStatCard, { props: { count: 10, label: 'Vencidos', tone: 'danger', to: '/contatos?situacao=vencidos' }, ...stubs });
    expect(withLink.findComponent(RouterLinkStub).props('to')).toBe('/contatos?situacao=vencidos');
    expect(withLink.text()).toContain('Ver a lista');

    const zero = mount(UiStatCard, { props: { count: 0, label: 'Vencidos', tone: 'danger' }, ...stubs });
    expect(zero.get('p').classes()).toContain('text-primary');
  });
});
