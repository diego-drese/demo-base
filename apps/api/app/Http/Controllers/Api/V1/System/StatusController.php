<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\System\SystemStatus;
use Illuminate\Http\JsonResponse;

/** Plataforma → Saúde: as verificações e as informações da instalação (só super administrador). */
final class StatusController
{
    public function __invoke(SystemStatus $status): JsonResponse
    {
        return response()->json(['data' => [
            'checks' => $status->checks(),
            'info' => $status->info(),
            'links' => [['label' => 'Horizon (filas)', 'url' => '/horizon'], ['label' => 'Pulse (desempenho)', 'url' => '/pulse']],
            'checked_at' => now()->toIso8601String(),
        ]]);
    }
}
