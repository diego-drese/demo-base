<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Avatars;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Exceptions\LastAdministrator;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;

/**
 * Alterar alguém da equipe. Regras: ninguém se desativa nem tira de si o perfil Administrador (evita ficar trancado
 * para fora), e sempre sobra pelo menos um Administrador ativo.
 */
final class UpdateUser
{
    public function __construct(private readonly Avatars $avatars, private readonly DeviceSessions $sessions) {}

    /**
     * @param  array{name: string, email: string, role_id?: int|null, home_path?: string|null, active?: bool, is_superadmin?: bool, avatar?: UploadedFile|null, remove_avatar?: bool}  $data
     */
    public function __invoke(User $by, User $user, array $data): void
    {
        $email = mb_strtolower(trim($data['email']));
        if (User::query()->where('email', $email)->whereKeyNot($user->id)->exists()) {
            throw new DomainException('Já existe alguém com este e-mail.');
        }

        $active = (bool) ($data['active'] ?? $user->active);
        $roleId = array_key_exists('role_id', $data) ? $data['role_id'] : $user->role_id;
        $staysAdmin = $active && $roleId !== null && Role::query()->whereKey($roleId)->value('key') === Role::ADMINISTRATOR;

        $superadmin = array_key_exists('is_superadmin', $data) ? (bool) $data['is_superadmin'] : $user->is_superadmin;
        if ($superadmin !== $user->is_superadmin && ! $by->is_superadmin) {
            throw new DomainException('Só um super administrador cria ou tira outro super administrador.');
        }
        if ($by->is($user) && $user->is_superadmin && ! $superadmin) {
            throw new DomainException('Você não pode tirar de si mesmo o super administrador.');
        }

        if ($by->is($user) && ! $active) {
            throw new DomainException('Você não pode desativar a si mesmo.');
        }
        if ($by->is($user) && $user->isAdministrator() && ! $staysAdmin) {
            throw new DomainException('Você não pode tirar de si mesmo o perfil Administrador.');
        }
        if ($user->isAdministrator() && $user->active && ! $staysAdmin && self::otherActiveAdministrators($user) === 0) {
            throw new LastAdministrator;
        }

        $user->fill(['name' => trim($data['name']), 'email' => $email, 'role_id' => $roleId, 'home_path' => $data['home_path'] ?? null, 'active' => $active,
            'requires_mfa' => (bool) ($data['requires_mfa'] ?? $user->requires_mfa)]);
        $wasActive = $user->getOriginal('active');
        $user->forceFill(['is_superadmin' => $superadmin])->save();
        if ($wasActive && ! $active) {
            $this->sessions->revokeAll($user, 'deactivated');
        }

        if (($data['avatar'] ?? null) instanceof UploadedFile) {
            $this->avatars->store($user, $data['avatar']);
        } elseif ($data['remove_avatar'] ?? false) {
            $this->avatars->remove($user);
        }
    }

    public static function otherActiveAdministrators(User $user): int
    {
        return User::query()->whereKeyNot($user->id)->where('active', true)->whereHas('role', fn ($query) => $query->where('key', Role::ADMINISTRATOR))->count();
    }
}
