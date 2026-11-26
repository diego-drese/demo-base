<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\System\Appearance\Appearance;
use App\Domain\System\Appearance\BrandFiles;
use App\Domain\System\Appearance\ThemeTokens;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Administração → Aparência (ADR-028), só super administrador: nome, tema, cores do claro e do escuro, logo e ícone. */
final class AppearanceController
{
    public function __construct(private readonly Appearance $appearance) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->payload()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_name' => ['required', 'string', 'max:60'],
            'preset' => ['nullable', 'string', 'max:30'],
            'colors' => ['required', 'array'],
            'dark_colors' => ['required', 'array'],
        ]);

        try {
            $this->appearance->save($data['product_name'], $data['preset'] ?? null, $data['colors'], $data['dark_colors']);
        } catch (DomainException $refusal) {
            throw ValidationException::withMessages(['colors' => $refusal->getMessage()]);
        }

        return response()->json(['data' => $this->payload()]);
    }

    public function upload(Request $request, string $kind, BrandFiles $files): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048']]);
        try {
            $files->store($kind, $request->file('file'));
        } catch (DomainException $refusal) {
            throw ValidationException::withMessages(['file' => $refusal->getMessage()]);
        }

        return response()->json(['data' => $this->payload()]);
    }

    public function destroy(string $kind, BrandFiles $files): JsonResponse
    {
        $files->remove($kind);

        return response()->json(['data' => $this->payload()]);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        $current = $this->appearance->current();

        return [
            'product_name' => $current['product_name'],
            'preset' => $current['preset'],
            'colors' => $current['colors'],
            'dark_colors' => $current['dark_colors'],
            'tokens' => array_map(static fn (array $token) => ['variable' => $token[0], 'label' => $token[1]], ThemeTokens::TOKENS),
            'presets' => ThemeTokens::presets(),
            'files' => [
                'logo' => $current['logo_path'] === null ? null : '/api/v1/brand/logo?v='.$current['version'],
                'icon' => $current['icon_path'] === null ? null : '/api/v1/brand/icon?v='.$current['version'],
            ],
        ];
    }
}
