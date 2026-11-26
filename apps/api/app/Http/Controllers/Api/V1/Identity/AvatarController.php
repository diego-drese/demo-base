<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Account;
use App\Domain\Identity\Avatars;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A foto de alguém da equipe, para quem está logado (ADR-005). O endereço leva a data da última troca (?v=), então o
 * navegador guarda por um ano e busca de novo só quando a foto muda.
 */
final class AvatarController
{
    /** Foto de alguém da equipe, para quem é da equipe. */
    public function __invoke(User $user, int $size, Avatars $avatars): Response
    {
        return $this->serve($user, $size, $avatars);
    }

    /** A própria foto do cliente, no portal. */
    public function own(Request $request, int $size, Avatars $avatars): Response
    {
        $user = $request->user();
        abort_unless($user instanceof PortalUser, 404);

        return $this->serve($user, $size, $avatars);
    }

    /** Foto de um cliente do portal, para a equipe (tela Clientes do portal). */
    public function portalUser(PortalUser $portalUser, int $size, Avatars $avatars): Response
    {
        return $this->serve($portalUser, $size, $avatars);
    }

    /** O endereço da foto (ou null, sem foto): o front mostra a inicial. O cliente vê a própria pelo portal. */
    public static function url(Account $user, int $size = 256): ?string
    {
        if ($user->avatar_updated_at === null) {
            return null;
        }
        $path = $user instanceof PortalUser ? '/api/v1/portal/me/avatar/'.$size : '/api/v1/avatars/'.$user->getAuthIdentifier().'/'.$size;

        return $path.'?v='.$user->avatar_updated_at->getTimestamp();
    }

    /** O endereço da foto de um cliente do portal, visto pela equipe. */
    public static function portalUserUrl(PortalUser $user, int $size = 256): ?string
    {
        return $user->avatar_updated_at === null ? null : '/api/v1/portal-users/'.$user->id.'/avatar/'.$size.'?v='.$user->avatar_updated_at->getTimestamp();
    }

    private function serve(Account $user, int $size, Avatars $avatars): Response
    {
        abort_unless(in_array($size, Avatars::SIZES, true) && $user->avatar_updated_at !== null, 404);
        $path = $avatars->path($user, $size);
        abort_unless($avatars->disk()->exists($path), 404);

        return response((string) $avatars->disk()->get($path), 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
