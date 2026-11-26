<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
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
                $last = time();
            }
        });

        // Pulse: só quem tem a permissão (ADR-012). As permissões chegam no bloco 6; até lá, só no ambiente local.
        Gate::define('viewPulse', fn ($user = null): bool => app()->environment('local') || ($user?->can('operations.pulse') ?? false));
    }
}
