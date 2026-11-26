<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\User;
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
        $user = $request->user();
        if (! $user instanceof User || ! $request->hasSession() || in_array($request->route()?->getName(), self::ALLOWED, true)) {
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
