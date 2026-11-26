import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ApiError, SESSION_ENDED_EVENT, api, resetCsrfForTests, setApiBase } from './http';

function json(status: number, body: unknown): Response {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

describe('api()', () => {
  const fetchMock = vi.fn();

  beforeEach(() => {
    vi.stubGlobal('fetch', fetchMock);
    document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
    resetCsrfForTests();
  });

  afterEach(() => {
    fetchMock.mockReset();
    vi.unstubAllGlobals();
  });

  it('faz GET em /api/v1 com o cookie da sessão e sem buscar o XSRF', async () => {
    fetchMock.mockResolvedValueOnce(json(200, { name: 'Demo' }));

    await expect(api('GET', '/system')).resolves.toEqual({ name: 'Demo' });
    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/system');
    expect(fetchMock.mock.calls[0]?.[1]).toMatchObject({ credentials: 'same-origin' });
  });

  it('busca o cookie XSRF antes do primeiro POST e devolve o token no cabeçalho', async () => {
    fetchMock.mockImplementationOnce(async () => {
      document.cookie = 'XSRF-TOKEN=abc%3D';

      return new Response(null, { status: 204 });
    });
    fetchMock.mockResolvedValueOnce(json(200, { ok: true }));

    await api('POST', '/auth/login', { email: 'a@b.c' });

    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/sanctum/csrf-cookie');
    expect(fetchMock.mock.calls[1]?.[1]?.headers).toMatchObject({ 'X-XSRF-TOKEN': 'abc=' });
  });

  it('transforma o 422 em ApiError com a primeira mensagem de validação', async () => {
    fetchMock.mockResolvedValueOnce(json(422, { message: 'x', errors: { email: ['E-mail inválido.'] } }));

    const error = await api('GET', '/x').catch((e: unknown) => e);

    expect(error).toBeInstanceOf(ApiError);
    expect((error as ApiError).message).toBe('E-mail inválido.');
    expect((error as ApiError).errors).toEqual({ email: ['E-mail inválido.'] });
  });

  it('avisa a janela quando a sessão foi encerrada', async () => {
    const listener = vi.fn();
    window.addEventListener(SESSION_ENDED_EVENT, listener);
    fetchMock.mockResolvedValueOnce(json(401, { code: 'session_ended' }));

    await api('GET', '/me').catch(() => undefined);

    expect(listener).toHaveBeenCalledOnce();
    window.removeEventListener(SESSION_ENDED_EVENT, listener);
  });

  it('sem rede, dá a mensagem de conexão', async () => {
    fetchMock.mockRejectedValueOnce(new TypeError('failed'));

    await expect(api('GET', '/x')).rejects.toMatchObject({ status: 0, message: 'Sem conexão. Verifique a internet e tente de novo.' });
  });

  it('o portal troca a base para /api/v1/portal', async () => {
    fetchMock.mockResolvedValueOnce(json(200, {}));
    setApiBase('/api/v1/portal/');

    await api('GET', '/auth/me');

    expect(fetchMock.mock.calls.at(-1)?.[0]).toBe('/api/v1/portal/auth/me');
    setApiBase('/api/v1');
  });
});
