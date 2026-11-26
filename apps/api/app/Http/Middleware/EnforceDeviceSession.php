<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\DeviceSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Toda requisição de quem entrou por login precisa de uma sessão de aparelho válida (base: seadv2): vencida, ou encerrada
 * (pela pessoa, pelo administrador, por troca de senha, desativação ou "Não fui eu"), desloga na hora com 401
 * session_ended. Também anota o último uso (no máximo a cada 5 minutos).
 */
final class EnforceDeviceSession
{
    public function __construct(private readonly DeviceSessions $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        // Só quem entrou pela sessão (login de verdade); o actingAs dos testes não passa por aqui.
        if (! $request->hasSession() || ! $request->session()->has($guard->getName()) || ! $guard->check()) {
            return $next($request);
        }

        $session = $this->sessions->current($request);
        if ($session === null || ! $session->isValid()) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Rota pública (link de acesso, "Não fui eu"): só desloga e segue.
            if (! in_array('auth:sanctum', $request->route()?->gatherMiddleware() ?? [], true)) {
                return $next($request);
            }

            return response()->json([
                'message' => $session?->revoked_at !== null ? 'Esta sessão foi encerrada. Entre de novo.' : 'Sua sessão expirou. Entre de novo.',
                'code' => 'session_ended',
            ], 401);
        }

        if ($session->last_seen_at->lt(now()->subMinutes(5))) {
            $session->forceFill(['last_seen_at' => now(), 'ip' => $request->ip()])->save();
        }

        return $next($request);
    }
}
