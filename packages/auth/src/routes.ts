import type { Router, RouteRecordRaw } from 'vue-router';
import { useSessionStore } from './session';

/**
 * As rotas de entrar, iguais nos dois apps (ADR-025): entrar, link de acesso, "não fui eu" e a tela do código do MFA.
 * O app junta com as dele (o "Meu perfil" fica dentro da moldura do app: ProfileView).
 */
export function authRoutes(): RouteRecordRaw[] {
  return [
    { path: '/entrar', name: 'login', component: () => import('./views/LoginView.vue'), meta: { public: true, guestOnly: true } },
    { path: '/acesso/:token', name: 'access', component: () => import('./views/AccessView.vue'), meta: { public: true } },
    { path: '/nao-fui-eu/:token', name: 'not-me', component: () => import('./views/NotMeView.vue'), meta: { public: true } },
    // Logado, mas ainda sem passar pelo código (ou sem configurar o MFA obrigatório).
    { path: '/verificacao', name: 'mfa', component: () => import('./views/MfaView.vue'), meta: { mfa: true } },
    // Termo obrigatório novo (ADR-030): logado, mas só usa o sistema depois de aceitar.
    { path: '/termos/aceitar', name: 'terms.accept', component: () => import('./views/TermsAcceptView.vue'), meta: { terms: true } },
    // Página pública de cada documento (sem login), com as versões anteriores: para o rodapé, o app e o cadastro.
    { path: '/termos/:slug', name: 'terms.show', component: () => import('./views/TermsView.vue'), meta: { public: true } },
    { path: '/termos/:slug/versao/:number(\\d+)', name: 'terms.version', component: () => import('./views/TermsView.vue'), meta: { public: true } },
  ];
}

/**
 * Tudo exige login, menos as rotas de `meta.public`.
 * - Quem não está logado vai para /entrar e volta para onde queria depois (?voltar=).
 * - Quem precisa de MFA (exigido ou ligado) passa antes por /verificacao.
 * - Quem tem termo obrigatório novo passa por /termos/aceitar (as páginas públicas dos termos continuam abertas).
 * - Rota com `meta.permission` que a pessoa não tem leva ao Início (a API barra de novo).
 * - Rota com `meta.module` de um módulo desligado em Plataforma → Módulos é "não encontrada" (ADR-037).
 */
export function installAuthGuards(router: Router): void {
  router.beforeEach(async (to) => {
    const session = useSessionStore();
    if (!session.loaded) await session.load();

    if (to.meta.guestOnly && session.loggedIn) return { path: '/' };
    if (to.meta.public) return true;
    if (!session.loggedIn) return { path: '/entrar', query: to.fullPath === '/' ? {} : { voltar: to.fullPath } };

    // MFA exigido ou ligado e ainda não informado nesta sessão: primeiro o código (ADR-019/021).
    if (session.needsMfa && !to.meta.mfa) return { path: '/verificacao', query: to.fullPath === '/' ? {} : { voltar: to.fullPath } };
    if (!session.needsMfa && to.meta.mfa) return { path: '/' };

    // Termo obrigatório publicado e ainda não aceito (ADR-030).
    if (session.needsTerms && !to.meta.terms) return { path: '/termos/aceitar', query: to.fullPath === '/' ? {} : { voltar: to.fullPath } };
    if (!session.needsTerms && to.meta.terms) return { path: session.landing(to.query.voltar) };

    const module = to.matched.map((record) => record.meta.module as string | undefined).find(Boolean);
    if (module && !session.hasModule(module) && router.hasRoute('not-found')) {
      return { name: 'not-found', params: { path: to.path.split('/').filter(Boolean) }, query: to.query, hash: to.hash };
    }

    const permission = to.matched.map((record) => record.meta.permission as string | undefined).find(Boolean);
    if (permission && !session.can(permission)) return { path: '/' };

    return true;
  });
}
