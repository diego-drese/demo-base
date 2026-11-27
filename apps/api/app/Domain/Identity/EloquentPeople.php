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
}
