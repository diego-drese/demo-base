<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Avatars;
use App\Domain\Identity\Models\User;
use Illuminate\Http\UploadedFile;

/** "Meu perfil": a pessoa muda o próprio nome e a foto. E-mail, perfil e situação só o administrador muda. */
final class UpdateOwnProfile
{
    public function __construct(private readonly Avatars $avatars) {}

    public function __invoke(User $user, string $name, ?UploadedFile $avatar = null, bool $removeAvatar = false): void
    {
        $user->forceFill(['name' => trim($name)])->save();

        if ($avatar !== null) {
            $this->avatars->store($user, $avatar);
        } elseif ($removeAvatar) {
            $this->avatars->remove($user);
        }
    }
}
