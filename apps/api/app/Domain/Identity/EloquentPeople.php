<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Ports\People;

final class EloquentPeople implements People
{
    public function superadmins(): array
    {
        return User::query()->where('is_superadmin', true)->where('active', true)->get()->all();
    }

    public function active(string $type, array $ids): array
    {
        return $ids === [] ? [] : array_values(Accounts::query($type)->whereKey($ids)->where('active', true)->get()->all());
    }

    public function countActive(string $type): int
    {
        return Accounts::query($type)->where('active', true)->count();
    }
}
