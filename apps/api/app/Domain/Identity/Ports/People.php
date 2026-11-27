<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Notifications\Ports\Recipient;

/** Quem está no sistema, para outros módulos (ex.: os alertas da plataforma vão para os super administradores). */
interface People
{
    /** @return list<Recipient> os super administradores ativos */
    public function superadmins(): array;

    /**
     * As pessoas ativas deste tipo ("user", "portal_user") entre estes ids, para avisar (ex.: quem aceitou um termo).
     *
     * @param  list<int>  $ids
     * @return list<Recipient>
     */
    public function active(string $type, array $ids): array;

    /** Quantas pessoas ativas deste tipo existem (ex.: "aceita por 120 de 300"). */
    public function countActive(string $type): int;
}
