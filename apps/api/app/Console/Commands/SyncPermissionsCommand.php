<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Actions\SyncMenu;
use App\Domain\Identity\Actions\SyncPermissions;
use App\Http\Panel\MenuDiscovery;
use App\Http\Panel\PermissionDiscovery;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Atualiza o catálogo de permissões e o menu dos apps a partir do código: rotas, telas, módulos e config (ADR-010/031).
 * Roda sozinho no fim de toda migration (AppServiceProvider), então não é preciso lembrar: rota ou tela nova já aparece
 * em Perfis e no menu. Permissão ou endereço repetido de dois jeitos para o sync com a explicação.
 */
#[Signature('permissions:sync')]
#[Description('Atualiza o catálogo de permissões e o menu dos apps (rotas, telas, módulos e config)')]
final class SyncPermissionsCommand extends Command
{
    public function handle(PermissionDiscovery $discovery, SyncPermissions $sync, MenuDiscovery $menuDiscovery, SyncMenu $syncMenu): int
    {
        $result = $sync($discovery->all());
        $this->info("Catálogo de permissões atualizado: {$result['created']} nova(s), {$result['orphaned']} órfã(s).");
        $menu = $syncMenu($menuDiscovery->all());
        $this->info("Menu atualizado: {$menu['created']} item(ns) novo(s), {$menu['orphaned']} órfão(s).");

        return self::SUCCESS;
    }
}
