<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Accounts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quem foi desativado sai na próxima requisição, mesmo com a sessão aberta: a resposta é 401 com code=session_ended, e o
 * app volta para a tela de entrar.
 */
final class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Accounts::current();

        if ($user !== null && ! $user->active) {
            Auth::guard($user->guardName())->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }

            return response()->json(['message' => 'Seu acesso foi desativado.', 'code' => 'session_ended'], 401);
        }

        return $next($request);
    }
}
