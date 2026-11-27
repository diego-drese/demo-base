import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';

let pushKey: string | null = null;
vi.mock('./push', async (original) => ({
  ...(await original<typeof import('./push')>()),
  pushOffer: vi.fn(async () => pushKey),
  enablePush: vi.fn(async () => true),
}));

const { default: InstallInvite } = await import('./InstallInvite.vue');
const { default: InstallCard } = await import('./InstallCard.vue');
const { dismissInvite, INVITE_DAYS, installState, showInviteAgain } = await import('./install');

function fakePrompt(outcome: 'accepted' | 'dismissed' = 'accepted') {
  return Object.assign(new Event('beforeinstallprompt'), { prompt: vi.fn(async () => undefined), userChoice: Promise.resolve({ outcome }) });
}

async function invite(path = '/') {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: defineComponent({ render: () => null }) }] });
  await router.push(path);
  const wrapper = mount(InstallInvite, { props: { delay: 0 }, global: { plugins: [router] } });
  await new Promise((resolve) => setTimeout(resolve, 0));
  await flushPromises();

  return wrapper;
}

function userAgent(value: string): void {
  Object.defineProperty(navigator, 'userAgent', { value, configurable: true });
}

/** ADR-034: o convite de instalar o app e o cartão no perfil. */
describe('instalar como app', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    localStorage.clear();
    Object.assign(installState, { prompt: null, installed: false, inviteForced: false, dismissedUntil: 0 });
    pushKey = null;
    userAgent('Mozilla/5.0 (Windows NT 10.0) Chrome/130');
  });

  it('com o "Instalar" do navegador, o convite oferece instalar e depois os avisos', async () => {
    installState.prompt = fakePrompt() as never;
    const wrapper = await invite();
    expect(wrapper.get('[data-test="install-invite"]').attributes('data-mode')).toBe('install');

    pushKey = 'chave';
    await wrapper.get('[data-test="invite-install"]').trigger('click');
    await flushPromises();
    expect(installState.installed).toBe(true);
    expect(wrapper.get('[data-test="install-invite"]').attributes('data-mode')).toBe('enable');
  });

  it('no iPhone mostra os passos do Safari', async () => {
    userAgent('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Safari/604.1');
    const wrapper = await invite();
    expect(wrapper.get('[data-test="install-invite"]').attributes('data-mode')).toBe('ios');
    await wrapper.get('[data-test="invite-ios"]').trigger('click');
    expect(wrapper.find('[data-test="ios-steps"]').exists()).toBe(true);
  });

  it('"Agora não" esconde por 7 dias neste navegador, e o perfil mostra de novo', async () => {
    installState.prompt = fakePrompt() as never;
    const wrapper = await invite();
    await wrapper.get('[data-test="invite-later"]').trigger('click');
    expect(wrapper.find('[data-test="install-invite"]').exists()).toBe(false);
    const until = Number(localStorage.getItem('demo-base.install-invite-until'));
    expect(Math.round((until - Date.now()) / 86_400_000)).toBe(INVITE_DAYS);

    showInviteAgain();
    await flushPromises();
    expect(wrapper.find('[data-test="install-invite"]').exists()).toBe(true);
    dismissInvite();
  });

  it('não aparece no perfil, nas notificações e na ajuda, nem sem nada a oferecer', async () => {
    installState.prompt = fakePrompt() as never;
    for (const path of ['/perfil', '/notificacoes', '/ajuda/inicio']) expect((await invite(path)).find('[data-test="install-invite"]').exists()).toBe(false);

    installState.prompt = null;
    expect((await invite()).find('[data-test="install-invite"]').exists()).toBe(false);
  });

  it('o cartão do perfil diz se está instalado ou como instalar em cada aparelho', async () => {
    expect(mount(InstallCard).find('[data-test="install-desktop"]').exists()).toBe(true);
    userAgent('Mozilla/5.0 (Linux; Android 14) Chrome/130 Mobile');
    expect(mount(InstallCard).find('[data-test="install-android"]').exists()).toBe(true);
    installState.prompt = fakePrompt() as never;
    expect(mount(InstallCard).find('[data-test="install-app"]').exists()).toBe(true);
    installState.installed = true;
    expect(mount(InstallCard).get('[data-test="install-status"]').text()).toContain('Instalado');
  });
});
