<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Carrega os módulos de config/modules.php (ADR-016): bindings das portas, boot, migrations da pasta do módulo e rotas
 * em /api/v1. Módulo novo não mexe aqui: `make module n=Nome` cria tudo e acrescenta em config/modules.php.
 */
final class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
    }

    public function boot(ModuleRegistry $registry): void
    {
        foreach (config('modules', []) as $class) {
            $module = $registry->register($class);

            foreach ($module->bindings() as $abstract => $concrete) {
                $this->app->bind($abstract, $concrete);
            }

            // Os ouvintes do módulo (Module::listeners()): reagem a eventos de qualquer módulo ou do Laravel.
            foreach ($module->listeners() as $event => $listeners) {
                foreach ($listeners as $listener) {
                    Event::listen($event, $listener);
                }
            }

            $module->boot();

            if (is_dir($module->migrationsPath())) {
                $this->loadMigrationsFrom($module->migrationsPath());
            }

            if (is_file($module->routesPath()) && ! $this->app->routesAreCached()) {
                Route::middleware('api')->prefix('api/v1')->group($module->routesPath());
            }
        }
    }
}
