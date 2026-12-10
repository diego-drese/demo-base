import { defineStore } from 'pinia';
import { api, ApiError } from '@demo-base/api-client';
import { configureLocale } from '@demo-base/ui';
import { applyTheme, currentTheme, isThemeChoice, type ThemeChoice } from './theme';

export interface SessionUser {
  id: number;
  name: string;
  email: string;
  avatar: string | null;
  /** A tela que abre quando a pessoa entra (null = Início). */
  home_path: string | null;
  /** Super administrador: passa em tudo e vê o painel do sistema (ADR-019). */
  is_superadmin: boolean;
}

export interface Me {
  user: SessionUser;
  role: { key: string; name: string } | null;
  /** "*" = Administrador (pode tudo). */
  permissions: string[];
  /** Verificação em duas etapas: exigida (super admin, perfil), ligada e se já passou pelo código nesta sessão. */
  mfa: { required: boolean; enabled: boolean; passed: boolean };
  /** Claro, escuro ou automático: escolhido em "Meu perfil", segue a pessoa (ADR-028). */
  preferences?: { theme: ThemeChoice };
  /** Termos obrigatórios publicados que a pessoa ainda não aceitou (ADR-030): o app leva para /termos/aceitar. */
  terms_pending?: number;
  product: { name: string };
  /** O fuso e o idioma das datas da pessoa (ADR-033): a API manda em UTC e a tela mostra neste fuso. */
  locale?: { timezone: string; language: string };
  /** Os módulos ligados em Plataforma → Módulos (ADR-037), pelo slug ("notifications", "audit"…). */
  modules?: string[];
}

/**
 * Quem está logado (GET /auth/me). A tela pergunta `session.can('users.manage')` para mostrar ou esconder; quem barra de
 * verdade é a API.
 */
export const useSessionStore = defineStore('session', {
  state: () => ({
    user: null as SessionUser | null,
    permissions: [] as string[],
    role: null as { key: string; name: string } | null,
    productName: 'Demo Base',
    /** A logo da instalação (Administração → Aparência), ou null: vale o símbolo + nome. */
    logo: null as string | null,
    /** O tema da pessoa (o botão do rodapé e "Meu perfil" mudam por setTheme). */
    theme: currentTheme() as ThemeChoice,
    mfa: { required: false, enabled: false, passed: true },
    termsPending: 0,
    /** Os módulos ligados (ADR-037); null = ainda não sabe (tudo aparece, a API barra). */
    modules: null as string[] | null,
    loaded: false,
  }),

  getters: {
    loggedIn: (state) => state.user !== null,
    /** O nome do perfil (rodapé do menu); null para quem não tem perfil (cliente do portal). */
    roleName: (state) => state.role?.name ?? null,
    /** Precisa passar pelo código (ou configurar o MFA) antes de usar o sistema. */
    needsMfa: (state) => state.user !== null && (state.mfa.required || state.mfa.enabled) && !state.mfa.passed,
    /** Tem termo novo para aceitar antes de usar o sistema. */
    needsTerms: (state) => state.user !== null && state.termsPending > 0,
  },

  actions: {
    can(permission: string | undefined): boolean {
      if (permission === undefined) return true;
      // system.* é do super administrador (ADR-019): nem o Administrador ("*") passa, como na API.
      if (permission.startsWith('system.')) return this.user?.is_superadmin === true;

      return this.permissions.includes('*') || this.permissions.includes(permission);
    },

    /** O módulo está ligado em Plataforma → Módulos (ADR-037)? Desligado, o app esconde o que é dele. */
    hasModule(module: string | undefined): boolean {
      return module === undefined || this.modules === null || this.modules.includes(module);
    },

    /** Para onde a pessoa vai ao entrar: a página que pediu (?voltar=), a página inicial dela ou o Início. */
    landing(back?: unknown): string {
      if (typeof back === 'string' && back.startsWith('/') && !back.startsWith('//') && !back.startsWith('/termos/aceitar')) return back;

      return this.user?.home_path ?? '/';
    },

    apply(me: Me): void {
      this.user = me.user;
      this.permissions = me.permissions;
      this.role = me.role;
      this.mfa = me.mfa;
      this.termsPending = me.terms_pending ?? 0;
      this.modules = me.modules ?? null;
      this.productName = me.product.name;
      if (me.locale) configureLocale(me.locale.timezone, me.locale.language);
      // O tema da pessoa vale em qualquer aparelho em que ela entrar.
      const theme = me.preferences?.theme;
      if (isThemeChoice(theme) && theme !== currentTheme()) applyTheme(theme);
      this.theme = currentTheme();
      this.loaded = true;
    },

    clear(): void {
      this.user = null;
      this.permissions = [];
      this.role = null;
      this.mfa = { required: false, enabled: false, passed: true };
      this.termsPending = 0;
      this.modules = null;
      this.loaded = true;
    },

    /** Carrega a sessão uma vez (no primeiro acesso a uma rota). 401 = ninguém logado. */
    async load(): Promise<void> {
      try {
        this.apply((await api<{ data: Me }>('GET', '/auth/me')).data);
      } catch (failure) {
        if (failure instanceof ApiError && failure.status === 401) this.clear();
        else throw failure;
      }
    },

    /** Recarrega "quem sou eu" (depois de mudar a foto, o nome ou o MFA). */
    async refresh(): Promise<void> {
      await this.load();
    },

    async login(email: string, password: string): Promise<void> {
      this.apply((await api<{ data: Me }>('POST', '/auth/login', { email, password })).data);
    },

    /** Muda o tema da pessoa: aplica na hora e guarda nela (segue para outro aparelho). */
    async setTheme(theme: ThemeChoice): Promise<void> {
      applyTheme(theme);
      this.theme = theme;
      await api('PUT', '/me/preferences', { theme });
    },

    async logout(): Promise<void> {
      await api('POST', '/auth/logout').catch(() => undefined);
      this.clear();
    },
  },
});
