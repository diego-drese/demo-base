/**
 * A única forma de um front falar com a API: mesmo endereço (o Caddy/Vite do front encaminha /api), JSON, cookie de
 * sessão do Laravel (Sanctum) e o cookie XSRF-TOKEN devolvido em toda requisição que altera algo. Nenhum token fica no
 * localStorage. Mesmo arquivo de seadv2, prospek e rodaro (ADR-003/004).
 */
export const API = '/api/v1';

let base = API;

/**
 * O portal fala com /api/v1/portal (mesmos caminhos da equipe, guard próprio: ADR-025). Chame uma vez no main.ts:
 *   setApiBase('/api/v1/portal');
 */
export function setApiBase(prefix: string): void {
  base = prefix.replace(/\/$/, '');
}

export function apiBase(): string {
  return base;
}

let front: string | null = null;

/**
 * Qual app está falando com a API (cabeçalho X-Front): a chave em config/terms.php da API. Decide quais termos valem
 * (ADR-030). Chame uma vez no main.ts: setFront('equipe'), setFront('portal'), setFront('cliente-windows')...
 */
export function setFront(key: string): void {
  front = key;
}

/** Eventos de janela que o app escuta para redirecionar (sessão encerrada, MFA pendente, termo para aceitar). */
export const SESSION_ENDED_EVENT = 'demo:session-ended';
export const MFA_REQUIRED_EVENT = 'demo:mfa-required';
export const TERMS_REQUIRED_EVENT = 'demo:terms-required';

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly errors: Record<string, string[]> = {},
    public readonly code: string | null = null,
    public readonly context: Record<string, unknown> = {},
  ) {
    super(message);
  }
}

function xsrfToken(): string | null {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

  return match?.[1] !== undefined ? decodeURIComponent(match[1]) : null;
}

let csrfReady: Promise<void> | null = null;

/** Busca o cookie XSRF-TOKEN uma vez, antes da primeira requisição que altera algo. */
export function ensureCsrfCookie(): Promise<void> {
  csrfReady ??= fetch('/api/sanctum/csrf-cookie', { credentials: 'same-origin' }).then(
    () => undefined,
    () => {
      csrfReady = null;
    },
  );

  return csrfReady;
}

/** Só para os testes: esquece o cookie XSRF já buscado. */
export function resetCsrfForTests(): void {
  csrfReady = null;
}

function errorFrom(status: number, payload: Record<string, unknown>): ApiError {
  const errors = (payload.errors as Record<string, string[]> | undefined) ?? {};
  const first = Object.values(errors)[0]?.[0];
  const fallback =
    status === 429
      ? 'Muitas tentativas. Aguarde alguns minutos.'
      : status === 413
        ? 'Arquivo grande demais.'
        : 'Não foi possível concluir agora. Tente de novo.';

  if (payload.code === 'session_ended') {
    window.dispatchEvent(new CustomEvent(SESSION_ENDED_EVENT));
  }
  if (payload.code === 'mfa_required' || payload.code === 'mfa_setup_required') {
    window.dispatchEvent(new CustomEvent(MFA_REQUIRED_EVENT));
  }
  if (payload.code === 'terms_pending') {
    window.dispatchEvent(new CustomEvent(TERMS_REQUIRED_EVENT));
  }

  return new ApiError(
    status,
    first ?? (typeof payload.message === 'string' && payload.message !== '' ? payload.message : fallback),
    errors,
    typeof payload.code === 'string' ? payload.code : null,
    (payload.context as Record<string, unknown> | undefined) ?? {},
  );
}

export async function api<T = unknown>(method: string, path: string, body?: unknown): Promise<T> {
  const writes = method !== 'GET' && method !== 'HEAD';
  const multipart = body instanceof FormData;

  if (writes && xsrfToken() === null) {
    await ensureCsrfCookie();
  }

  const token = xsrfToken();
  let response: Response;

  try {
    response = await fetch(`${base}${path}`, {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(front !== null ? { 'X-Front': front } : {}),
        ...(multipart || body === undefined ? {} : { 'Content-Type': 'application/json' }),
        ...(writes && token !== null ? { 'X-XSRF-TOKEN': token } : {}),
      },
      ...(body === undefined ? {} : { body: multipart ? body : JSON.stringify(body) }),
    });
  } catch {
    throw new ApiError(0, 'Sem conexão. Verifique a internet e tente de novo.');
  }

  if (response.status === 204) {
    return undefined as T;
  }

  const payload = (await response.json().catch(() => ({}))) as Record<string, unknown>;

  if (!response.ok) {
    throw errorFrom(response.status, payload);
  }

  return payload as T;
}

/** Envio de arquivo com progresso (o fetch não informa o progresso do upload). `onProgress` recebe de 0 a 100. */
export async function upload<T = unknown>(path: string, form: FormData, onProgress?: (percent: number) => void): Promise<T> {
  if (xsrfToken() === null) await ensureCsrfCookie();
  const token = xsrfToken();

  return new Promise<T>((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', `${base}${path}`);
    xhr.withCredentials = true;
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    if (front !== null) xhr.setRequestHeader('X-Front', front);
    if (token !== null) xhr.setRequestHeader('X-XSRF-TOKEN', token);
    xhr.upload.onprogress = (e) => e.lengthComputable && onProgress?.(Math.round((e.loaded / e.total) * 100));
    xhr.onerror = () => reject(new ApiError(0, 'Sem conexão. Verifique a internet e tente de novo.'));
    xhr.onload = () => {
      let payload: Record<string, unknown> = {};
      try {
        payload = JSON.parse(xhr.responseText || '{}') as Record<string, unknown>;
      } catch {
        // resposta sem JSON
      }
      if (xhr.status >= 200 && xhr.status < 300) {
        resolve(payload as T);

        return;
      }
      reject(errorFrom(xhr.status, payload));
    };
    xhr.send(form);
  });
}
