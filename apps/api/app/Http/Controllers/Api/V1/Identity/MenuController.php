<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\MenuTree;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * O menu do app, pronto e filtrado pelo que a pessoa pode ver (ADR-031): GET /me/menu (equipe, app web) e
 * GET /portal/me/menu (cliente do portal). Um app futuro (Windows, celular) usa o mesmo.
 */
final class MenuController
{
    public function __invoke(Request $request, MenuTree $tree): JsonResponse
    {
        $user = AccountType::user($request);
        abort_if($user === null, 401);

        return response()->json(['data' => $tree->for($user, AccountType::of($request) === 'portal_user' ? 'portal' : 'web')]);
    }
}
