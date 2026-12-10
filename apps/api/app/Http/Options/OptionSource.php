<?php

declare(strict_types=1);

namespace App\Http\Options;

use App\Domain\Identity\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma fonte de opções do UiSelect2 (ADR-012/015): GET /api/v1/options/{key}?q=&limit=10 busca, e ?ids[]= traz o nome
 * dos já escolhidos. Sempre limitada (10 por padrão, no máximo 50): nunca devolve a lista inteira.
 *
 * Dependente: os parâmetros de params() chegam na query (ex.: cities recebe states[]=RS&states[]=SC) e query()
 * filtra por eles. Um select2 dependente só mostra o que vale para o campo de que depende.
 *
 * @template TModel of Model
 */
abstract class OptionSource
{
    /** Chave na API e no Field::select2(..., 'chave'). Ex.: "cities". */
    abstract public static function key(): string;

    /**
     * Grupo de cache (config/app_cache.php) para as respostas desta fonte, ou null (sem cache). Só para listas que são
     * iguais para todo mundo e quase nunca mudam (ex.: estados e cidades): a resposta é guardada pelos parâmetros e pela
     * busca, sem olhar quem pediu (ADR-035).
     */
    public function cacheGroup(): ?string
    {
        return null;
    }

    /** O módulo da fonte (ADR-037): desligado, a fonte responde 404. Null: de nenhum módulo (nunca some). */
    public function module(): ?string
    {
        return null;
    }

    /** Permissão para usar a fonte. Null = qualquer pessoa logada. */
    public function permission(): ?string
    {
        return null;
    }

    /**
     * Parâmetros aceitos (cada um é uma lista de valores). Ex.: ['states'].
     *
     * @return list<string>
     */
    public function params(): array
    {
        return [];
    }

    /**
     * O que esta pessoa pode escolher, já filtrado pelos parâmetros.
     *
     * @param  array<string, list<string>>  $params
     * @return Builder<TModel>
     */
    abstract public function query(User $user, array $params): Builder;

    /** O que a busca digitada procura. */
    abstract public function search(Builder $query, string $term): Builder;

    public function order(Builder $query): Builder
    {
        return $query->orderBy($query->getModel()->getQualifiedKeyName());
    }

    /**
     * Uma opção: ['value' => id, 'label' => texto, 'hint' => segunda linha (opcional)].
     *
     * @param  TModel  $record
     * @return array{value: int|string, label: string, hint?: string|null}
     */
    abstract public function option(Model $record): array;
}
