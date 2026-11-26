<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Exceptions\LastAdministrator;
use App\Domain\Identity\Models\User;
use DomainException;
use Illuminate\Support\Collection;

/**
 * Desativar ou reativar várias pessoas de uma vez. Quem é desativado sai na próxima ação (EnsureUserIsActive) e não
 * entra mais; nada é apagado (o histórico continua ligado a ela). Mesmas regras do UpdateUser.
 */
final class SetUsersActive
{
    public function __construct(private readonly DeviceSessions $sessions) {}

    /**
     * @param  Collection<int, User>  $users
     */
    public function __invoke(User $by, Collection $users, bool $active): int
    {
        if (! $active) {
            if ($users->contains(fn (User $user) => $by->is($user))) {
                throw new DomainException('Você não pode desativar a si mesmo.'.($users->count() > 1 ? ' Desmarque o seu nome.' : ''));
            }
            $admins = $users->filter(fn (User $user) => $user->isAdministrator() && $user->active);
            if ($admins->isNotEmpty()) {
                $remaining = User::query()->whereKeyNot($admins->modelKeys())->where('active', true)
                    ->whereHas('role', fn ($query) => $query->where('key', 'administrador'))->count();
                if ($remaining === 0) {
                    throw new LastAdministrator;
                }
            }
        }

        $count = User::query()->whereKey($users->modelKeys())->update(['active' => $active]);
        if (! $active) {
            $users->each(fn (User $user) => $this->sessions->revokeAll($user, 'deactivated'));
        }

        return $count;
    }
}
