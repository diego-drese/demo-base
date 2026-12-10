<?php

declare(strict_types=1);

namespace App\Support\Modules;

/**
 * Os módulos instalados (config/modules.php). Quem liga as portas, os ouvintes e as rotas de cada um é o
 * ModulesServiceProvider; quem diz se está ligado para o cliente é o ModuleSwitch (ADR-037).
 */
final class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    /** @param class-string<Module>|Module $module */
    public function register(string|Module $module): Module
    {
        $module = is_string($module) ? new $module : $module;

        if (isset($this->modules[$module->name()])) {
            return $this->modules[$module->name()];
        }

        $this->modules[$module->name()] = $module;

        return $module;
    }

    /** @return array<string, Module> */
    public function all(): array
    {
        return $this->modules;
    }
}
