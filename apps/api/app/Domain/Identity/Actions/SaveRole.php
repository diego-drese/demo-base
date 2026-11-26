<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use DomainException;
use Illuminate\Support\Str;

/**
 * Criar ou alterar um perfil: nome único e só permissões que existem no catálogo. O Administrador é perfil de sistema:
 * pode tudo e não se edita (ADR-010).
 */
final class SaveRole
{
    /**
     * @param  array{name: string, requires_mfa?: bool, permissions?: list<string>}  $data
     */
    public function __invoke(User $by, ?Role $role, array $data): Role
    {
        if ($role?->is_system) {
            throw new DomainException('O perfil '.$role->name.' é do sistema e não se altera: ele pode tudo.');
        }

        $name = trim($data['name']);
        if (Role::query()->where('name', $name)->when($role !== null, fn ($query) => $query->whereKeyNot($role->id))->exists()) {
            throw new DomainException('Já existe um perfil com este nome.');
        }

        $permissions = array_values(array_unique($data['permissions'] ?? []));
        $unknown = array_diff($permissions, Permission::query()->current()->whereIn('name', $permissions)->pluck('name')->all());
        if ($unknown !== []) {
            throw new DomainException('Permissão desconhecida: '.implode(', ', $unknown).'.');
        }
        sort($permissions);

        $role ??= new Role(['key' => self::uniqueKey($name)]);
        $role->fill(['name' => $name, 'requires_mfa' => (bool) ($data['requires_mfa'] ?? false), 'permissions' => $permissions])->save();

        return $role;
    }

    private static function uniqueKey(string $name): string
    {
        $base = Str::slug($name) ?: 'perfil';
        $key = $base;
        for ($i = 2; Role::query()->where('key', $key)->exists(); $i++) {
            $key = $base.'-'.$i;
        }

        return $key;
    }
}
