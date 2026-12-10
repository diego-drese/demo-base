<?php

declare(strict_types=1);

namespace App\Http\Options;

use App\Domain\Identity\Models\User;
use App\Domain\Territory\Models\State;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Estados (ADR-023). O valor é o código do IBGE (RS = 43). Busca pelo nome ou pela sigla.
 *
 * @extends OptionSource<State>
 */
final class StatesOptions extends OptionSource
{
    public static function key(): string
    {
        return 'states';
    }

    /** Lista do IBGE, igual para todos: fica no cache (o ibge:sync limpa). */
    public function module(): ?string
    {
        return 'Territory';
    }

    public function cacheGroup(): ?string
    {
        return 'territorio';
    }

    public function query(User $user, array $params): Builder
    {
        return State::query();
    }

    public function search(Builder $query, string $term): Builder
    {
        return mb_strlen($term) === 2
            ? $query->where(fn (Builder $inner) => $inner->where('uf', mb_strtoupper($term))->orWhere('name', 'like', "{$term}%"))
            : $query->where('name', 'like', "%{$term}%");
    }

    public function order(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function option(Model $record): array
    {
        return ['value' => $record->id, 'label' => $record->name, 'hint' => $record->uf];
    }
}
