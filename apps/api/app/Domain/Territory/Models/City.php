<?php

declare(strict_types=1);

namespace App\Domain\Territory\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Uma cidade (município). O id é o código do IBGE (Porto Alegre = 4314902); os dois primeiros dígitos são o estado.
 *
 * @property int $id
 * @property int $state_id
 * @property string $name
 * @property string $search_name
 * @property-read State $state
 */
final class City extends Model
{
    public $incrementing = false;

    protected $fillable = ['id', 'state_id', 'name', 'search_name'];

    /** @return BelongsTo<State, $this> */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    /** "São Paulo" → "sao paulo": como a busca compara. */
    public static function normalize(string $name): string
    {
        return Str::lower(Str::ascii(trim($name)));
    }

    /**
     * Busca pelo nome, sem acento e sem diferenciar maiúsculas.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeNamed(Builder $query, string $term): Builder
    {
        return $query->where('search_name', 'like', '%'.self::normalize($term).'%');
    }
}
