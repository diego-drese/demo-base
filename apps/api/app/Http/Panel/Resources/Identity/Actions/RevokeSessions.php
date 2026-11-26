<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity\Actions;

use App\Domain\Identity\Actions\RevokeUserSessions;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use Illuminate\Support\Collection;

/**
 * Encerra todas as sessões das pessoas marcadas (perdeu o celular, saiu da empresa): elas saem na próxima ação e precisam
 * entrar de novo. Na ficha e em lote.
 *
 * @extends Action<User>
 */
final class RevokeSessions extends Action
{
    /** A mesma ação serve à tela de Usuários e à de Clientes do portal, cada uma com a sua permissão. */
    public function __construct(private readonly string $permission = 'users.manage') {}

    public bool $bulk = true;

    public function key(): string
    {
        return 'encerrar-sessoes';
    }

    public function label(): string
    {
        return 'Encerrar sessões';
    }

    public function explanation(): ?string
    {
        return 'A pessoa sai de todos os aparelhos na próxima ação e precisa entrar de novo. A senha não muda.';
    }

    public function permission(): ?string
    {
        return $this->permission;
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $count = app(RevokeUserSessions::class)($user, $records);

        return Outcome::done($count === 0 ? 'Não havia sessões abertas.' : "Sessões encerradas: {$count}.");
    }
}
