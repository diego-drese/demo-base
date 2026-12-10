<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\MenuItem;
use App\Support\Cache\AppCache;
use Illuminate\Support\Facades\DB;

/**
 * Grava o menu que o código declara (ADR-031; quem descobre é o MenuDiscovery, pelo `permissions:sync`). Diferente do
 * sulradio, o padrão SEMPRE acompanha o código (nome, grupo, ícone, ordem, permissão); a troca feita na tela fica por
 * cima e não é tocada. O que sumiu do código fica órfão (sai do menu) e volta se o código voltar.
 */
final class SyncMenu
{
    /**
     * @param  list<array{app: string, kind: string, key: string, area: string, label: string, group: ?string, icon: string, order: int, permission: ?string, source?: string, module?: ?string}>  $declared
     * @return array{created: int, orphaned: int}
     */
    public function __invoke(array $declared): array
    {
        return DB::transaction(function () use ($declared): array {
            $created = 0;
            $seen = [];
            foreach ($declared as $row) {
                $item = MenuItem::query()->firstOrNew(['app' => $row['app'], 'key' => $row['key']]);
                $created += $item->exists ? 0 : 1;
                $item->fill([
                    'kind' => $row['kind'],
                    'area' => $row['area'],
                    'default_label' => $row['label'],
                    'default_group' => $row['group'],
                    'default_icon' => $row['icon'],
                    'default_order' => $row['order'],
                    'permission' => $row['permission'],
                    'source' => $row['source'] ?? null,
                    'module' => $row['module'] ?? null,
                    'orphaned_at' => null,
                ])->save();
                $seen[] = $item->id;
            }
            $orphaned = MenuItem::query()->whereNotIn('id', $seen)->whereNull('orphaned_at')->update(['orphaned_at' => now()]);
            // O que mudou item a item já limpou o cache (MenuItem::booted); o update em massa não passa por lá.
            if ($orphaned > 0) {
                AppCache::forget('menu');
            }

            return ['created' => $created, 'orphaned' => $orphaned];
        });
    }
}
