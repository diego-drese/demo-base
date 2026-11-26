<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Os controllers de entrar, MFA e "Meu perfil" servem à equipe (/api/v1/auth, /me) e ao cliente do portal
 * (/api/v1/portal/auth, /portal/me): as rotas do portal têm o nome começando com "portal." (ADR-025).
 */
final class AccountType
{
    public static function of(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), 'portal.') ? 'portal_user' : 'user';
    }

    /** Quem está logado do lado desta rota (no portal, só o guard do portal; na equipe, o da equipe). */
    public static function user(Request $request): ?Account
    {
        $user = self::of($request) === 'portal_user' ? Auth::guard('portal')->user() : $request->user();

        return $user instanceof Account ? $user : null;
    }
}
