<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Notifications\Ports\Notifier;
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
        return $users->sum(function (Account $user) use ($by): int {
            $self = $by->accountType() === $user->accountType() && $by->getAuthIdentifier() === $user->getAuthIdentifier();
            $count = $this->sessions->revokeAll($user, $self ? 'self' : 'admin');
            if (! $self && $count > 0) {
                // Quem foi desconectado pelo administrador fica sabendo (ADR-029).
                app(Notifier::class)->notify('security.sessions_revoked', [$user], 'Suas sessões foram encerradas', 'O administrador encerrou o seu acesso em todos os aparelhos. Entre de novo para continuar.', '/entrar');
            }

            return $count;
        });
    }
}
