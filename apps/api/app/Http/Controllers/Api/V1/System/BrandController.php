<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\System\Appearance\Appearance;
use App\Domain\System\Appearance\BrandFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * A identidade pública da instalação (ADR-028), sem login: as telas de entrar, o portal e os e-mails usam.
 * O CSS das cores e os arquivos levam a versão no endereço (?v=), então podem ficar no cache do navegador.
 */
final class BrandController
{
    public function __construct(private readonly Appearance $appearance) {}

    public function show(): JsonResponse
    {
        $brand = $this->appearance->current();

        return response()->json(['data' => [
            'product_name' => $brand['product_name'],
            'version' => $brand['version'],
            'tokens' => '/api/v1/brand/tokens.css?v='.$brand['version'],
            'logo' => $brand['logo_path'] === null ? null : '/api/v1/brand/logo?v='.$brand['version'],
            'icon' => $brand['icon_path'] === null ? null : '/api/v1/brand/icon?v='.$brand['version'],
            'theme_color' => ['light' => $brand['colors']['background_page'], 'dark' => $brand['dark_colors']['background_page']],
        ]]);
    }

    public function tokens(Request $request): Response
    {
        return response($this->appearance->css(), 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => $request->query('v') === $this->appearance->current()['version'] ? 'public, max-age=31536000, immutable' : 'no-cache',
        ]);
    }

    public function file(string $kind, BrandFiles $files): SymfonyResponse
    {
        $path = $files->path($kind);
        abort_if($path === null || ! Storage::disk(BrandFiles::DISK)->exists($path), 404);

        return Storage::disk(BrandFiles::DISK)->response($path, headers: ['Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}
