<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Cache\AppCache;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Cache sempre no Redis (ADR-035): arquivo ou banco não sobem. Os testes usam o "array" (memória).
        $store = (string) config('cache.default');
        if ($store !== 'redis' && ! ($store === 'array' && $this->app->runningUnitTests())) {
            throw new \RuntimeException("CACHE_STORE={$store}: o cache deste sistema é sempre o Redis (ADR-035).");
        }

        // Uma rota declara a permissão que exige, com grupo e rótulo para a tela de perfis (ADR-010):
        //   Route::get(...)->permission('reports.view', 'Relatórios', 'Ver relatórios');
        // Aplica o `can:` e registra no catálogo (permissions:sync).
        Route::macro('permission', function (string $name, string $group, string $label): Route {
            /** @var Route $this */
            $this->middleware('can:'.$name);
            $this->action['permission'] = ['name' => $name, 'group' => $group, 'label' => $label];

            return $this;
        });

        // O catálogo de permissões se atualiza sozinho no fim de toda migration (dev, testes e deploy). O cache da aplicação
        // é limpo junto: código novo pode guardar os dados de outro jeito (ADR-035).
        Event::listen(MigrationsEnded::class, function (): void {
            Artisan::call('permissions:sync');
            AppCache::forgetAll();
        });

        // /up só responde 200 com o MySQL e o Redis acessíveis.
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::connection()->select('select 1');
            Redis::connection()->ping();
        });

        // Batimento do worker (Horizon): o healthcheck do container confere a data deste arquivo.
        Queue::looping(function (): void {
            static $last = 0;

            if (time() - $last >= 30) {
                @touch(storage_path('framework/worker-heartbeat'));
                // Também no Redis: o painel do sistema lê daqui, mesmo com a API em outro servidor.
                rescue(fn () => Cache::put('heartbeat:worker', time(), 600), report: false);
                $last = time();
            }
        });

        // Pulse: só super administrador (ADR-019); no ambiente local, liberado.
        Gate::define('viewPulse', fn ($user = null): bool => app()->environment('local') || ($user?->can('system.panel') ?? false));
    }
}
