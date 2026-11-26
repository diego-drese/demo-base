<?php

declare(strict_types=1);

namespace App\Infrastructure\Ibge;

use App\Domain\Territory\Ports\IbgeSource;

/** O arquivo do repositório (database/data/ibge-municipios.json): o mesmo que a migration carrega. */
final class IbgeFileSource implements IbgeSource
{
    public function __construct(private readonly ?string $path = null) {}

    public function municipalities(): array
    {
        $data = json_decode((string) file_get_contents($this->path ?? database_path('data/ibge-municipios.json')), true, flags: JSON_THROW_ON_ERROR);
        $states = [];
        foreach ($data['states'] as [$id, $uf, $name, $region]) {
            $states[$id] = ['uf' => $uf, 'state_name' => $name, 'region' => $region];
        }

        return array_map(static fn (array $city) => ['city_id' => $city[0], 'city_name' => $city[2], 'state_id' => $city[1], ...$states[$city[1]]], $data['cities']);
    }
}
