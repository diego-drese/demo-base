import { api } from '@demo-base/api-client';

/**
 * Push no aparelho (Web Push, ADR-029). O navegador pede permissão, o service worker (/service-worker.js, em public/
 * de cada app) recebe e mostra. A inscrição vai para a API, que entrega pela porta PushSender.
 */
export function pushSupported(): boolean {
  return typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
}

async function registration(): Promise<ServiceWorkerRegistration> {
  return navigator.serviceWorker.register('/service-worker.js');
}

export async function currentSubscription(): Promise<PushSubscription | null> {
  if (!pushSupported()) return null;
  const existing = await navigator.serviceWorker.getRegistration('/service-worker.js');

  return existing ? existing.pushManager.getSubscription() : null;
}

function keyBytes(base64: string): Uint8Array<ArrayBuffer> {
  const padded = (base64 + '='.repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
  const raw = atob(padded);
  const bytes = new Uint8Array(new ArrayBuffer(raw.length));
  for (let i = 0; i < raw.length; i++) bytes[i] = raw.charCodeAt(i);

  return bytes;
}

/** Liga o push neste aparelho. Devolve false se a pessoa negou a permissão. */
export async function enablePush(publicKey: string): Promise<boolean> {
  if ((await Notification.requestPermission()) !== 'granted') return false;
  const sw = await registration();
  const subscription = (await sw.pushManager.getSubscription()) ?? (await sw.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(publicKey) }));
  await api('POST', '/me/notifications/push', subscription.toJSON());

  return true;
}

export async function disablePush(): Promise<void> {
  const subscription = await currentSubscription();
  if (!subscription) return;
  await api('DELETE', '/me/notifications/push', { endpoint: subscription.endpoint }).catch(() => undefined);
  await subscription.unsubscribe();
}

/**
 * Se dá para oferecer "Ativar avisos" neste aparelho (para o convite de instalar, ADR-034): o push está configurado
 * na instalação, o navegador tem push, a pessoa não negou e este aparelho ainda não recebe. Devolve a chave pública.
 */
export async function pushOffer(): Promise<string | null> {
  if (!pushSupported() || Notification.permission === 'denied') return null;
  try {
    const settings = (await api<{ data: { push: { available: boolean; public_key: string | null } } }>('GET', '/me/notifications/preferences')).data;
    if (!settings.push.available || !settings.push.public_key) return null;

    return (await currentSubscription()) === null ? settings.push.public_key : null;
  } catch {
    return null;
  }
}
