<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Actions\SyncPermissions;
use App\Http\Panel\PermissionDiscovery;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Atualiza o catálogo de permissões a partir das rotas e das telas (ADR-010). Roda sozinho no fim de toda migration
 * (AppServiceProvider), então não é preciso lembrar: rota ou tela nova já aparece na tela de perfis.
 */
#[Signature('permissions:sync')]
#[Description('Atualiza o catálogo de permissões (rotas com ->permission() e telas de config/screens.php)')]
final class SyncPermissionsCommand extends Command
{
    public function handle(PermissionDiscovery $discovery, SyncPermissions $sync): int
    {
        $result = $sync($discovery->all());
        $this->info("Catálogo de permissões atualizado: {$result['created']} nova(s), {$result['orphaned']} órfã(s).");

        return self::SUCCESS;
    }
}
