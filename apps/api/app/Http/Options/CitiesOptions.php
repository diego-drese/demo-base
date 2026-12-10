<?php

declare(strict_types=1);

namespace App\Http\Options;

use App\Domain\Identity\Models\User;
use App\Domain\Territory\Models\City;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Cidades (ADR-023), dependentes de `states` (os códigos dos estados escolhidos; vazio = o Brasil todo). O valor é o
 * código do IBGE: o CEP já traz esse número. Busca sem acento ("sao jose" acha "São José").
 *
 * @extends OptionSource<City>
 */
final class CitiesOptions extends OptionSource
{
    public static function key(): string
    {
        return 'cities';
    }

    public function params(): array
    {
        return ['states'];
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
        return City::query()->with('state')
            ->when(($params['states'] ?? []) !== [], fn (Builder $query) => $query->whereIn('state_id', array_map('intval', $params['states'])));
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where('search_name', 'like', '%'.City::normalize($term).'%');
    }

    public function order(Builder $query): Builder
    {
        return $query->orderBy('name')->orderBy('state_id');
    }

    public function option(Model $record): array
    {
        return ['value' => $record->id, 'label' => $record->name, 'hint' => $record->state->uf];
    }
}
