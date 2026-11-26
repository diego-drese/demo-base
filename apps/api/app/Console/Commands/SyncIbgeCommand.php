<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Territory\Actions\SyncPlaces;
use App\Infrastructure\Ibge\IbgeFileSource;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Atualiza estados e cidades (ADR-023). Padrão: a API do IBGE. Com --arquivo, o arquivo do repositório (sem internet).
 * Para atualizar o arquivo do repositório também: baixe a lista (o endereço está no próprio arquivo) e abra um PR.
 */
#[Signature('ibge:sync {--arquivo : Lê database/data/ibge-municipios.json em vez da API do IBGE}')]
#[Description('Atualiza estados e cidades pelo código do IBGE')]
final class SyncIbgeCommand extends Command
{
    public function handle(SyncPlaces $sync): int
    {
        $result = $sync($this->option('arquivo') ? new IbgeFileSource : null);
        $this->info("Estados e cidades atualizados: {$result['states']} estados, {$result['cities']} cidades ({$result['new_cities']} nova(s)).");

        return self::SUCCESS;
    }
}
