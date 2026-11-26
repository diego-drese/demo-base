<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Contracts\Events\Dispatcher;

/**
 * Os módulos ativos (config/modules.php). Registrar um módulo liga os listeners dele: um módulo novo reage a eventos
 * de outro sem mexer no módulo que publica.
 */
final class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    public function __construct(private readonly Dispatcher $events) {}

    /** @param class-string<Module>|Module $module */
    public function register(string|Module $module): Module
    {
        $module = is_string($module) ? new $module : $module;

        if (isset($this->modules[$module->name()])) {
            return $this->modules[$module->name()];
        }

        $this->modules[$module->name()] = $module;

        foreach ($module->listeners() as $event => $listeners) {
            foreach ($listeners as $listener) {
                $this->events->listen($event, $listener);
            }
        }

        return $module;
    }

    /** @return array<string, Module> */
    public function all(): array
    {
        return $this->modules;
    }
}
