<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Accounts;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Ports\PendingTerms;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Termo obrigatório publicado e ainda não aceito: a API recusa (403, code terms_pending) e o app leva para a tela de
 * aceitar (ADR-030). Vale para qualquer cliente da API, não só para os fronts. Liberadas: "quem sou eu", sair, MFA,
 * preferências e as rotas dos próprios termos. Rotas sem login (marca, páginas públicas) nunca são barradas.
 *
 * Para não consultar o banco a cada requisição, a sessão guarda a assinatura das versões já conferidas: só confere de
 * novo quando algo foi publicado.
 */
final class EnsureTermsAccepted
{
    public const string SESSION_KEY = 'terms.checked';

    private const array ALLOWED = ['auth.me', 'auth.logout', 'auth.mfa.setup', 'auth.mfa.confirm', 'auth.mfa.verify', 'me.preferences', 'me.terms.index', 'me.terms.accept'];

    public function __construct(private readonly PendingTerms $terms) {}

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $name = preg_replace('/^portal\./', '', (string) $route?->getName());
        $authenticated = $route !== null && array_filter($route->gatherMiddleware(), static fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'auth:')) !== [];
        $user = Accounts::current();
        if (! $authenticated || $user === null || ! $request->hasSession() || in_array($name, self::ALLOWED, true)) {
            return $next($request);
        }

        $front = Fronts::of($request, $user->accountType());
        $signature = $front.':'.$this->terms->signature($front);
        if ($signature === $front.':' || $request->session()->get(self::SESSION_KEY) === $signature) {
            return $next($request);
        }
        if ($this->terms->pending($front, $user->accountType(), (int) $user->getAuthIdentifier()) !== []) {
            return response()->json(['message' => 'Leia e aceite os termos atualizados para continuar.', 'code' => 'terms_pending'], 403);
        }
        $request->session()->put(self::SESSION_KEY, $signature);

        return $next($request);
    }
}
