<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\System\Actions\SetModuleEnabled;
use App\Support\Modules\ModuleRegistry;
use App\Support\Modules\ModuleSwitch;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Plataforma → Módulos (ADR-037; só super administrador): cada módulo, a chave dele e de quem depende. */
final class ModulesController
{
    public function index(ModuleRegistry $registry, ModuleSwitch $switch): JsonResponse
    {
        $modules = [];
        foreach ($registry->all() as $module) {
            $modules[] = [
                'name' => $module->name(),
                'label' => $module->label(),
                'description' => $module->description(),
                'can_disable' => $module->canBeDisabled(),
                'switched_on' => $switch->switchedOn($module),
                'enabled' => $switch->enabled($module),
                'requires' => array_values(array_map(static fn (string $name): string => $switch->find($name)?->label() ?? $name, $module->requires())),
                'changed_at' => $switch->changedAt($module),
            ];
        }

        return response()->json(['data' => $modules]);
    }

    public function update(Request $request, SetModuleEnabled $set, string $name): JsonResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        try {
            return response()->json(['data' => ['message' => $set($name, (bool) $data['enabled'])]]);
        } catch (DomainException $refusal) {
            // A recusa (módulo que não desliga, dependência) vai para a pessoa como está.
            return response()->json(['message' => $refusal->getMessage()], 422);
        }
    }
}
