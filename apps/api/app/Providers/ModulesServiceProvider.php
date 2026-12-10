<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Modules\Module;
use App\Support\Modules\ModuleRegistry;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Carrega os módulos de config/modules.php (ADR-016): bindings das portas, boot, migrations da pasta do módulo e rotas
 * em /api/v1. Módulo novo não mexe aqui: `make module n=Nome` cria tudo e acrescenta em config/modules.php.
 *
 * Ligar e desligar (ADR-037): o módulo é sempre carregado (as migrations rodam, os dados ficam), mas, desligado:
 * - as rotas dele respondem 404 (middleware `module:<Nome>`);
 * - os ouvintes dele não rodam;
 * - quem usa as portas dele recebe as implementações de whenDisabled() (as que não fazem nada).
 */
final class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(ModuleSwitch::class);
    }

    public function boot(ModuleRegistry $registry): void
    {
        foreach (config('modules', []) as $class) {
            $module = $registry->register($class);
            $this->bindPorts($module);

            // Os ouvintes do módulo (Module::listeners()): reagem a eventos de qualquer módulo ou do Laravel. A conferência
            // de "ligado" é na hora do evento (a chave muda sem reiniciar nada); o ouvinte em fila continua indo para a fila.
            foreach ($module->listeners() as $event => $listeners) {
                foreach ($listeners as $listener) {
                    Event::listen($event, $module->canBeDisabled() ? self::guarded($module, $listener) : $listener);
                }
            }

            $module->boot();

            if (is_dir($module->migrationsPath())) {
                $this->loadMigrationsFrom($module->migrationsPath());
            }

            if (is_file($module->routesPath()) && ! $this->app->routesAreCached()) {
                $middleware = $module->canBeDisabled() ? ['api', 'module:'.$module->name()] : ['api'];
                Route::middleware($middleware)->prefix('api/v1')->group($module->routesPath());
            }
        }
    }

    private function bindPorts(Module $module): void
    {
        $off = $module->canBeDisabled() ? $module->whenDisabled() : [];
        foreach ($module->bindings() as $abstract => $concrete) {
            if (! isset($off[$abstract])) {
                $this->app->bind($abstract, $concrete);

                continue;
            }
            $silent = $off[$abstract];
            $this->app->bind($abstract, static fn (Application $app): object => $app->make($app->make(ModuleSwitch::class)->enabled($module) ? $concrete : $silent));
        }
    }

    private static function guarded(Module $module, string $listener): \Closure
    {
        return static function (mixed ...$payload) use ($module, $listener): mixed {
            if (! app(ModuleSwitch::class)->enabled($module)) {
                return null;
            }
            /** @var Dispatcher $events */
            $events = app('events');

            return $events->makeListener($listener)(...$payload);
        };
    }
}
