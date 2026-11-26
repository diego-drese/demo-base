<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Avatars;
use App\Domain\Identity\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;

/**
 * Cadastrar alguém da equipe: nasce sem senha e recebe o link de primeiro acesso por e-mail (ADR-017).
 */
final class CreateUser
{
    public function __construct(private readonly SendAccessLink $sendAccessLink, private readonly Avatars $avatars) {}

    /**
     * @param  array{name: string, email: string, role_id?: int|null, home_path?: string|null, is_superadmin?: bool, avatar?: UploadedFile|null}  $data
     */
    public function __invoke(User $by, array $data): User
    {
        $email = mb_strtolower(trim($data['email']));
        if (User::query()->where('email', $email)->exists()) {
            throw new DomainException('Já existe alguém com este e-mail.');
        }
        $superadmin = (bool) ($data['is_superadmin'] ?? false);
        if ($superadmin && ! $by->is_superadmin) {
            throw new DomainException('Só um super administrador cria outro super administrador.');
        }

        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => $email,
            'role_id' => $data['role_id'] ?? null,
            'home_path' => $data['home_path'] ?? null,
            'requires_mfa' => (bool) ($data['requires_mfa'] ?? false),
            'active' => true,
        ]);
        if ($superadmin) {
            $user->forceFill(['is_superadmin' => true])->save();
        }

        if (($data['avatar'] ?? null) instanceof UploadedFile) {
            $this->avatars->store($user, $data['avatar']);
        }

        $this->sendAccessLink->send($user, (int) config('identity.first_admin_link_minutes'));

        return $user;
    }
}
