<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Accounts;
use App\Domain\Identity\Mfa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quem é obrigado a ter MFA (super administrador, perfil que exige) ou o ligou só usa a API depois de passar pelo código
 * nesta sessão (base: seadv2). Quem é obrigado e ainda não configurou recebe mfa_setup_required; os outros, mfa_required.
 * Liberadas: "quem sou eu", sair e as rotas do próprio MFA.
 */
final class EnsureMfaCompleted
{
    private const array ALLOWED = ['auth.me', 'auth.logout', 'auth.mfa.setup', 'auth.mfa.confirm', 'auth.mfa.verify'];

    public function __construct(private readonly Mfa $mfa) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Accounts::current();
        // As rotas do portal têm os mesmos nomes com "portal." na frente.
        $route = preg_replace('/^portal\./', '', (string) $request->route()?->getName());
        if ($user === null || ! $request->hasSession() || in_array($route, self::ALLOWED, true)) {
            return $next($request);
        }

        $enabled = $this->mfa->enabled($user);
        if (($enabled || $this->mfa->required($user)) && $request->session()->get(Mfa::SESSION_PASSED) === null) {
            return response()->json([
                'message' => $enabled ? 'Informe o código do aplicativo autenticador.' : 'Configure a verificação em duas etapas para continuar.',
                'code' => $enabled ? 'mfa_required' : 'mfa_setup_required',
            ], 403);
        }

        return $next($request);
    }
}
