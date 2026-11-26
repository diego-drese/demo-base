<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Str;

/**
 * O primeiro Administrador da instalação (`make admin-create EMAIL=...`): cria a pessoa sem senha (ou reativa) e manda o
 * link de primeiro acesso, que vale mais tempo que o normal. Recebe o perfil Administrador.
 */
final class CreateFirstAdmin
{
    public function __construct(private readonly SendAccessLink $sendAccessLink) {}

    /** @return array{0: User, 1: string} a pessoa e o link de acesso */
    public function __invoke(string $email, ?string $name = null): array
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name ?? ($user->name ?: Str::of($email)->before('@')->replace(['.', '_', '-'], ' ')->title()->toString());
        $user->active = true;
        $user->role_id = Role::administrator()->id;
        $user->save();

        return [$user, $this->sendAccessLink->send($user, (int) config('identity.first_admin_link_minutes'))];
    }
}
