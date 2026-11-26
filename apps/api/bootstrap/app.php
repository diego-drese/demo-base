<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Cada módulo tem o seu arquivo em routes/modules/<modulo>.php, montado em /api/v1 (PADROES.md: "Criar um módulo").
        then: function (): void {
            foreach (glob(base_path('routes/modules/*.php')) ?: [] as $file) {
                Route::middleware('api')->prefix('api/v1')->group($file);
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Os fronts falam com a API na mesma origem (o Caddy/Vite de cada um encaminha /api): sessão por cookie + XSRF (ADR-004/008).
        $middleware->statefulApi();
        // O IP real vem do X-Forwarded-For dos proxies da rede privada (Caddy, Vite no dev). TRUSTED_PROXIES sobrescreve.
        $middleware->trustProxies(at: array_filter(explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
