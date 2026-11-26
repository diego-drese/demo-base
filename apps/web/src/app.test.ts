import { flushPromises, mount as baseMount, RouterLinkStub } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import HomeView from './views/HomeView.vue';

const mount = (component: typeof HomeView) => baseMount(component, { global: { stubs: { RouterLink: RouterLinkStub } } });

describe('HomeView', () => {
  afterEach(() => vi.unstubAllGlobals());

  it('mostra que a API está conectada', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({ name: 'Demo Base', timezone: 'America/Sao_Paulo' }), { status: 200 })));

    const wrapper = mount(HomeView);
    await flushPromises();

    expect(wrapper.get('[data-test="system"]').text()).toContain('Demo Base');
  });

  it('mostra o erro quando a API não responde', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')));

    const wrapper = mount(HomeView);
    await flushPromises();

    expect(wrapper.get('[data-test="error"]').text()).toContain('Sem conexão');
  });
});
