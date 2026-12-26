import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { describe, expect, it, vi } from 'vitest';

const calls: { method: string; path: string; body?: unknown }[] = [];
const light = { action_primary: '#1F5FAE', brand_accent: '#0E7490', background_page: '#F4F6F9' };
const dark = { action_primary: '#60A5FA', brand_accent: '#22D3EE', background_page: '#0B1220' };
const appearance = {
  product_name: 'Demo',
  preset: 'azul',
  colors: light,
  dark_colors: dark,
  tokens: { action_primary: { variable: '--action-primary', label: 'Botão principal' }, brand_accent: { variable: '--brand-accent', label: 'Destaque' }, background_page: { variable: '--bg-page', label: 'Fundo' } },
  presets: {
    azul: { label: 'Azul', tokens: light, dark_tokens: dark },
    verde: { label: 'Verde', tokens: { ...light, action_primary: '#15803D' }, dark_tokens: { ...dark, action_primary: '#4ADE80' } },
  },
  files: { logo: null, icon: null },
};

vi.mock('@demo-base/api-client', async (original) => ({
  ...(await original<typeof import('@demo-base/api-client')>()),
  api: vi.fn(async (method: string, path: string, body?: unknown) => {
    calls.push({ method, path, body });

    return { data: method === 'PUT' ? { ...appearance, ...(body as object) } : appearance };
  }),
}));
const loadBrand = vi.fn(async () => null);
vi.mock('@demo-base/auth', async (original) => ({ ...(await original<typeof import('@demo-base/auth')>()), loadBrand }));

const { default: AppearanceView } = await import('./views/system/AppearanceView.vue');

describe('Administração → Aparência', () => {
  it('um tema pronto troca o claro e o escuro; salvar manda tudo e recarrega a aparência', async () => {
    setActivePinia(createPinia());
    const wrapper = mount(AppearanceView);
    await flushPromises();

    expect(wrapper.findAll('[data-test^="preset-"]')).toHaveLength(2);
    await wrapper.get('[data-test="preset-verde"]').trigger('click');
    // A prévia (a tela de entrar em miniatura) abre no escuro, que é o padrão.
    expect((wrapper.get('[data-test="preview"]').attributes('style') ?? '').toLowerCase()).toContain('--action-primary: #4ade80');
    expect(wrapper.get('[data-test="preview"]').text()).toContain('Acesse a sua conta');

    await wrapper.get('[data-test="mode-light"]').trigger('click');
    expect((wrapper.get('[data-test="preview"]').attributes('style') ?? '').toLowerCase()).toContain('--action-primary: #15803d');

    await wrapper.get('[data-test="appearance-save"]').trigger('click');
    await flushPromises();
    const put = calls.find((call) => call.method === 'PUT');
    expect(put?.path).toBe('/system/appearance');
    expect(put?.body).toMatchObject({ preset: 'verde', colors: { action_primary: '#15803D' }, dark_colors: { action_primary: '#4ADE80' } });
    expect(loadBrand).toHaveBeenCalled();
  });
});
