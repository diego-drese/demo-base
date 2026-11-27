<?php

declare(strict_types=1);

namespace App\Domain\Territory;

use App\Domain\Territory\Models\City;
use App\Domain\Territory\Models\State;
use App\Domain\Territory\Ports\PlaceNames;
use App\Support\Cache\AppCache;

final class EloquentPlaceNames implements PlaceNames
{
    /** Nomes do IBGE: quase nunca mudam, ficam no cache (grupo "territorio", ADR-035; o ibge:sync limpa). */
    public function city(int $id): ?string
    {
        return AppCache::remember('territorio', "city:{$id}", static function () use ($id): ?string {
            $city = City::query()->with('state')->find($id);

            return $city === null ? null : $city->name.' · '.$city->state->uf;
        });
    }

    public function state(int $id): ?string
    {
        return AppCache::remember('territorio', "state:{$id}", static fn (): ?string => State::query()->whereKey($id)->value('uf'));
    }

    public function states(array $ids): array
    {
        return State::query()->whereKey($ids)->pluck('uf', 'id')->all();
    }
}
