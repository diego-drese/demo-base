// Cadastra (ou atualiza) no NPM local os endereços deste projeto, listados em infra/proxy-hosts.json (ADR-014).
// Roda dentro do container `node`, que está na rede `public` junto com o NPM: `make proxy`.
// Pode rodar quantas vezes quiser: endereço que já existe é atualizado, não duplicado.
// Com --remover (make proxy-remove), apaga do NPM os endereços deste projeto (antes de apagar a pasta do projeto).
import { readFileSync } from 'node:fs';

const base = process.env.NPM_LOCAL_URL ?? 'http://npm-local:81/api';
// Credenciais da máquina (~/.config/npm-local/credentials.env), passadas pelo Makefile.
const identity = process.env.NPM_LOCAL_EMAIL;
const secret = process.env.NPM_LOCAL_PASSWORD;
if (!identity || !secret) {
  console.error('Faltam NPM_LOCAL_EMAIL e NPM_LOCAL_PASSWORD: rode pelo `make proxy`.');
  process.exit(1);
}
const hosts = JSON.parse(readFileSync(new URL('../proxy-hosts.json', import.meta.url), 'utf8'));

async function call(method, path, token, body) {
  const response = await fetch(`${base}${path}`, {
    method,
    headers: { 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new Error(`${method} ${path}: ${response.status} ${JSON.stringify(payload)}`);
  }

  return payload;
}

async function login() {
  // O NPM leva alguns segundos para subir na primeira vez.
  for (let attempt = 1; ; attempt++) {
    try {
      return (await call('POST', '/tokens', null, { identity, secret })).token;
    } catch (error) {
      if (attempt >= 30) throw error;
      await new Promise((resolve) => setTimeout(resolve, 2000));
    }
  }
}

const token = await login();
const existing = await call('GET', '/nginx/proxy-hosts', token);

if (process.argv.includes('--remover')) {
  for (const host of hosts) {
    const found = existing.find((item) => item.domain_names.includes(host.domain));
    if (found) {
      await call('DELETE', `/nginx/proxy-hosts/${found.id}`, token);
      console.log(`removido  http://${host.domain}`);
    }
  }
  process.exit(0);
}

for (const host of hosts) {
  const body = {
    domain_names: [host.domain],
    forward_scheme: 'http',
    forward_host: host.forward_host,
    forward_port: host.forward_port,
    // Websocket: recarregar a página sozinho quando o código muda (Vite) e o Mailpit ao vivo.
    allow_websocket_upgrade: true,
    block_exploits: false,
    caching_enabled: false,
    access_list_id: 0,
    certificate_id: 0,
    ssl_forced: false,
    http2_support: false,
    hsts_enabled: false,
    hsts_subdomains: false,
    advanced_config: '',
    locations: [],
    meta: {},
  };
  const found = existing.find((item) => item.domain_names.includes(host.domain));
  if (found) {
    await call('PUT', `/nginx/proxy-hosts/${found.id}`, token, body);
    console.log(`atualizado  http://${host.domain}  →  ${host.forward_host}:${host.forward_port}  (${host.what})`);
  } else {
    await call('POST', '/nginx/proxy-hosts', token, body);
    console.log(`cadastrado  http://${host.domain}  →  ${host.forward_host}:${host.forward_port}  (${host.what})`);
  }
}
