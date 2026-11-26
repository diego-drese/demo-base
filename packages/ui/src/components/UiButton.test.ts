import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import UiButton from './UiButton.vue';

describe('UiButton', () => {
  it('fica ocupado enquanto a ação roda e não deixa pedir duas vezes', async () => {
    let finish: () => void = () => undefined;
    let calls = 0;
    const action = () => {
      calls++;

      return new Promise<void>((resolve) => (finish = resolve));
    };
    const wrapper = mount(UiButton, { props: { action }, slots: { default: 'Salvar' } });

    await wrapper.trigger('click');
    await wrapper.trigger('click');

    expect(calls).toBe(1);
    expect(wrapper.attributes('aria-busy')).toBe('true');
    expect(wrapper.attributes('disabled')).toBeDefined();

    finish();
    await new Promise((resolve) => setTimeout(resolve));

    expect(wrapper.attributes('aria-busy')).toBeUndefined();
  });
});
