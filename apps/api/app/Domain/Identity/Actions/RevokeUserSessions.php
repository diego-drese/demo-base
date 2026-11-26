<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Collection;

/** O administrador encerra todas as sessões de alguém (perdeu o celular, saiu da empresa): a pessoa sai na hora. */
final class RevokeUserSessions
{
    public function __construct(private readonly DeviceSessions $sessions) {}

    /**
     * @param  Collection<int, User>  $users
     */
    public function __invoke(User $by, Collection $users): int
    {
        return $users->sum(fn (User $user) => $this->sessions->revokeAll($user, $by->is($user) ? 'self' : 'admin'));
    }
}
