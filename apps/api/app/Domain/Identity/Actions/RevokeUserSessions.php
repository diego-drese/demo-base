<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\DeviceSessions;
use Illuminate\Support\Collection;

/** O administrador encerra todas as sessões de alguém (perdeu o celular, saiu da empresa): a pessoa sai na hora. */
final class RevokeUserSessions
{
    public function __construct(private readonly DeviceSessions $sessions) {}

    /**
     * @param  Collection<int, User>  $users
     */
    public function __invoke(Account $by, Collection $users): int
    {
        return $users->sum(fn (Account $user) => $this->sessions->revokeAll($user, $by->accountType() === $user->accountType() && $by->getAuthIdentifier() === $user->getAuthIdentifier() ? 'self' : 'admin'));
    }
}
