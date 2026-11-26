<?php

declare(strict_types=1);

namespace App\Domain\Territory\Ports;

/** De onde vêm os municípios do IBGE: a API de localidades (Infrastructure/Ibge) ou o arquivo do repositório. */
interface IbgeSource
{
    /**
     * Um item por município, com o estado dele.
     *
     * @return list<array{city_id: int, city_name: string, state_id: int, uf: string, state_name: string, region: string}>
     */
    public function municipalities(): array;
}
