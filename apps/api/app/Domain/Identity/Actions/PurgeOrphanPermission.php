<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Apagar de vez uma permissão órfã (ADR-031): sai do catálogo e dos perfis que a tinham. Só órfã: a que o código ainda
 * declara voltaria no próximo sync.
 */
final class PurgeOrphanPermission
{
    public function __invoke(Permission $permission): int
    {
        if ($permission->orphaned_at === null) {
            throw new DomainException('Só dá para apagar uma permissão órfã (que sumiu do código).');
        }

        return DB::transaction(function () use ($permission): int {
            $touched = 0;
            foreach (Role::query()->whereJsonContains('permissions', $permission->name)->get() as $role) {
                $role->permissions = array_values(array_diff($role->permissions, [$permission->name]));
                $role->save();
                $touched++;
            }
            $permission->delete();

            return $touched;
        });
    }
}
