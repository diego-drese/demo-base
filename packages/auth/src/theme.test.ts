import { createPinia, setActivePinia } from 'pinia';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { loadBrand } from './brand';
import { useSessionStore } from './session';
import { applyTheme, currentTheme, DEFAULT_THEME, initialTheme, THEME_STORAGE_KEY } from './theme';

/** ADR-028: o tema de cada pessoa e a aparência da instalação. */
describe('tema e aparência', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    delete document.documentElement.dataset.theme;
    document.head.innerHTML = '<meta name="theme-color" content="#fff"><link rel="icon" href="/favicon.svg">';
    window.localStorage.clear();
  });
  afterEach(() => vi.unstubAllGlobals());

  it('claro e escuro marcam o <html> e ficam no navegador; o automático tira a marca', () => {
    applyTheme('dark');
    expect(document.documentElement.dataset.theme).toBe('dark');
    expect(window.localStorage.getItem(THEME_STORAGE_KEY)).toBe('dark');

    applyTheme('auto');
    expect(document.documentElement.dataset.theme).toBeUndefined();
    expect(currentTheme()).toBe('auto');
  });

  it('quem ainda não escolheu abre no escuro; o automático só vale para quem o escolheu', () => {
    expect(DEFAULT_THEME).toBe('dark');
    expect(initialTheme(null)).toBe('dark');
    expect(initialTheme('qualquer coisa')).toBe('dark');
    expect(initialTheme('auto')).toBe('auto');
    expect(initialTheme('light')).toBe('light');
  });

  it('a sessão aplica o tema que a pessoa escolheu em outro aparelho', () => {
    useSessionStore().apply({
      user: { id: 1, name: 'Ana', email: 'a@x.com', avatar: null, home_path: null, is_superadmin: false },
      role: null,
      permissions: [],
      mfa: { required: false, enabled: false, passed: true },
      preferences: { theme: 'light' },
      product: { name: 'X' },
    });

    expect(document.documentElement.dataset.theme).toBe('light');
  });

  it('carrega o CSS das cores, o nome, a logo e o ícone da instalação', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({ data: { product_name: 'Loja do João', version: 'v1', tokens: '/api/v1/brand/tokens.css?v=v1', logo: '/api/v1/brand/logo?v=v1', icon: '/api/v1/brand/icon?v=v1', theme_color: { light: '#F4F6F9', dark: '#0B1220' } } }))));

    await loadBrand();

    expect((document.getElementById('brand-tokens') as HTMLLinkElement).getAttribute('href')).toBe('/api/v1/brand/tokens.css?v=v1');
    expect(document.querySelector('link[rel="icon"]')?.getAttribute('href')).toBe('/api/v1/brand/icon?v=v1');
    const session = useSessionStore();
    expect(session.productName).toBe('Loja do João');
    expect(session.logo).toBe('/api/v1/brand/logo?v=v1');
  });

  it('sem a API no ar, ficam os padrões', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')));

    expect(await loadBrand()).toBeNull();
    expect(document.getElementById('brand-tokens')).toBeNull();
  });
});
