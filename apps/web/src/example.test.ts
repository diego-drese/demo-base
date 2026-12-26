import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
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
      by_day: { from: '2026-06-28', to: '2026-12-24', weeks: 26, days: [{ date: '2026-12-20', count: 3 }, { date: '2026-12-24', count: 1 }] },
      by_tag: { labels: ['VIP'], data: [4] },
    },
  })),
}));

const { default: ContactsDashboardView } = await import('./views/example/ContactsDashboardView.vue');
const { default: HomeView } = await import('./views/HomeView.vue');
const { useSessionStore } = await import('@demo-base/auth');

describe('painel de contatos (exemplo)', () => {
  it('mostra os números, que levam à lista filtrada, os quatro gráficos e o calendário de atividade', async () => {
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });
    const wrapper = mount(ContactsDashboardView, { global: { plugins: [router] } });
    await flushPromises();

    const stats = wrapper.get('[data-test="contacts-stats"]');
    expect(stats.text()).toContain('42');
    expect(stats.text()).toMatch(/R\$\s15\.950,00/);
    expect(stats.find('a[href="/cadastros/contatos?situacao=empresas"]').exists()).toBe(true);
    expect(wrapper.findAll('canvas')).toHaveLength(4);
  });
});

describe('gráficos no Início (exemplo de permissão)', () => {
  const me = (permissions: string[]) => ({
    user: { id: 1, name: 'Ana', email: 'ana@empresa.com', avatar: null, home_path: null, is_superadmin: false },
    role: { key: 'vendas', name: 'Vendas' }, permissions, mfa: { required: false, enabled: false, passed: true }, product: { name: 'Demo Base' },
  });

  async function home(permissions: string[]) {
    const pinia = createPinia();
    setActivePinia(pinia);
    useSessionStore().apply(me(permissions));
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });
    const wrapper = mount(HomeView, { global: { plugins: [pinia, router] } });
    await flushPromises();

    return wrapper;
  }

  it('sem a permissão, só as boas-vindas; com ela, os gráficos', async () => {
    const without = await home(['example.contacts.view']);
    expect(without.text()).toContain('Boas-vindas');
    expect(without.find('[data-test="home-charts"]').exists()).toBe(false);

    const withIt = await home(['example.dashboard.view']);
    expect(withIt.find('[data-test="home-charts"]').exists()).toBe(true);
    expect(withIt.findAll('canvas')).toHaveLength(2);
  });
});

