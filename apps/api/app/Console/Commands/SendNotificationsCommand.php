<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Notifications\Actions\DispatchDeliveries;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Entrega o e-mail e o push que estão na vez (ADR-029). O agendador roda a cada minuto; funciona com a fila parada. */
#[Signature('notifications:send')]
#[Description('Entrega as notificações por e-mail e push que estão na vez')]
final class SendNotificationsCommand extends Command
{
    public function handle(DispatchDeliveries $dispatch): int
    {
        $count = $dispatch();
        if ($count > 0) {
            $this->info("Entregas processadas: {$count}.");
        }

        return self::SUCCESS;
    }
}
