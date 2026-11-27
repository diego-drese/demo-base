// Entrar, link de acesso, verificação em duas etapas, "não fui eu" e "Meu perfil": as mesmas telas no app da equipe
// (/api/v1) e no portal (/api/v1/portal, com setApiBase). ADR-025. Receita: docs/PADROES.md.
export { useSessionStore, type Me, type SessionUser } from './session';
export { authRoutes, installAuthGuards } from './routes';
export { loadBrand, type Brand } from './brand';
export { applyTheme, currentTheme, THEME_OPTIONS, type ThemeChoice } from './theme';
export { default as SessionEvents } from './SessionEvents.vue';
export { default as AuthLayout } from './AuthLayout.vue';
export { default as MfaSetup } from './MfaSetup.vue';
export { default as ProfileView } from './views/ProfileView.vue';
export { default as NotificationsView } from './views/NotificationsView.vue';
export { default as NotificationSettings } from './NotificationSettings.vue';
export { useNotificationsStore } from './notifications';
export { useMenuStore, type Menu } from './menu';
export { disablePush, enablePush, pushOffer, pushSupported } from './push';
// O sistema instalado como app (ADR-034): startInstall() no main.ts; InstallInvite na moldura; InstallCard no perfil.
export { canInstall, dismissInvite, install, installState, INVITE_DAYS, isInstalled, isStandalone, showInviteAgain, startInstall } from './install';
export { default as InstallInvite } from './InstallInvite.vue';
export { default as InstallCard } from './InstallCard.vue';
export { default as HelpDrawer } from './HelpDrawer.vue';
export { default as HelpText } from './HelpText.vue';
export { default as HelpView } from './views/HelpView.vue';
