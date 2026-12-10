<?php

declare(strict_types=1);

namespace App\Domain\Territory;

use App\Domain\Territory\Ports\IbgeSource;
use App\Domain\Territory\Ports\PlaceNames;
use App\Infrastructure\Ibge\IbgeHttpSource;
use App\Support\Modules\Module;

/**
 * Módulo Territory (ADR-023): estados e cidades do IBGE. Outros módulos guardam `state_id`/`city_id` (o código do IBGE)
 * e escolhem pelas fontes `states` e `cities` do select2.
 */
final class TerritoryModule extends Module
{
    public function name(): string
    {
        return 'Territory';
    }

    public function label(): string
    {
        return 'Estados e cidades';
    }

    public function description(): string
    {
        return 'A lista do IBGE para os campos de estado e cidade.';
    }

    /** Módulo da casca: ligado até alguém desligar em Plataforma → Módulos (ADR-037). */
    public function enabledByDefault(): bool
    {
        return true;
    }

    public function bindings(): array
    {
        return [IbgeSource::class => IbgeHttpSource::class, PlaceNames::class => EloquentPlaceNames::class];
    }
}
