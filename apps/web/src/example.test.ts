import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';

// EXEMPLO (ADR-026): make remove-example apaga este arquivo junto com o painel.
vi.mock('@demo-base/api-client', async (original) => ({
  ...(await original<typeof import('@demo-base/api-client')>()),
  api: vi.fn(async () => ({
    data: {
      total: 60, people: 42, companies: 18, new_this_month: 5, credit_limit_cents: 1595000,
      by_month: { labels: ['out/26', 'nov/26'], data: [3, 5] },
      by_state: { labels: ['RS', 'SC'], data: [10, 7] },
      by_tag: { labels: ['VIP'], data: [4] },
    },
  })),
}));

const { default: ContactsDashboardView } = await import('./views/example/ContactsDashboardView.vue');

describe('painel de contatos (exemplo)', () => {
  it('mostra os números, que levam à lista filtrada, e os três gráficos', async () => {
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });
    const wrapper = mount(ContactsDashboardView, { global: { plugins: [router] } });
    await flushPromises();

    const stats = wrapper.get('[data-test="contacts-stats"]');
    expect(stats.text()).toContain('42');
    expect(stats.text()).toMatch(/R\$\s15\.950,00/);
    expect(stats.find('a[href="/cadastros/contatos?situacao=empresas"]').exists()).toBe(true);
    expect(wrapper.findAll('canvas')).toHaveLength(3);
  });
});
