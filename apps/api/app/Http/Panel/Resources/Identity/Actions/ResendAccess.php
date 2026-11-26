<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\Actions\SendAccessLink;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Manda de novo o link de acesso (quem perdeu o e-mail do primeiro acesso, ou esqueceu a senha). Na ficha e em lote.
 *
 * @extends Action<User>
 */
final class ResendAccess extends Action
{
    /** A mesma ação serve à tela de Usuários e à de Clientes do portal, cada uma com a sua permissão. */
    public function __construct(private readonly string $permission = 'users.manage') {}

    public bool $bulk = true;

    public function key(): string
    {
        return 'reenviar-acesso';
    }

    public function label(): string
    {
        return 'Reenviar acesso';
    }

    public function explanation(): ?string
    {
        return 'Manda por e-mail um link de uso único para entrar (e escolher a senha, se for o primeiro acesso). Vale 24 horas.';
    }

    public function button(): string
    {
        return 'Mandar o link';
    }

    public function permission(): ?string
    {
        return $this->permission;
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record === null || $record->active;
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $send = app(SendAccessLink::class);
        $records->each(fn (Account $one) => $send->send($one, (int) config('identity.first_admin_link_minutes')));

        return Outcome::done($records->count() === 1 ? 'Link enviado para '.$records->first()->email.'.' : 'Links enviados para '.$records->count().' pessoas.');
    }
}
