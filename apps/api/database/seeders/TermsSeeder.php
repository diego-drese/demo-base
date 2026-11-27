<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Terms\Actions\SeedDrafts;
use Illuminate\Database\Seeder;

/**
 * Os rascunhos de termos e políticas de exemplo (ADR-030), de acordo com os fronts de config/terms.php. Roda no
 * `make setup` e no `make terms-seed` (de novo depois de acrescentar um front: só cria o que falta).
 */
final class TermsSeeder extends Seeder
{
    public function run(SeedDrafts $seed): void
    {
        $created = $seed();
        $this->command?->info($created === [] ? 'Nenhum rascunho novo.' : 'Rascunhos criados: '.implode(', ', $created));
    }
}
