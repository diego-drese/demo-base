<?php

declare(strict_types=1);

namespace App\Domain\Territory\Actions;

use App\Domain\Territory\Models\City;
use App\Domain\Territory\Ports\IbgeSource;
use App\Support\Cache\AppCache;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Atualiza estados e cidades pelo código do IBGE (base: ImportCities do seadv2): cria o que é novo e atualiza nome,
 * sigla e região do que já existe. Nada é apagado: um município que sumisse da fonte continua valendo nos cadastros.
 */
final class SyncPlaces
{
    /** Menos que isso é resposta quebrada da fonte, não o Brasil. */
    private const int MIN_CITIES = 5000;

    public function __construct(private readonly IbgeSource $source) {}

    /** @return array{states: int, cities: int, new_cities: int} */
    public function __invoke(?IbgeSource $source = null): array
    {
        $rows = ($source ?? $this->source)->municipalities();
        if (count($rows) < self::MIN_CITIES) {
            throw new DomainException('A fonte do IBGE trouxe só '.count($rows).' municípios. Nada foi alterado.');
        }

        $now = now();
        $states = [];
        foreach ($rows as $row) {
            $states[$row['state_id']] = ['id' => $row['state_id'], 'uf' => $row['uf'], 'name' => $row['state_name'], 'region' => $row['region'], 'created_at' => $now, 'updated_at' => $now];
        }

        return DB::transaction(function () use ($rows, $states, $now): array {
            DB::table('states')->upsert(array_values($states), ['id'], ['uf', 'name', 'region', 'updated_at']);
            $before = DB::table('cities')->count();
            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('cities')->upsert(array_map(static fn (array $row) => [
                    'id' => $row['city_id'],
                    'state_id' => $row['state_id'],
                    'name' => $row['city_name'],
                    'search_name' => City::normalize($row['city_name']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk), ['id'], ['state_id', 'name', 'search_name', 'updated_at']);
            }

            // As listas de estado e cidade em cache saem (ADR-035).
            AppCache::forget('territorio');

            return ['states' => count($states), 'cities' => count($rows), 'new_cities' => DB::table('cities')->count() - $before];
        });
    }
}
