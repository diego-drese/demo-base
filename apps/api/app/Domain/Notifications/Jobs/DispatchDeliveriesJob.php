<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Jobs;

use App\Domain\Notifications\Actions\DispatchDeliveries;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Entrega logo depois de notificar (ADR-029). Se a fila estiver parada, o agendador entrega (notifications:send). */
final class DispatchDeliveriesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function handle(DispatchDeliveries $dispatch): void
    {
        $dispatch();
    }
}
