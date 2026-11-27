import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h, provide, ref } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import { SCREEN_HELP, UiPageHeader } from '@demo-base/ui';
import { routes } from './router';

const calls: string[] = [];
vi.mock('@demo-base/api-client', async (original) => ({
  ...(await original<typeof import('@demo-base/api-client')>()),
  api: vi.fn(async (_method: string, path: string) => {
    calls.push(path);

    return { data: { html: '<h1>Usuários</h1><p>Veja <a href="/administracao/perfis">Perfis</a>.</p>' } };
  }),
}));

/** Bloco 18: a ajuda de cada tela e a central de ajuda (ADR-032). */
describe('ajuda das telas', () => {
  it('toda tela dentro da moldura tem a chave da ajuda', () => {
    const children = routes.find((route) => route.path === '/')?.children ?? [];
    const without = children
      .filter((route) => route.component !== undefined || route.components !== undefined)
      .filter((route) => !['help', 'not-found', 'dev.catalog'].includes(String(route.name)))
      .filter((route) => !route.meta?.help)
      .map((route) => route.path);

    expect(without).toEqual([]);
  });

  it('o cabeçalho mostra o "?" só quando a tela tem ajuda', async () => {
    const open = vi.fn();
    const Host = (key: string | null) =>
      defineComponent({
        setup() {
          provide(SCREEN_HELP, { key: ref(key), open });

          return () => h(UiPageHeader, { title: 'Usuários' });
        },
      });

    expect(mount(Host(null)).find('[data-test="screen-help"]').exists()).toBe(false);
    const wrapper = mount(Host('usuarios'));
    await wrapper.get('[data-test="screen-help"]').trigger('click');
    expect(open).toHaveBeenCalledOnce();
  });

  it('a gaveta busca a ajuda da tela e os links abrem dentro do app', async () => {
    const { HelpDrawer } = await import('@demo-base/auth');
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });
    const wrapper = mount(HelpDrawer, { props: { open: true, helpKey: 'usuarios' }, global: { plugins: [router] }, attachTo: document.body });
    await flushPromises();

    expect(calls).toContain('/help/screens/usuarios');
    document.querySelector<HTMLAnchorElement>('[data-test="help-text"] a')?.click();
    await flushPromises();
    expect(router.currentRoute.value.path).toBe('/administracao/perfis');
    expect(wrapper.emitted('close')).toBeTruthy();
    wrapper.unmount();
  });
});
