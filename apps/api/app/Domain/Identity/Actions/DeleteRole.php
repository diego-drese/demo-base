<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use DomainException;

/** Apagar um perfil: nunca o de sistema, nem um que alguém ainda usa (troque o perfil dessas pessoas antes). */
final class DeleteRole
{
    public function __invoke(User $by, Role $role): void
    {
        if ($role->is_system) {
            throw new DomainException('O perfil '.$role->name.' é do sistema e não se apaga.');
        }
        $inUse = $role->users()->count();
        if ($inUse > 0) {
            throw new DomainException("O perfil {$role->name} ainda é usado por {$inUse} pessoa(s). Troque o perfil delas antes.");
        }

        $role->delete();
    }
}
