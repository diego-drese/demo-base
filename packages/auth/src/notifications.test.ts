import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';

const calls: { method: string; path: string; body?: unknown }[] = [];
let items = [
  { id: 2, type: 'security.new_device', title: 'Aparelho novo', body: 'Chrome no macOS', url: '/nao-fui-eu/abc', critical: true, read: false, created_at: '2026-11-26T10:00:00-03:00' },
  { id: 1, type: 'general.test', title: 'Teste', body: null, url: null, critical: false, read: false, created_at: '2026-11-26T09:00:00-03:00' },
];
vi.mock('@demo-base/api-client', async (original) => ({
  ...(await original<typeof import('@demo-base/api-client')>()),
  api: vi.fn(async (method: string, path: string, body?: unknown) => {
    calls.push({ method, path, body });
    if (path.startsWith('/me/notifications?')) return { data: items, meta: { unread: items.filter((i) => !i.read).length, page: 1, pages: 1 } };
    if (path === '/me/notifications/unread') return { data: { unread: 7 } };
    if (path.endsWith('/read')) return { data: { unread: 1 } };
    if (path === '/me/notifications/read-all') {
      items = items.map((i) => ({ ...i, read: true }));
      return { data: { unread: 0 } };
    }
    return { data: {} };
  }),
}));

const { default: NotificationsView } = await import('./views/NotificationsView.vue');
const { useNotificationsStore } = await import('./notifications');

/** ADR-029: o sino e a central de notificações. */
describe('central de notificações', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    calls.length = 0;
  });

  it('o sino pergunta as não lidas e para ao sair', async () => {
    const store = useNotificationsStore();
    store.start();
    await flushPromises();
    expect(store.unread).toBe(7);
    store.stop();
    expect(store.timer).toBeNull();
  });

  it('abrir marca como lida e vai para o endereço; marcar todas zera o sino', async () => {
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });
    await router.push('/notificacoes');
    const wrapper = mount(NotificationsView, { global: { plugins: [router] } });
    await flushPromises();

    expect(wrapper.findAll('[data-test^="notification-"]')).toHaveLength(2);
    expect(wrapper.text()).toContain('importante');

    await wrapper.get('[data-test="notification-2"] button').trigger('click');
    await flushPromises();
    expect(calls.some((c) => c.method === 'POST' && c.path === '/me/notifications/2/read')).toBe(true);
    expect(router.currentRoute.value.path).toBe('/nao-fui-eu/abc');

    await wrapper.get('[data-test="read-all"]').trigger('click');
    await flushPromises();
    expect(useNotificationsStore().unread).toBe(0);
  });
});
