<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\System\Actions\ClearCache;
use App\Support\Cache\AppCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Plataforma → Cache (ADR-035; só super administrador): os grupos do cache da aplicação e o botão de limpar. */
final class CacheController
{
    public function index(): JsonResponse
    {
        $groups = [];
        foreach (AppCache::groups() as $key => $group) {
            $groups[] = ['key' => $key, 'label' => $group['label'], 'description' => $group['description'], 'ttl' => $group['ttl'], 'cleared_at' => AppCache::clearedAt($key)];
        }

        return response()->json(['data' => ['store' => (string) config('cache.default'), 'groups' => $groups]]);
    }

    public function clear(Request $request, ClearCache $clear): JsonResponse
    {
        $data = $request->validate(['group' => ['nullable', 'string', Rule::in(array_keys(AppCache::groups()))]], ['group.in' => 'Grupo de cache desconhecido.']);

        return response()->json(['data' => ['message' => $clear($data['group'] ?? null)]]);
    }
}
