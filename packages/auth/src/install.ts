import { computed, reactive } from 'vue';

/**
 * O sistema instalado como app (PWA, ADR-034; base: push.ts do travacerca). O navegador só oferece "Instalar" com o
 * manifesto (o index.html aponta para /api/v1/brand/manifest.webmanifest) e o service worker registrado.
 * - Chrome/Edge (computador e Android): guardamos o pedido do navegador (`beforeinstallprompt`) e mostramos quando a
 *   pessoa clica em "Instalar".
 * - iPhone/iPad: não há botão; a pessoa instala pelo Safari (Compartilhar → Adicionar à Tela de Início). No iPhone, o
 *   push só funciona com o app instalado.
 */
interface InstallPrompt extends Event {
  prompt(): Promise<void>;
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

/** Quantos dias o convite some depois do "Agora não" (guardado neste navegador). */
export const INVITE_DAYS = 7;
const INVITE_KEY = 'demo-base.install-invite-until';

export const installState = reactive({
  prompt: null as InstallPrompt | null,
  installed: false,
  /** "Mostrar o convite de novo" (Meu perfil): aparece já, em qualquer tela. */
  inviteForced: false,
  /** Até quando o convite fica escondido ("Agora não"), em ms. Lido do navegador ao começar. */
  dismissedUntil: 0,
});

function readDismissal(): number {
  try {
    return Number(localStorage.getItem(INVITE_KEY) ?? 0) || 0;
  } catch {
    return 0;
  }
}

let started = false;

/** Registra o service worker e guarda o pedido de instalar do navegador. Chamar uma vez, no main.ts de cada app. */
export function startInstall(): void {
  if (started || typeof window === 'undefined') return;
  started = true;
  installState.dismissedUntil = readDismissal();
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installState.prompt = event as InstallPrompt;
  });
  window.addEventListener('appinstalled', () => {
    installState.prompt = null;
    installState.installed = true;
  });
  if ('serviceWorker' in navigator) void navigator.serviceWorker.register('/service-worker.js').catch(() => undefined);
}

/** Aberto pelo ícone (janela de app), não numa aba do navegador. */
export function isStandalone(): boolean {
  if (typeof window === 'undefined') return false;
  const iosStandalone = (navigator as Navigator & { standalone?: boolean }).standalone === true;

  return iosStandalone || window.matchMedia?.('(display-mode: standalone)').matches === true;
}

export function isIos(): boolean {
  if (typeof navigator === 'undefined') return false;
  // O iPad novo se apresenta como Mac, mas tem toque.
  return /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.userAgent.includes('Macintosh') && navigator.maxTouchPoints > 1);
}

export function isAndroid(): boolean {
  return typeof navigator !== 'undefined' && /Android/i.test(navigator.userAgent);
}

export const isInstalled = computed(() => installState.installed || isStandalone());
export const canInstall = computed(() => installState.prompt !== null && !isInstalled.value);

/** Abre o pedido do navegador. Devolve true se a pessoa instalou. */
export async function install(): Promise<boolean> {
  const prompt = installState.prompt;
  if (!prompt) return false;
  await prompt.prompt();
  const { outcome } = await prompt.userChoice;
  installState.prompt = null;
  if (outcome === 'accepted') {
    installState.installed = true;
    installState.inviteForced = false;
  }

  return outcome === 'accepted';
}

export function inviteDismissed(): boolean {
  return !installState.inviteForced && installState.dismissedUntil > Date.now();
}

/** "Agora não": o convite volta em INVITE_DAYS dias, neste navegador. */
export function dismissInvite(): void {
  installState.dismissedUntil = Date.now() + INVITE_DAYS * 24 * 60 * 60 * 1000;
  installState.inviteForced = false;
  try {
    localStorage.setItem(INVITE_KEY, String(installState.dismissedUntil));
  } catch {
    // Sem armazenamento (aba anônima): some só até recarregar.
  }
}

/** "Mostrar o convite de novo" (Meu perfil): esquece o "Agora não" e mostra já. */
export function showInviteAgain(): void {
  try {
    localStorage.removeItem(INVITE_KEY);
  } catch {
    // sem armazenamento
  }
  installState.dismissedUntil = 0;
  installState.inviteForced = true;
}
