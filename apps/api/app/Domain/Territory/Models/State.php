<?php

declare(strict_types=1);

namespace App\Domain\Territory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Um estado (UF). O id é o código do IBGE (RS = 43).
 *
 * @property int $id
 * @property string $uf
 * @property string $name
 * @property string $region
 */
final class State extends Model
{
    public $incrementing = false;

    protected $fillable = ['id', 'uf', 'name', 'region'];

    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
