<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\User;
use Illuminate\Support\Str;

/**
 * Cria (ou promove) um super administrador pelo terminal (`make superadmin`, ADR-019): sem senha, com o link de primeiro
 * acesso por e-mail (24 h). No primeiro acesso a pessoa escolhe a senha e configura o MFA, obrigatório (bloco 7).
 * Pela tela, só um super administrador cria outro (UpdateUser/CreateUser).
 */
final class CreateSuperadmin
{
    public function __construct(private readonly SendAccessLink $sendAccessLink) {}

    /** @return array{0: User, 1: string} a pessoa e o link de acesso */
    public function __invoke(string $email, ?string $name = null): array
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name ?? ($user->name ?: Str::of($email)->before('@')->replace(['.', '_', '-'], ' ')->title()->toString());
        $user->active = true;
        $user->is_superadmin = true;
        $user->save();

        return [$user, $this->sendAccessLink->send($user, (int) config('identity.first_admin_link_minutes'))];
    }
}
