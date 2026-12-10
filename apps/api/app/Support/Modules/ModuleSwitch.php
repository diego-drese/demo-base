<?php

declare(strict_types=1);

namespace App\Support\Modules;

use App\Support\Cache\AppCache;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Quais módulos estão ligados (ADR-037). O super administrador liga e desliga em Plataforma → Módulos; a escolha fica
 * na tabela `module_states` (e no cache, grupo "modulos"). Sem escolha gravada, vale o padrão do módulo
 * (`enabledByDefault()`); no dev e nos testes, todo módulo nasce ligado.
 *
 * Um módulo está ligado quando: não pode ser desligado; ou a chave dele está ligada E tudo de que ele depende também.
 *
 *     app(ModuleSwitch::class)->enabled('Notifications');   // pelo nome, pelo slug ("notifications") ou pela classe
 */
final class ModuleSwitch
{
    public const string TABLE = 'module_states';

    /** @var array<string, array{enabled: bool, changed_at: ?string}>|null o que está gravado, lido uma vez por requisição */
    private ?array $stored = null;

    public function __construct(private readonly ModuleRegistry $modules) {}

    public function enabled(string|Module $module): bool
    {
        $module = $this->find($module);
        if ($module === null) {
            return false;
        }

        return $this->resolve($module, []);
    }

    /** A chave do próprio módulo (sem olhar as dependências): o que a tela mostra. */
    public function switchedOn(Module $module): bool
    {
        if (! $module->canBeDisabled()) {
            return true;
        }

        return $this->stored()[$module->name()]['enabled'] ?? $this->default($module);
    }

    /** Quando a chave do módulo mudou pela última vez (UTC), ou null se nunca mudou. */
    public function changedAt(Module $module): ?string
    {
        return $this->stored()[$module->name()]['changed_at'] ?? null;
    }

    /** @return list<string> os slugs dos módulos ligados ("identity", "notifications"…): o /auth/me manda para o front */
    public function enabledSlugs(): array
    {
        $slugs = [];
        foreach ($this->modules->all() as $module) {
            if ($this->enabled($module)) {
                $slugs[] = $module->slug();
            }
        }

        return $slugs;
    }

    /** Grava a chave. Quem confere as regras (dependências, módulo que não desliga) é a Action SetModuleEnabled. */
    public function set(Module $module, bool $enabled): void
    {
        DB::table(self::TABLE)->updateOrInsert(['name' => $module->name()], ['enabled' => $enabled, 'changed_at' => now()]);
        $this->stored = null;
        // Menu, catálogo de permissões e o resto do cache foram montados com o módulo no estado antigo.
        AppCache::forgetAll();
    }

    /** O módulo pelo nome ("Notifications"), pelo slug ("notifications") ou pela classe. */
    public function find(string|Module $module): ?Module
    {
        if ($module instanceof Module) {
            return $module;
        }
        foreach ($this->modules->all() as $registered) {
            if ($registered->name() === $module || $registered->slug() === $module || $registered::class === $module) {
                return $registered;
            }
        }

        return null;
    }

    /**
     * O módulo dono de uma classe pela pasta: App\Domain\<Modulo>\…, App\Http\Panel\Resources\<Modulo>\…,
     * App\Http\Controllers\Api\V1\<Modulo>\…. Null: não é de módulo (ou é de uma pasta como Platform).
     */
    public function owner(string $class): ?Module
    {
        if (preg_match('/^App\\\\(?:Domain|Http\\\\Panel\\\\Resources|Http\\\\Controllers\\\\Api\\\\V1)\\\\([A-Za-z0-9]+)\\\\/', $class, $match) !== 1) {
            return null;
        }

        return $this->find($match[1]) ?? $this->find(Str::snake($match[1]));
    }

    public function forget(): void
    {
        $this->stored = null;
    }

    /** @param  list<string>  $visiting  contra dependência circular */
    private function resolve(Module $module, array $visiting): bool
    {
        if (! $module->canBeDisabled()) {
            return true;
        }
        if (! $this->switchedOn($module) || in_array($module->name(), $visiting, true)) {
            return false;
        }
        foreach ($module->requires() as $required) {
            $dependency = $this->find($required);
            if ($dependency === null || ! $this->resolve($dependency, [...$visiting, $module->name()])) {
                return false;
            }
        }

        return true;
    }

    private function default(Module $module): bool
    {
        return $module->enabledByDefault() || app()->environment(['local', 'testing']);
    }

    /** @return array<string, array{enabled: bool, changed_at: ?string}> */
    private function stored(): array
    {
        if ($this->stored !== null) {
            return $this->stored;
        }

        try {
            return $this->stored = AppCache::remember('modulos', 'estado', static fn (): array => DB::table(self::TABLE)->get()
                ->mapWithKeys(static fn (object $row): array => [(string) $row->name => [
                    'enabled' => (bool) $row->enabled,
                    'changed_at' => $row->changed_at === null ? null : now()->parse((string) $row->changed_at, 'UTC')->toIso8601String(),
                ]])->all());
        } catch (QueryException) {
            // Antes do primeiro migrate (sem a tabela): vale o padrão de cada módulo, sem guardar no cache.
            return [];
        }
    }
}
