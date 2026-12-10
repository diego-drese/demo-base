<?php

declare(strict_types=1);

use App\Domain\Identity\DeviceSessions;
use App\Http\Middleware\EnforceDeviceSession;
use App\Http\Middleware\EnsureMfaCompleted;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Rotas que não são de nenhum domínio (as telas genéricas: Resource, opções, exportar), em /api/v1.
        // As rotas de cada domínio ficam em routes/modules/<modulo>.php e o ModulesServiceProvider monta (ADR-016).
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Os fronts falam com a API na mesma origem (o Caddy/Vite de cada um encaminha /api): sessão por cookie + XSRF (ADR-004/008).
        $middleware->statefulApi();
        // Em toda requisição logada: quem foi desativado sai (401), a sessão do aparelho precisa valer (401) e o MFA
        // precisa ter sido concluído quando exigido ou ligado (403) e os termos obrigatórios em vigor precisam estar aceitos
        // (403). Todos com `code` para o app reagir (ADR-017/021/030).
        $middleware->encryptCookies(except: [DeviceSessions::DEVICE_COOKIE]);
        $middleware->api(append: [EnsureUserIsActive::class, EnforceDeviceSession::class, EnsureMfaCompleted::class, EnsureTermsAccepted::class]);
        // Rota de módulo desligado em Plataforma → Módulos responde 404 (ADR-037).
        $middleware->alias(['module' => EnsureModuleEnabled::class]);
        // O IP real vem do X-Forwarded-For dos proxies da rede privada (Caddy, Vite no dev). TRUSTED_PROXIES sobrescreve.
        $middleware->trustProxies(at: array_filter(explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
