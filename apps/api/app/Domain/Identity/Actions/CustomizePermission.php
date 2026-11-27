<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Permission;
use DomainException;

/**
 * Trocar o rótulo e o grupo de uma permissão como aparecem em Perfis (ADR-031). O nome técnico não muda (é o que o
 * código confere). Igual ao do código = sem troca.
 */
final class CustomizePermission
{
    public function __invoke(Permission $permission, ?string $label, ?string $group): Permission
    {
        $label = trim((string) $label);
        $group = trim((string) $group);
        if ($label === '' || $group === '') {
            throw new DomainException('Informe o rótulo e o grupo.');
        }
        $permission->fill([
            'custom_label' => $label === $permission->label ? null : $label,
            'custom_group' => $group === $permission->group ? null : $group,
        ])->save();

        return $permission;
    }
}
