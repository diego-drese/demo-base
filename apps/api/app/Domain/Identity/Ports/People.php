<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Notifications\Ports\Recipient;

/** Quem está no sistema, para outros módulos (ex.: os alertas da plataforma vão para os super administradores). */
interface People
{
    /** @return list<Recipient> os super administradores ativos */
    public function superadmins(): array;
}
