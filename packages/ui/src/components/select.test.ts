import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { Select2Page, SelectOption } from '../types';
import UiSelect from './UiSelect.vue';
import UiSelect2 from './UiSelect2.vue';

const options: SelectOption[] = [
  { value: 'RS', label: 'Rio Grande do Sul' },
  { value: 'SC', label: 'Santa Catarina' },
  { value: 'PR', label: 'Paraná' },
];

describe('UiSelect', () => {
  it('abre, filtra pela busca e escolhe um', async () => {
    const wrapper = mount(UiSelect, { props: { options, modelValue: '' }, attachTo: document.body });

    await wrapper.get('[role="combobox"]').trigger('click');
    await wrapper.get('[data-test="select-search"]').setValue('santa');
    expect(wrapper.findAll('[role="option"]').map((o) => o.text())).toEqual(['Santa Catarina']);

    await wrapper.get('[data-test="select-option-SC"]').trigger('mousedown');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual(['SC']);
    wrapper.unmount();
  });

  it('múltiplo: escolhidos viram etiquetas e saem pelo ×', async () => {
    const wrapper = mount(UiSelect, { props: { options, multiple: true, modelValue: ['RS', 'SC'] } });

    expect(wrapper.findAll('[data-test="select-tag"]').map((t) => t.text())).toEqual(['Rio Grande do Sul×', 'Santa Catarina×']);
    await wrapper.get('[aria-label="Tirar Rio Grande do Sul"]').trigger('click');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([['SC']]);
  });
});

/** Fonte falsa de 5.570 "cidades", 2 por estado conhecido; filtra por estado (dependência) e por texto. */
const cities = [
  { value: 1, label: 'Porto Alegre', uf: 'RS' },
  { value: 2, label: 'Pelotas', uf: 'RS' },
  { value: 3, label: 'Florianópolis', uf: 'SC' },
  { value: 4, label: 'Joinville', uf: 'SC' },
];

function makeSource() {
  const search = vi.fn(async (query: string, params: Record<string, unknown>, limit: number): Promise<Select2Page> => {
    const states = (params.states as string[] | undefined) ?? [];
    const found = cities.filter((c) => (!states.length || states.includes(c.uf)) && c.label.toLowerCase().includes(query.toLowerCase()));

    return { items: found.slice(0, limit).map((c) => ({ value: c.value, label: c.label, hint: c.uf })), total: query ? found.length : 5570 };
  });
  const resolve = vi.fn(async (values: (string | number)[], params: Record<string, unknown>): Promise<SelectOption[]> => {
    const states = (params.states as string[] | undefined) ?? [];

    return cities.filter((c) => values.includes(c.value) && (!states.length || states.includes(c.uf))).map((c) => ({ value: c.value, label: c.label }));
  });

  return { search, resolve };
}

describe('UiSelect2', () => {
  beforeEach(() => vi.useFakeTimers());
  afterEach(() => vi.useRealTimers());

  it('busca no servidor com limite e espera parar de digitar', async () => {
    const { search, resolve } = makeSource();
    const wrapper = mount(UiSelect2, { props: { search, resolve, limit: 2, modelValue: '' }, attachTo: document.body });

    await wrapper.get('[role="combobox"]').trigger('click');
    await vi.advanceTimersByTimeAsync(300);
    expect(search).toHaveBeenLastCalledWith('', {}, 2);
    expect(wrapper.findAll('[role="option"]')).toHaveLength(2);
    expect(wrapper.get('[data-test="select-footer"]').text()).toBe('mostrando 2 de 5.570, continue digitando');

    await wrapper.get('[data-test="select-search"]').setValue('j');
    await wrapper.get('[data-test="select-search"]').setValue('jo');
    await vi.advanceTimersByTimeAsync(300);
    expect(search).toHaveBeenCalledTimes(2);
    expect(wrapper.findAll('[role="option"]').map((o) => o.text())).toEqual(['JoinvilleSC']);
    wrapper.unmount();
  });

  it('dependente: tirar o estado tira as cidades dele', async () => {
    const { search, resolve } = makeSource();
    const wrapper = mount(UiSelect2, { props: { search, resolve, multiple: true, params: { states: ['RS', 'SC'] }, modelValue: [1, 3] } });
    await flushPromises();
    expect(wrapper.findAll('[data-test="select-tag"]').map((t) => t.text())).toEqual(['Porto Alegre×', 'Florianópolis×']);

    await wrapper.setProps({ params: { states: ['SC'] } });
    await flushPromises();

    expect(resolve).toHaveBeenLastCalledWith([1, 3], { states: ['SC'] });
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([[3]]);
  });

  it('valor posto pelo código (o CEP preencheu) mostra o nome, não o número', async () => {
    const { search, resolve } = makeSource();
    const wrapper = mount(UiSelect2, { props: { search, resolve, modelValue: '' } });
    await flushPromises();

    await wrapper.setProps({ modelValue: 3 });
    await flushPromises();

    expect(resolve).toHaveBeenLastCalledWith([3], {});
    expect(wrapper.get('[role="combobox"]').text()).toContain('Florianópolis');
  });

  it('enquanto falta o campo de que depende, fica bloqueado com o aviso', () => {
    const { search, resolve } = makeSource();
    const wrapper = mount(UiSelect2, { props: { search, resolve, modelValue: '', waitingText: 'Escolha o estado primeiro.' } });

    expect(wrapper.get('[role="combobox"]').attributes('aria-disabled')).toBe('true');
    expect(wrapper.text()).toContain('Escolha o estado primeiro.');
  });
});
