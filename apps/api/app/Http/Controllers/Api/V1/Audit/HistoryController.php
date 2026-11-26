<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Audit;

use App\Domain\Audit\AuditPresenter;
use App\Domain\Shared\Audit\AuditEvent;
use App\Http\Panel\Resources\Audit\AuditScreen;
use Illuminate\Http\JsonResponse;

/** Histórico de um registro (o componente Histórico da ficha): os 50 eventos mais recentes e o link para ver todos. */
final class HistoryController
{
    public const int LIMIT = 50;

    public function __invoke(string $type, string $id, AuditPresenter $presenter): JsonResponse
    {
        $events = AuditEvent::query()->where('resource_type', $type)->where('resource_id', $id)
            ->orderByDesc('occurred_at')->orderByDesc('id')->limit(self::LIMIT + 1)->get();

        return response()->json([
            'data' => $events->take(self::LIMIT)->map(fn (AuditEvent $event) => $presenter->entry($event))->values(),
            'more' => $events->count() > self::LIMIT,
            'all' => AuditScreen::path().'?situacao=todos&tipo='.$type.'&registro='.$id,
        ]);
    }
}
