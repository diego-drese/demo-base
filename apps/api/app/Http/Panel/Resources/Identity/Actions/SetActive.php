<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity\Actions;

use App\Domain\Identity\Actions\SetUsersActive;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Desativar ou reativar (na ficha e em lote). Desativado não entra mais e sai na próxima ação; nada é apagado.
 *
 * @extends Action<User>
 */
final class SetActive extends Action
{
    public bool $bulk = true;

    public function __construct(private readonly bool $active, private readonly string $permission = 'users.manage')
    {
        $this->destructive = ! $active;
    }

    public function key(): string
    {
        return $this->active ? 'reativar' : 'desativar';
    }

    public function label(): string
    {
        return $this->active ? 'Reativar' : 'Desativar';
    }

    public function explanation(): ?string
    {
        return $this->active ? 'A pessoa volta a poder entrar.' : 'A pessoa não entra mais e sai na próxima ação. Nada é apagado; dá para reativar depois.';
    }

    public function permission(): ?string
    {
        return $this->permission;
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record === null || $record->active !== $this->active;
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $count = app(SetUsersActive::class)($user, $records, $this->active);

        return Outcome::done(($this->active ? 'Reativado' : 'Desativado').($count === 1 ? '.' : "s: {$count}."));
    }
}
