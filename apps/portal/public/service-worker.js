/*
 * Service worker (ADR-029 e ADR-034), em /service-worker.js, na raiz do site. Registrado ao abrir o app (startInstall):
 * - push: recebe a notificação do servidor e mostra no aparelho; o clique abre o sistema no endereço dela (ou foca a
 *   aba já aberta);
 * - sem internet: abrir uma página mostra "Sem conexão" em vez do erro do navegador. Nada fica guardado no aparelho:
 *   o app sempre busca da rede.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
  let data = {};
  try {
    data = event.data ? event.data.json() : {};
  } catch {
    data = { title: event.data ? event.data.text() : 'Notificação' };
  }
  event.waitUntil(
    self.registration.showNotification(data.title || 'Notificação', {
      body: data.body || '',
      tag: data.tag,
      icon: '/api/v1/brand/icon',
      data: { url: data.url || '/notificacoes' },
    }),
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = new URL(event.notification.data?.url || '/notificacoes', self.location.origin).href;
  event.waitUntil(
    (async () => {
      const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
      for (const client of windows) {
        if (new URL(client.url).origin === self.location.origin) {
          await client.focus();
          return client.navigate(target);
        }
      }
      return self.clients.openWindow(target);
    })(),
  );
});

// Sem rede ao abrir uma página: "Sem conexão", com "Tentar de novo". Só as navegações; o resto segue direto.
const OFFLINE = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sem conexão</title><style>
:root{color-scheme:light dark;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:Canvas;color:CanvasText;padding:16px;text-align:center}
main{max-width:22rem}h1{font-size:1.25rem;margin:0 0 .5rem}p{opacity:.75;margin:0 0 1.25rem;line-height:1.5}
button{font:inherit;font-weight:600;padding:.6rem 1.2rem;border-radius:.5rem;border:1px solid currentColor;background:transparent;color:inherit;cursor:pointer}
</style></head><body><main><h1>Sem conexão</h1><p>Este aparelho está sem internet. Quando a conexão voltar, tente de novo.</p>
<button onclick="location.reload()">Tentar de novo</button></main></body></html>`;

self.addEventListener('fetch', (event) => {
  if (event.request.mode !== 'navigate') return;
  event.respondWith(
    fetch(event.request).catch(() => new Response(OFFLINE, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } })),
  );
});
