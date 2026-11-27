<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\System\Appearance\Appearance;
use App\Domain\System\Appearance\AppIcons;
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

    /**
     * O manifesto do app instalado (ADR-034), de cada app (`?app=web|portal`, config/pwa.php): nome, cores e ícones da
     * aparência. Sem cache longo: trocou a aparência, o navegador vê na próxima visita.
     */
    public function manifest(Request $request): JsonResponse
    {
        $apps = (array) config('pwa.apps');
        $key = is_string($request->query('app')) && array_key_exists($request->query('app'), $apps) ? $request->query('app') : 'web';
        $app = (array) $apps[$key];
        $brand = $this->appearance->current();
        $text = fn (string $value): string => str_replace('{produto}', $brand['product_name'], $value);
        $icon = fn (string $variant, string $sizes, string $purpose): array => ['src' => '/api/v1/brand/app-icon/'.$variant.'.png?v='.$brand['version'], 'sizes' => $sizes, 'type' => 'image/png', 'purpose' => $purpose];

        return response()->json([
            'id' => '/',
            'name' => $text((string) ($app['name'] ?? '{produto}')),
            'short_name' => $brand['product_name'],
            'description' => $text((string) ($app['description'] ?? '')),
            'lang' => str_replace('_', '-', (string) config('app.locale')),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $brand['colors']['background_page'],
            'theme_color' => $brand['colors']['background_page'],
            'icons' => [$icon('192', '192x192', 'any'), $icon('512', '512x512', 'any'), $icon('maskable-512', '512x512', 'maskable')],
            'shortcuts' => array_map(fn (array $shortcut): array => [
                'name' => $text((string) $shortcut['name']),
                'url' => (string) $shortcut['url'],
                'icons' => [['src' => '/api/v1/brand/app-icon/192.png?v='.$brand['version'], 'sizes' => '192x192']],
            ], (array) ($app['shortcuts'] ?? [])),
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'no-cache'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Um ícone do app instalado (PNG, gerado uma vez por versão da aparência). Com ?v= da versão, cache de 1 ano. */
    public function appIcon(Request $request, string $variant, AppIcons $icons): SymfonyResponse
    {
        $path = $icons->path($variant);
        $cache = $request->query('v') === $this->appearance->current()['version'] ? 'public, max-age=31536000, immutable' : 'public, max-age=3600';

        return Storage::disk(BrandFiles::DISK)->response($path, headers: ['Content-Type' => 'image/png', 'Cache-Control' => $cache]);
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
