import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { createMemoryHistory, createRouter } from 'vue-router';
import { defineComponent } from 'vue';

const calls: { method: string; path: string; body?: unknown }[] = [];
vi.mock('@demo-base/api-client', async (original) => ({
  ...(await original<typeof import('@demo-base/api-client')>()),
  api: vi.fn(async (method: string, path: string, body?: unknown) => {
    calls.push({ method, path, body });
    if (path === '/system/cache') {
      return { data: { store: 'redis', groups: [{ key: 'menu', label: 'Menus', description: 'O menu de cada app.', ttl: 86400, cleared_at: null }] } };
    }
    if (path === '/system/cache/clear') return { data: { message: 'Cache limpo: Menus.' } };
    if (path === '/system/status') {
      return {
        data: {
          checks: [
            { key: 'database', label: 'Banco de dados', status: 'success', detail: 'MySQL 8.4' },
            { key: 'scheduler', label: 'Agendador', status: 'danger', detail: 'Parado' },
          ],
          info: [{ label: 'Ambiente', value: 'local' }],
          links: [{ label: 'Horizon (filas)', url: '/horizon' }],
          checked_at: '2026-11-26T10:00:00-03:00',
        },
      };
    }
    if (path === '/system/backups' && method === 'GET') {
      return { data: { enabled: true, disks: ['backups'], encrypted: false, backups: [{ disk: 'backups', path: 'x/2026-11-26-02-10-00.zip', name: '2026-11-26-02-10-00.zip', date: '2026-11-26T02:10:00-03:00', size: 2_500_000, download: '/api/v1/system/backups/download?disco=backups&arquivo=x' }] } };
    }

    return { data: { message: 'Backup pedido. Ele aparece aqui em alguns minutos.' } };
  }),
}));

const { default: HealthView } = await import('./views/system/HealthView.vue');
const { default: BackupsView } = await import('./views/system/BackupsView.vue');
const { default: CacheView } = await import('./views/system/CacheView.vue');
const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });

describe('painel do sistema', () => {
  it('Saúde mostra cada verificação com a cor e o atalho do Horizon', async () => {
    const wrapper = mount(HealthView, { global: { plugins: [router] } });
    await flushPromises();

    expect(wrapper.get('[data-test="check-database"]').text()).toContain('OK');
    expect(wrapper.get('[data-test="check-scheduler"]').text()).toContain('Problema');
    expect(wrapper.find('a[href="/horizon"]').exists()).toBe(true);
  });

  it('Backups lista com tamanho, link de baixar e pede um backup agora', async () => {
    const wrapper = mount(BackupsView, { global: { plugins: [router] } });
    await flushPromises();

    expect(wrapper.get('[data-test="backup-list"]').text()).toContain('2,4 MB');
    expect(wrapper.text()).toContain('não têm senha');
    await wrapper.get('[data-test="backup-run"]').trigger('click');
    await flushPromises();
    expect(calls.some((call) => call.method === 'POST' && call.path === '/system/backups')).toBe(true);
  });

  it('Cache lista os grupos e limpa um ou todos (ADR-035)', async () => {
    const wrapper = mount(CacheView, { global: { plugins: [router] } });
    await flushPromises();

    const row = wrapper.get('[data-test="cache-menu"]');
    expect(row.text()).toContain('Menus');
    expect(row.text()).toContain('1 dia(s)');
    expect(wrapper.text()).toContain('Redis');
    await row.get('button').trigger('click');
    await flushPromises();
    expect(calls.some((call) => call.path === '/system/cache/clear' && (call.body as { group: string }).group === 'menu')).toBe(true);

    await wrapper.get('[data-test="cache-clear-all"]').trigger('click');
    // "Tem certeza?": o primeiro botão confirma.
    await wrapper.get('[data-test="cache-clear-all"] button').trigger('click');
    await flushPromises();
    expect(calls.some((call) => call.path === '/system/cache/clear' && (call.body as { group: null }).group === null)).toBe(true);
  });
});
