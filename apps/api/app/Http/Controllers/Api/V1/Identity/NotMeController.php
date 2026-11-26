<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\ReportNotMe;
use App\Domain\Identity\Exceptions\InvalidAccessLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/** "Não fui eu", sem login, pelo link do e-mail de aparelho novo: mostra qual acesso é e encerra (base: seadv2). */
final class NotMeController
{
    public function show(string $token, ReportNotMe $report): JsonResponse
    {
        try {
            $session = $report->preview($token);
        } catch (InvalidAccessLink $refusal) {
            throw ValidationException::withMessages(['token' => 'Link inválido ou já usado.']);
        }

        return response()->json(['data' => [
            'device' => $session->device_label,
            'ip' => $session->ip,
            'created_at' => $session->created_at->toIso8601String(),
            'active' => $session->isValid(),
        ]]);
    }

    public function store(string $token, ReportNotMe $report): JsonResponse
    {
        try {
            $report($token);
        } catch (InvalidAccessLink $refusal) {
            throw ValidationException::withMessages(['token' => 'Link inválido ou já usado.']);
        }

        return response()->json(['data' => ['revoked' => true]]);
    }
}
