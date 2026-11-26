<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Avatars;
use App\Domain\Identity\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * A foto de alguém da equipe, para quem está logado (ADR-005). O endereço leva a data da última troca (?v=), então o
 * navegador guarda por um ano e busca de novo só quando a foto muda.
 */
final class AvatarController
{
    public function __invoke(User $user, int $size, Avatars $avatars): Response
    {
        abort_unless(in_array($size, Avatars::SIZES, true) && $user->avatar_updated_at !== null, 404);
        $path = $avatars->path($user, $size);
        abort_unless($avatars->disk()->exists($path), 404);

        return response((string) $avatars->disk()->get($path), 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    /** O endereço da foto (ou null, sem foto): o front mostra a inicial. */
    public static function url(User $user, int $size = 256): ?string
    {
        return $user->avatar_updated_at === null ? null : '/api/v1/avatars/'.$user->id.'/'.$size.'?v='.$user->avatar_updated_at->getTimestamp();
    }
}
