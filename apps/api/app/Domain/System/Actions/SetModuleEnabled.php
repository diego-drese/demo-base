<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Support\Modules\Module;
use App\Support\Modules\ModuleRegistry;
use App\Support\Modules\ModuleSwitch;
use DomainException;

/**
 * Plataforma → Módulos (ADR-037): o super administrador libera (liga) ou recolhe (desliga) um módulo para o cliente.
 * - System e Identity (e todo módulo que diz canBeDisabled() = false) não desligam;
 * - não liga sem os módulos de que depende; não desliga com um módulo ligado que depende dele;
 * - desligar não apaga nada: menu, telas, ajuda e permissões somem, as rotas respondem 404, os dados ficam.
 * Fica na auditoria.
 */
final class SetModuleEnabled
{
    public function __construct(private readonly ModuleSwitch $modules, private readonly AuditLogger $audit) {}

    /** Devolve a mensagem para a pessoa. */
    public function __invoke(string $name, bool $enabled): string
    {
        $module = $this->modules->find($name) ?? throw new DomainException('Módulo desconhecido.');
        if (! $module->canBeDisabled()) {
            throw new DomainException("{$module->label()} não pode ser desligado: sem ele o sistema não abre.");
        }

        if ($enabled) {
            $off = array_filter($this->required($module), fn (Module $required): bool => ! $this->modules->enabled($required));
            if ($off !== []) {
                throw new DomainException("Ligue antes: {$this->names($off)}. {$module->label()} depende disso.");
            }
        } else {
            $on = array_filter($this->dependents($module), fn (Module $dependent): bool => $this->modules->switchedOn($dependent));
            if ($on !== []) {
                throw new DomainException("Desligue antes: {$this->names($on)}. Depende de {$module->label()}.");
            }
        }

        if ($this->modules->switchedOn($module) === $enabled) {
            return $enabled ? "{$module->label()} já está ligado." : "{$module->label()} já está desligado.";
        }

        $this->modules->set($module, $enabled);
        $this->audit->record($enabled ? 'system.module_enabled' : 'system.module_disabled', metadata: ['module' => $module->label()]);

        return $enabled ? "{$module->label()} ligado: já aparece para quem tem permissão." : "{$module->label()} desligado: sumiu do sistema. Os dados continuam guardados.";
    }

    /** @return list<Module> */
    private function required(Module $module): array
    {
        return array_values(array_filter(array_map(fn (string $name): ?Module => $this->modules->find($name), $module->requires())));
    }

    /** @return list<Module> os módulos instalados que dependem deste */
    private function dependents(Module $module): array
    {
        $dependents = [];
        foreach (app(ModuleRegistry::class)->all() as $other) {
            if (in_array($module, $this->required($other), true)) {
                $dependents[] = $other;
            }
        }

        return $dependents;
    }

    /** @param  array<Module>  $modules */
    private function names(array $modules): string
    {
        return implode(', ', array_map(static fn (Module $module): string => $module->label(), $modules));
    }
}
