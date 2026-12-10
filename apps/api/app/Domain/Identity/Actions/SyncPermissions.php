<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Permission;
use App\Support\Cache\AppCache;

/**
 * Grava o catálogo de permissões a partir do que as rotas e as telas declaram (quem descobre é o `permissions:sync`).
 * Permissão nova entra; a que sumiu fica marcada como órfã (some da tela de perfis, mas nada é tirado dos perfis);
 * a que voltou deixa de ser órfã.
 */
final class SyncPermissions
{
    /**
     * @param  list<array{name: string, group: string, label: string, source?: string, module?: ?string}>  $declared
     * @return array{created: int, orphaned: int}
     */
    public function __invoke(array $declared): array
    {
        $names = array_column($declared, 'name');
        $before = Permission::query()->pluck('name')->all();

        foreach ($declared as $permission) {
            Permission::query()->updateOrCreate(['name' => $permission['name']], [
                'group' => $permission['group'],
                'label' => $permission['label'],
                'source' => $permission['source'] ?? null,
                'module' => $permission['module'] ?? null,
                'orphaned_at' => null,
            ]);
        }

        $orphaned = Permission::query()->whereNotIn('name', $names)->whereNull('orphaned_at')->update(['orphaned_at' => now()]);
        if ($orphaned > 0) {
            AppCache::forget('permissoes');
        }

        return ['created' => count(array_diff($names, $before)), 'orphaned' => $orphaned];
    }
}
