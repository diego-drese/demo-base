<?php

declare(strict_types=1);

namespace App\Domain\Territory;

use App\Domain\Territory\Models\City;
use App\Domain\Territory\Models\State;
use App\Domain\Territory\Ports\PlaceNames;

final class EloquentPlaceNames implements PlaceNames
{
    public function city(int $id): ?string
    {
        $city = City::query()->with('state')->find($id);

        return $city === null ? null : $city->name.' · '.$city->state->uf;
    }

    public function state(int $id): ?string
    {
        return State::query()->whereKey($id)->value('uf');
    }

    public function states(array $ids): array
    {
        return State::query()->whereKey($ids)->pluck('uf', 'id')->all();
    }
}
