import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import UiAvatarUpload from './UiAvatarUpload.vue';
import UiCheckboxGroups from './UiCheckboxGroups.vue';
import UiDateRange from './UiDateRange.vue';
import UiField from './UiField.vue';
import UiFormGroup from './UiFormGroup.vue';
import UiMoneyInput from './UiMoneyInput.vue';
import UiPasswordInput from './UiPasswordInput.vue';
import UiRichText from './UiRichText.vue';

describe('UiField', () => {
  it('liga o rótulo ao campo e mostra o erro do servidor', () => {
    const wrapper = mount(UiField, { props: { label: 'E-mail', modelValue: '', error: 'Obrigatório.' } });
    const input = wrapper.get('input');

    expect(wrapper.get('label').attributes('for')).toBe(input.attributes('id'));
    expect(input.attributes('aria-invalid')).toBe('true');
    expect(wrapper.text()).toContain('Obrigatório.');
  });

  it('com máscara, mostra formatado e devolve só os dígitos', async () => {
    const wrapper = mount(UiField, { props: { label: 'CPF', mask: 'cpf', modelValue: '' } });
    const input = wrapper.get('input');

    await input.setValue('12345678909');

    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual(['12345678909']);
    expect((input.element as HTMLInputElement).value).toBe('123.456.789-09');
  });

  it('avisa CPF com dígito errado antes de enviar', () => {
    const wrapper = mount(UiField, { props: { label: 'CPF', mask: 'cpf_cnpj', modelValue: '12345678900' } });

    expect(wrapper.text()).toContain('CPF inválido.');
  });
});

describe('UiMoneyInput', () => {
  it('digita como app de banco e devolve centavos', async () => {
    const wrapper = mount(UiMoneyInput, { props: { modelValue: null } });
    const input = wrapper.get('input');

    await input.setValue('123456');

    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([123456]);
    expect((input.element as HTMLInputElement).value).toBe('1.234,56');
  });

  it('mostra o valor que veio da API (centavos)', () => {
    const wrapper = mount(UiMoneyInput, { props: { modelValue: 500 } });

    expect((wrapper.get('input').element as HTMLInputElement).value).toBe('5,00');
  });
});

describe('UiPasswordInput', () => {
  it('mostra e oculta a senha', async () => {
    const wrapper = mount(UiPasswordInput, { props: { label: 'Senha', modelValue: 'x' } });

    expect(wrapper.get('input').attributes('type')).toBe('password');
    await wrapper.get('[data-test="password-toggle"]').trigger('click');
    expect(wrapper.get('input').attributes('type')).toBe('text');
  });
});

describe('UiFormGroup', () => {
  it('entrega o id ao controle e mostra o erro', () => {
    const wrapper = mount(UiFormGroup, {
      props: { label: 'Cidade', error: 'Escolha a cidade.' },
      slots: { default: `<template #default="{ id }"><input :id="id" /></template>` },
    });

    expect(wrapper.get('label').attributes('for')).toBe(wrapper.get('input').attributes('id'));
    expect(wrapper.get('[role="alert"]').text()).toBe('Escolha a cidade.');
  });
});

describe('UiDateRange', () => {
  it('aplica um atalho e limpa', async () => {
    const wrapper = mount(UiDateRange, { props: { modelValue: { from: '', to: '' } } });

    await wrapper.get('[data-test="date-preset-hoje"]').trigger('click');
    const range = wrapper.emitted('update:modelValue')?.at(-1)?.[0] as { from: string; to: string };
    expect(range.from).toMatch(/^\d{4}-\d{2}-\d{2}$/);
    expect(range.from).toBe(range.to);

    await wrapper.setProps({ modelValue: range });
    await wrapper.get('[data-test="date-clear"]').trigger('click');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([{ from: '', to: '' }]);
  });

  it('avisa quando o início é depois do fim', () => {
    const wrapper = mount(UiDateRange, { props: { modelValue: { from: '2026-12-01', to: '2026-11-01' } } });

    expect(wrapper.text()).toContain('A data inicial é depois da final.');
  });
});

describe('UiRichText', () => {
  it('mostra o texto e a barra de formatação', async () => {
    const wrapper = mount(UiRichText, { props: { modelValue: '<p>Olá <strong>mundo</strong></p>' }, attachTo: document.body });
    await flushPromises();

    expect(wrapper.get('[role="toolbar"]').findAll('button').length).toBeGreaterThan(5);
    expect(wrapper.html()).toContain('<strong>mundo</strong>');
    wrapper.unmount();
  });
});

describe('UiCheckboxGroups', () => {
  const groups = [
    { label: 'Cadastros', options: [{ value: 'a.view', label: 'Ver A' }, { value: 'a.manage', label: 'Alterar A' }] },
    { label: 'Admin', options: [{ value: 'u.view', label: 'Ver usuários' }] },
  ];

  it('marca um item, o grupo todo e mostra o grupo meio marcado', async () => {
    const wrapper = mount(UiCheckboxGroups, { props: { groups, modelValue: ['a.view'] } });

    expect(wrapper.get('[data-test="checkbox-count"]').text()).toBe('1 de 3 marcadas');
    const toggle = wrapper.get('[data-test="group-Cadastros"] [data-test="group-toggle"]');
    expect((toggle.element as HTMLInputElement).indeterminate).toBe(true);

    await toggle.trigger('change');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([['a.view', 'a.manage']]);

    await wrapper.setProps({ modelValue: ['a.view', 'a.manage'] });
    await wrapper.get('[data-test="group-Cadastros"] [data-test="group-toggle"]').trigger('change');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([[]]);

    // O grupo acabou de ser desmarcado (lista vazia): marcar um item de outro grupo deixa só ele.
    await wrapper.get('[data-test="option-u.view"]').trigger('change');
    expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([['u.view']]);
  });
});

describe('UiAvatarUpload', () => {
  it('sem foto mostra a inicial e só aceita imagem', async () => {
    const wrapper = mount(UiAvatarUpload, { props: { name: 'Ana Souza' } });

    expect(wrapper.text()).toContain('Escolher uma foto');
    expect(wrapper.find('[data-test="avatar-remove"]').exists()).toBe(false);

    const input = wrapper.get('[data-test="avatar-input"]');
    Object.defineProperty(input.element, 'files', { value: [new File(['x'], 'doc.pdf', { type: 'application/pdf' })] });
    await input.trigger('change');
    expect(wrapper.text()).toContain('A foto precisa ser JPG, PNG ou WEBP.');
  });

  it('com foto oferece trocar e tirar', async () => {
    const wrapper = mount(UiAvatarUpload, { props: { name: 'Ana', src: '/api/v1/avatars/1/256?v=1' } });

    expect(wrapper.text()).toContain('Trocar a foto');
    await wrapper.get('[data-test="avatar-remove"]').trigger('click');
    expect(wrapper.emitted('remove')).toHaveLength(1);
  });
});
