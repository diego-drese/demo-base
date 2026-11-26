<?php

declare(strict_types=1);

namespace App\Http\Options;

use App\Domain\Identity\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * As pessoas da equipe, para escolher num select2 (filtro "Quem" da Auditoria, responsável num cadastro do projeto).
 * Ativas e inativas: quem saiu continua aparecendo no que fez.
 *
 * @extends OptionSource<User>
 */
final class UsersOptions extends OptionSource
{
    public static function key(): string
    {
        return 'users';
    }

    public function permission(): ?string
    {
        return 'users.view';
    }

    public function query(User $user, array $params): Builder
    {
        return User::query();
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
    }

    public function order(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function option(Model $record): array
    {
        return ['value' => $record->getKey(), 'label' => $record->name, 'hint' => $record->email.($record->active ? '' : ' · inativo')];
    }
}
