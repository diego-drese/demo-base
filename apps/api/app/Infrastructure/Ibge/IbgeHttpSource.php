<?php

declare(strict_types=1);

namespace App\Infrastructure\Ibge;

use App\Domain\Territory\Ports\IbgeSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** A API de localidades do IBGE (pública, sem chave). Endereço em config/services.php (`IBGE_MUNICIPALITIES_URL`). */
final class IbgeHttpSource implements IbgeSource
{
    public function municipalities(): array
    {
        $data = Http::timeout(120)->connectTimeout(20)->retry(3, 3000)->get((string) config('services.ibge.municipalities_url'))->throw()->json();
        if (! is_array($data)) {
            throw new RuntimeException('Resposta inesperada da API de municípios do IBGE.');
        }

        return array_values(array_map(static fn (array $row) => [
            'city_id' => (int) $row['municipio-id'],
            'city_name' => (string) $row['municipio-nome'],
            'state_id' => (int) $row['UF-id'],
            'uf' => (string) $row['UF-sigla'],
            'state_name' => (string) $row['UF-nome'],
            'region' => (string) $row['regiao-nome'],
        ], $data));
    }
}
